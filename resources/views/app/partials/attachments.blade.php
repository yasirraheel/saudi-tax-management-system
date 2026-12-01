@php $atts = \App\Models\Attachment::forDocument($attachType, $attachId)->orderBy('id')->get(); @endphp
<div class="card" style="margin-top:18px">
  <h3>Attachments</h3>
  @if($atts->count())
  <div class="tbl-wrap"><table class="data">
    <tr><th>File name</th><th>Size</th><th>Uploaded</th><th style="text-align:right">Actions</th></tr>
    @foreach($atts as $a)
    <tr>
      <td><b>{{ $a->original_name }}</b></td>
      <td>{{ $a->sizeLabel() }}</td>
      <td>{{ $a->created_at?->format('d M Y') }}</td>
      <td style="white-space:nowrap;text-align:right">
        <a class="act-btn" href="{{ route('app.attachments.download', $a->id) }}">Download</a>
        <form method="POST" action="{{ route('app.attachments.destroy', $a->id) }}" style="display:inline" data-confirm="Remove this attachment?">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Remove</button></form>
      </td>
    </tr>
    @endforeach
  </table></div>
  @else
  <p style="color:var(--muted)">No files attached yet. You can add up to 10 files, 10 MB each: a signed copy, a delivery note, a supplier PDF.</p>
  @endif
  <form method="POST" action="{{ route('app.attachments.store') }}" enctype="multipart/form-data" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:12px">
    @csrf
    <input type="hidden" name="attachable_type" value="{{ $attachType }}">
    <input type="hidden" name="attachable_id" value="{{ $attachId }}">
    <input type="file" name="files[]" multiple style="max-width:340px">
    <button class="btn btn-o btn-sm" type="submit">Attach files</button>
  </form>
</div>
