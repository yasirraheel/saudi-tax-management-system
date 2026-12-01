<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentsController extends Controller
{
    public const INBOXES = ['Files', 'Bank Statements'];

    private function folders(int $cid): array
    {
        $custom = Document::where('company_id', $cid)->whereNotIn('folder', self::INBOXES)
            ->distinct()->pluck('folder')->all();
        return array_values(array_unique(array_merge(self::INBOXES, $custom)));
    }

    public function index(Request $request)
    {
        $cid = CurrentCompany::id();
        $folder = $request->query('folder');
        $type = $request->query('type');
        $trash = $request->boolean('trash');
        $query = $trash ? Document::onlyTrashed() : Document::query();
        $docs = $query->with('uploader')->where('company_id', $cid)
            ->when($folder, fn ($q) => $q->where('folder', $folder))
            ->orderByDesc('created_at')->paginate(30)->withQueryString();
        if ($type) {
            $docs->setCollection($docs->getCollection()->filter(fn ($d) => $d->typeLabel() === $type)->values());
        }
        return view('app.documents.index', [
            'docs' => $docs, 'folders' => $this->folders($cid),
            'folder' => $folder, 'type' => $type, 'trash' => $trash,
        ]);
    }

    public function store(Request $request)
    {
        $cid = CurrentCompany::id();
        $request->validate([
            'files' => ['required', 'array'],
            'files.*' => ['file', 'max:10240'],
            'folder' => ['nullable', 'string', 'max:80'],
            'new_folder' => ['nullable', 'string', 'max:80'],
        ]);
        $folder = trim((string) $request->input('new_folder')) ?: ($request->input('folder') ?: 'Files');
        foreach ($request->file('files') as $file) {
            $path = $file->store("documents/{$cid}", 'local');
            Document::create([
                'company_id' => $cid, 'folder' => $folder,
                'original_name' => $file->getClientOriginalName(),
                'path' => $path, 'size' => $file->getSize(),
                'uploaded_by' => auth()->id(),
            ]);
        }
        return redirect()->route('app.documents.index', ['folder' => $folder])->with('ok', 'Files uploaded.');
    }

    public function download(int $id)
    {
        $doc = Document::withTrashed()->where('company_id', CurrentCompany::id())->findOrFail($id);
        abort_unless(Storage::disk('local')->exists($doc->path), 404);
        return Storage::disk('local')->download($doc->path, $doc->original_name);
    }

    public function move(Request $request, int $id)
    {
        $doc = Document::where('company_id', CurrentCompany::id())->findOrFail($id);
        $folder = trim((string) $request->input('new_folder')) ?: (string) $request->input('folder', 'Files');
        $doc->update(['folder' => $folder]);
        return back()->with('ok', 'Document moved to '.$folder.'.');
    }

    public function destroy(int $id)
    {
        Document::where('company_id', CurrentCompany::id())->findOrFail($id)->delete();
        return back()->with('ok', 'Document moved to trash.');
    }

    public function restore(int $id)
    {
        Document::onlyTrashed()->where('company_id', CurrentCompany::id())->findOrFail($id)->restore();
        return back()->with('ok', 'Document restored.');
    }

    public function forceDestroy(int $id)
    {
        $doc = Document::onlyTrashed()->where('company_id', CurrentCompany::id())->findOrFail($id);
        Storage::disk('local')->delete($doc->path);
        $doc->forceDelete();
        return back()->with('ok', 'Document deleted for good.');
    }
}
