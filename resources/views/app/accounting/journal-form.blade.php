@extends('layouts.app')
@section('title', ($entry ? 'Edit journal' : 'New journal').' - Mizan')
@section('content')

      <div class="page-head"><div><h2>{{ $entry ? 'Edit journal '.$entry->number : 'New manual journal' }}</h2><p>Add lines until the debits equal the credits. An unbalanced journal cannot be saved, the Zoho rule.</p></div></div>
      <div class="card form-card" style="max-width:none"><form method="POST" action="{{ $entry ? route('app.accounting.journals.update', $entry->number) : route('app.accounting.journals.store') }}">@csrf @if($entry) @method('PUT') @endif
        <div class="grid2">
          <div class="field"><label>Date</label><input type="date" name="date" required value="{{ old('date', $entry ? $entry->date->toDateString() : now()->toDateString()) }}"></div>
          <div class="field"><label>Notes</label><input name="notes" value="{{ old('notes', $entry->notes ?? '') }}" placeholder="e.g. Correct the September rent entry"></div>
        </div>
        <div class="dl-wrap"><div class="dl" style="min-width:640px">
          <div class="dl-row dl-head" style="grid-template-columns:1.4fr 1.6fr .8fr .8fr .2fr"><span>Account</span><span>Description</span><span>Debit</span><span>Credit</span><span></span></div>
          <div id="jLines"></div>
        </div></div>
        <button type="button" class="btn btn-line btn-sm" id="jAdd" style="margin:10px 0">+ Add line</button>
        <div class="dl-totals">
          <div class="dl-trow"><span>Total debits</span><b id="jDebit">SAR 0.00</b></div>
          <div class="dl-trow"><span>Total credits</span><b id="jCredit">SAR 0.00</b></div>
          <div class="dl-trow dl-grand"><span id="jState">Difference</span><b id="jDiff">SAR 0.00</b></div>
        </div>
        <div style="display:flex;gap:10px;margin-top:14px"><button class="btn btn-green" type="submit">{{ $entry ? 'Save changes' : 'Save journal' }}</button><a class="btn btn-line" href="{{ route('app.accounting.journals') }}">Cancel</a></div>
      </form></div>
<script>
(function () {
  var ACCOUNTS = @json($accountsJson);
  var OLD = @json(old('lines', $oldLines));
  var wrap = document.getElementById('jLines');
  function fmt(n) { return 'SAR ' + n.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }
  function row(data) {
    var i = wrap.children.length;
    var div = document.createElement('div');
    div.className = 'dl-row';
    div.style.gridTemplateColumns = '1.4fr 1.6fr .8fr .8fr .2fr';
    var opts = ACCOUNTS.map(function (a) { return '<option value="' + a.id + '"' + (data && data.account_id == a.id ? ' selected' : '') + '>' + a.label + '</option>'; }).join('');
    div.innerHTML = '<select class="j-acc" name="lines[' + i + '][account_id]">' + opts + '</select>' +
      '<input class="j-desc" name="lines[' + i + '][description]" placeholder="Description" value="' + (data && data.description ? data.description.replace(/"/g, '&quot;') : '') + '">' +
      '<input class="j-dr" type="number" step="0.01" min="0" name="lines[' + i + '][debit]" value="' + (data && data.debit ? data.debit : '') + '">' +
      '<input class="j-cr" type="number" step="0.01" min="0" name="lines[' + i + '][credit]" value="' + (data && data.credit ? data.credit : '') + '">' +
      '<button type="button" class="dl-x" aria-label="Remove line">&times;</button>';
    div.querySelector('.dl-x').addEventListener('click', function () { div.remove(); renumber(); totals(); });
    div.querySelectorAll('input').forEach(function (inp) { inp.addEventListener('input', totals); });
    wrap.appendChild(div);
  }
  function renumber() {
    Array.prototype.forEach.call(wrap.children, function (div, i) {
      div.querySelectorAll('select, input').forEach(function (el) {
        el.name = el.name.replace(/lines\[\d+\]/, 'lines[' + i + ']');
      });
    });
  }
  function totals() {
    var dr = 0, cr = 0;
    wrap.querySelectorAll('.j-dr').forEach(function (el) { dr += parseFloat(el.value) || 0; });
    wrap.querySelectorAll('.j-cr').forEach(function (el) { cr += parseFloat(el.value) || 0; });
    document.getElementById('jDebit').textContent = fmt(dr);
    document.getElementById('jCredit').textContent = fmt(cr);
    var diff = Math.round((dr - cr) * 100) / 100;
    document.getElementById('jDiff').textContent = fmt(Math.abs(diff));
    document.getElementById('jState').textContent = diff === 0 && dr > 0 ? 'Balanced, ready to save' : 'Difference';
  }
  document.getElementById('jAdd').addEventListener('click', function () { row(null); });
  if (OLD && OLD.length) { OLD.forEach(row); } else { row(null); row(null); }
  totals();
})();
</script>


      @include('app.partials.module-guide', ['guide' => 'journals'])
@endsection
