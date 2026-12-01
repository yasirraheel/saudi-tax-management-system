@extends('layouts.admin')
@section('title', $tpl['label'].' template - Mizan Admin')
@section('content')

      <div class="page-head"><div><h2>{{ $tpl['label'] }}</h2><p>Edit the subject and the HTML body. The preview on the right is the real email design with sample data, and it updates as you type. Placeholders you can use: {{ $tpl['placeholders'] }}</p></div><div class="sp"></div><a class="btn btn-line btn-sm" href="{{ route('admin.mail.templates') }}">All templates</a></div>

      <form method="POST" action="{{ route('admin.mail.templates.update', $key) }}">
        @csrf
        @method('PUT')
        <div class="tpl-edit-grid">
          <div class="card">
            <div class="field"><label>Subject</label><input class="input" type="text" name="subject" id="tplSubject" value="{{ $tpl['subject'] }}" required></div>
            <div class="field"><label>Body (HTML)</label><textarea class="input" name="body" id="tplBody" rows="18" style="font-family:Consolas,Menlo,monospace;font-size:12.5px;line-height:1.55" required>{{ $tpl['body'] }}</textarea></div>
            <div style="display:flex;gap:9px;flex-wrap:wrap">
              <button class="btn btn-o" type="submit">Save template</button>
              <button class="btn btn-line" type="submit" name="reset" value="1" data-confirm="Restore this template to the default design? Your changes to it will be removed.">Reset to default</button>
            </div>
          </div>
          <div class="card">
            <h3 style="margin-top:0">Live preview</h3>
            <div style="font-weight:800;margin-bottom:10px" id="tplSubjectPreview"></div>
            <iframe class="tpl-preview" id="tplPreview" title="Email preview"></iframe>
          </div>
        </div>
      </form>

<script>
(function () {
    var bodyEl = document.getElementById('tplBody');
    var subjectEl = document.getElementById('tplSubject');
    var subjectPreview = document.getElementById('tplSubjectPreview');
    var frame = document.getElementById('tplPreview');
    var timer = null;
    function refresh() {
        subjectPreview.textContent = 'Subject: ' + subjectEl.value;
        clearTimeout(timer);
        timer = setTimeout(function () {
            fetch('{{ route('admin.mail.templates.preview') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: 'body=' + encodeURIComponent(bodyEl.value)
            }).then(function (r) { return r.text(); }).then(function (html) { frame.srcdoc = html; }).catch(function () {});
        }, 350);
    }
    bodyEl.addEventListener('input', refresh);
    subjectEl.addEventListener('input', refresh);
    refresh();
})();
</script>

@endsection
