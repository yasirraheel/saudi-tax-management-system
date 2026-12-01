<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttachmentsController extends Controller
{
    public const TYPES = ['invoice', 'bill', 'quote', 'challan', 'credit_note', 'vendor_credit'];

    public function store(Request $request)
    {
        $data = $request->validate([
            'attachable_type' => 'required|in:' . implode(',', self::TYPES),
            'attachable_id' => 'required|integer',
            'files' => 'required|array|max:10',
            'files.*' => 'file|max:10240',
        ]);
        $cid = CurrentCompany::id();
        $count = 0;
        foreach ($request->file('files') as $file) {
            $path = $file->store('attachments/' . $cid, 'local');
            Attachment::create([
                'company_id' => $cid,
                'attachable_type' => $data['attachable_type'],
                'attachable_id' => $data['attachable_id'],
                'original_name' => $file->getClientOriginalName(),
                'path' => $path,
                'size' => $file->getSize(),
            ]);
            $count++;
        }
        return back()->with('success', $count . ' file(s) attached.');
    }

    public function download(int $id)
    {
        $att = Attachment::where('company_id', CurrentCompany::id())->findOrFail($id);
        if (! Storage::disk('local')->exists($att->path)) {
            return back()->with('error', 'The file is no longer available.');
        }
        return Storage::disk('local')->download($att->path, $att->original_name);
    }

    public function destroy(int $id)
    {
        $att = Attachment::where('company_id', CurrentCompany::id())->findOrFail($id);
        Storage::disk('local')->delete($att->path);
        $att->delete();
        return back()->with('success', 'Attachment removed.');
    }
}
