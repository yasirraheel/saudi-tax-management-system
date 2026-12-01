@extends('layouts.app')
@section('title', 'Documents - Mizan')
@section('content')
      <div class="page-head"><div><h2>Documents</h2><p>Files and bank statements kept with the books, in folders you control.</p></div></div>
      <div class="rep-shell">
        <aside class="rep-folders card">
          <a class="rep-folder {{ !$folder && !$trash ? 'on' : '' }}" href="{{ route('app.documents.index') }}">All Documents</a>
          <div class="nl" style="margin:12px 0 6px">Inboxes</div>
          @foreach(\App\Http\Controllers\App\DocumentsController::INBOXES as $inbox)
            <a class="rep-folder {{ $folder === $inbox ? 'on' : '' }}" href="{{ route('app.documents.index', ['folder' => $inbox]) }}">{{ $inbox }}</a>
          @endforeach
          <div class="nl" style="margin:12px 0 6px">Folders</div>
          @foreach($folders as $f)
            @if(!in_array($f, \App\Http\Controllers\App\DocumentsController::INBOXES))
              <a class="rep-folder {{ $folder === $f ? 'on' : '' }}" href="{{ route('app.documents.index', ['folder' => $f]) }}">{{ $f }}</a>
            @endif
          @endforeach
          <div class="nl" style="margin:12px 0 6px">Filter by file type</div>
          @foreach(['Images', 'PDF', 'Docs', 'Sheets'] as $t)
            <a class="rep-folder {{ $type === $t ? 'on' : '' }}" href="{{ route('app.documents.index', ['type' => $t]) }}">{{ $t }}</a>
          @endforeach
          <a class="rep-folder {{ $trash ? 'on' : '' }}" href="{{ route('app.documents.index', ['trash' => 1]) }}" style="margin-top:12px">Trash</a>
        </aside>
        <div>
          @if(!$trash)
          <form class="card" method="post" action="{{ route('app.documents.store') }}" enctype="multipart/form-data" style="margin-bottom:16px">
            @csrf
            <div class="grid3">
              <div class="field"><label>Files *</label><input type="file" name="files[]" multiple required></div>
              <div class="field"><label>Folder</label><select name="folder">@foreach($folders as $f)<option {{ $folder === $f ? 'selected' : '' }}>{{ $f }}</option>@endforeach</select></div>
              <div class="field"><label>Or a new folder</label><input name="new_folder" placeholder="Folder name"></div>
            </div>
            <button class="btn btn-green" style="margin-top:12px">Upload files</button>
          </form>
          @endif
          <div class="card"><div class="tbl-wrap"><table class="data">
            <tr><th>File name</th><th>Uploaded by</th><th>Uploaded on</th><th>Folder</th><th class="num">Size</th><th></th></tr>
            @forelse($docs as $d)
              <tr>
                <td><b>{{ $d->original_name }}</b> <span class="tag info">{{ $d->typeLabel() }}</span></td>
                <td>{{ $d->uploader->name ?? '' }}</td>
                <td>{{ $d->created_at->format('d M Y') }}</td>
                <td>{{ $d->folder }}</td>
                <td class="num">{{ number_format($d->size / 1024, 1) }} KB</td>
                <td class="act-btn">
                  <a class="btn btn-line btn-sm" href="{{ route('app.documents.download', $d->id) }}">Download</a>
                  @if($trash)
                    <form method="post" action="{{ route('app.documents.restore', $d->id) }}" style="display:inline">@csrf<button class="btn btn-line btn-sm">Restore</button></form>
                    <form method="post" action="{{ route('app.documents.force-destroy', $d->id) }}" style="display:inline" onsubmit="return confirm('Delete this file for good?')">@csrf @method('delete')<button class="btn btn-line btn-sm">Delete forever</button></form>
                  @else
                    <form method="post" action="{{ route('app.documents.move', $d->id) }}" style="display:inline-flex;gap:6px">@csrf<select name="folder" style="min-height:36px">@foreach($folders as $f)<option {{ $d->folder === $f ? 'selected' : '' }}>{{ $f }}</option>@endforeach</select><button class="btn btn-line btn-sm">Move</button></form>
                    <form method="post" action="{{ route('app.documents.destroy', $d->id) }}" style="display:inline">@csrf @method('delete')<button class="btn btn-line btn-sm">Trash</button></form>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="muted" style="text-align:center;padding:26px">Nothing here yet.</td></tr>
            @endforelse
          </table></div>
          <div style="margin-top:14px">{{ $docs->links() }}</div></div>
        </div>
      </div>
      @include('app.partials.module-guide', ['guide' => 'documents'])
@endsection
