@extends('layouts.admin')
@section('title', $tpl['label'].' template - Mizan Admin')
@section('content')

      <div class="page-head"><div><h2>{{ $tpl['label'] }}</h2><p>Click any text inside the preview and type to change it, exactly like a document editor. No code to deal with. The parts highlighted in gold are automatic data (name, code, amounts), they are locked and stay correct in every email.</p></div><div class="sp"></div><a class="btn btn-line btn-sm" href="{{ route('admin.mail.templates') }}">All templates</a></div>

      <form method="POST" action="{{ route('admin.mail.templates.update', $key) }}" id="tplForm">
        @csrf
        @method('PUT')
        <input type="hidden" name="body" id="tplBodyField">
        <div class="stack-cards">
          <div class="card">
            <div class="field" style="margin-bottom:0"><label>Email subject</label><input class="input" type="text" name="subject" id="tplSubject" value="{{ $tpl['subject'] }}" required></div>
          </div>
          <div class="card">
            <iframe class="tpl-preview" id="tplPreview" title="Email preview" style="height:600px"></iframe>
            <div style="display:flex;gap:9px;flex-wrap:wrap;margin-top:16px">
              <button class="btn btn-o" type="submit">Save template</button>
              <button class="btn btn-line" type="submit" name="reset" value="1" data-confirm="Restore this template to the default design? Your changes to it will be removed.">Reset to default</button>
            </div>
          </div>
        </div>
      </form>

<script>
(function () {
    var samples = @json($samples); // placeholder name -> sample value shown in the preview
    var originalBody = @json($tpl['body']);
    var frame = document.getElementById('tplPreview');
    var form = document.getElementById('tplForm');
    var bodyField = document.getElementById('tplBodyField');
    bodyField.value = originalBody;

    // Load the real email design in edit mode.
    fetch('{{ route('admin.mail.templates.preview') }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        body: 'edit=1&body=' + encodeURIComponent(originalBody)
    }).then(function (r) { return r.text(); }).then(function (html) { frame.srcdoc = html; }).catch(function () {});

    // Lock every sample value in a gold chip, so it cannot be edited and the
    // placeholder behind it survives the save.
    function chipWrap() {
        var doc = frame.contentDocument;
        if (!doc) return;
        var root = doc.getElementById('tplBody');
        if (!root || root.dataset.locked) return;
        root.dataset.locked = '1';
        var entries = Object.keys(samples).map(function (k) { return [samples[k], '{' + k + '}']; })
            .filter(function (e) { return e[0] && e[0].length > 1; })
            .sort(function (a, b) { return b[0].length - a[0].length; });
        var walker = doc.createTreeWalker(root, NodeFilter.SHOW_TEXT);
        var nodes = [];
        while (walker.nextNode()) nodes.push(walker.currentNode);
        nodes.forEach(function (node) {
            var text = node.nodeValue;
            if (!text || !text.trim()) return;
            var frag = doc.createDocumentFragment();
            var rest = text;
            var changed = false;
            while (rest) {
                var hit = null, hitAt = -1;
                entries.forEach(function (e) {
                    var i = rest.indexOf(e[0]);
                    if (i >= 0 && (hitAt < 0 || i < hitAt)) { hit = e; hitAt = i; }
                });
                if (!hit) { frag.appendChild(doc.createTextNode(rest)); rest = ''; break; }
                if (hitAt > 0) frag.appendChild(doc.createTextNode(rest.slice(0, hitAt)));
                var chip = doc.createElement('span');
                chip.className = 'ph';
                chip.setAttribute('contenteditable', 'false');
                chip.setAttribute('data-ph', hit[1]);
                chip.textContent = hit[0];
                frag.appendChild(chip);
                rest = rest.slice(hitAt + hit[0].length);
                changed = true;
            }
            if (changed) node.parentNode.replaceChild(frag, node);
        });
    }
    frame.addEventListener('load', function () { setTimeout(chipWrap, 60); });

    // On save, turn the chips back into placeholders and restore placeholder
    // attributes (the reset button link), then put the HTML in the form.
    form.addEventListener('submit', function () {
        var doc = frame.contentDocument;
        var root = doc && doc.getElementById('tplBody');
        if (!root) return;
        var clone = root.cloneNode(true);
        clone.querySelectorAll('[data-ph]').forEach(function (el) {
            el.replaceWith(clone.ownerDocument.createTextNode(el.getAttribute('data-ph')));
        });
        var byValue = {};
        Object.keys(samples).forEach(function (k) { byValue[samples[k]] = '{' + k + '}'; });
        clone.querySelectorAll('*').forEach(function (el) {
            ['href', 'src'].forEach(function (attr) {
                var v = el.getAttribute && el.getAttribute(attr);
                if (v && byValue[v]) el.setAttribute(attr, byValue[v]);
            });
        });
        bodyField.value = clone.innerHTML;
    });
})();
</script>

@endsection
