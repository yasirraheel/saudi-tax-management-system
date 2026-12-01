@extends('layouts.app')
@section('title', 'Edit invoice - Mizan')
@section('content')

      <div class="page-head"><div><h2>Edit invoice INV-2087</h2><p>Posted invoices keep a full audit trail of every change.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('app.sales.update', 'INV-2087') }}">
        @csrf
        @method('PUT')
        <div class="field"><label>Customer</label><select name="contact">@foreach($contacts as $c)<option>{ $c['name'] }</option>@endforeach</select></div>
        <div class="grid2">
          <div class="field"><label>Invoice date</label><input class="input" type="date" name="date" value="2026-10-01"></div>
          <div class="field"><label>VAT treatment</label><select name="vat_rate"><option value="15">Standard rated 15%</option><option value="0">Zero rated 0%</option><option value="exempt">Exempt</option></select></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Net amount (SAR)</label><input class="input" type="number" name="net" value="20000" min="0" step="0.01"></div>
          <div class="field"><label>Reference</label><input class="input" type="text" name="reference" placeholder="PO number or note"></div>
        </div>
        <div class="field"><label>Notes</label><textarea class="input" name="notes" rows="3"></textarea></div>
        <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-o" type="submit">Save invoice</button><a class="btn btn-line" href="{ route('app.sales.index') }">Cancel</a></div>
      </form>
      </div>

@endsection
