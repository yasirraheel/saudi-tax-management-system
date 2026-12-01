@extends('layouts.app')
@section('title', 'Add transaction - Mizan')
@section('content')

      <div class="page-head"><div><h2>Add transaction</h2><p>{{ $account->bank_name }} · Manual entries are categorized at entry and move the balance right away, like Zoho.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.banking.transactions.store', $account->id) }}">@csrf
        <div class="grid2">
          <div class="field"><label>Money</label><select name="direction" id="txDirection"><option value="in">Money In</option><option value="out">Money Out</option></select></div>
          <div class="field"><label>Date</label><input type="date" name="date" required value="{{ now()->toDateString() }}"></div>
        </div>
        <div class="field"><label>Description</label><input name="description" required placeholder="e.g. POS settlement batch 442"></div>
        <div class="grid2">
          <div class="field"><label>Amount (SAR)</label><input type="number" step="0.01" min="0.01" name="amount" required></div>
          <div class="field"><label>Category</label><select name="category" id="txCategory"></select></div>
        </div>
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Add transaction</button><a class="btn btn-line" href="{{ route('app.banking.show', $account->id) }}">Cancel</a></div>
      </form></div>
<script>
(function () {
  var IN = @json($categoriesIn), OUT = @json($categoriesOut);
  var dir = document.getElementById('txDirection'), cat = document.getElementById('txCategory');
  function fill() {
    var list = dir.value === 'in' ? IN : OUT;
    cat.innerHTML = list.map(function (c) { return '<option>' + c + '</option>'; }).join('');
  }
  dir.addEventListener('change', fill); fill();
})();
</script>


      @include('app.partials.module-guide', ['guide' => 'banking'])
@endsection
