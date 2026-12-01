@extends('layouts.app')
@section('title', 'New invoice - Mizan')
@section('content')

      <div class="page-head"><div><h2>New invoice</h2><p>The VAT amount is calculated from the treatment you choose.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('app.sales.store') }}">
        @csrf
        <div class="field"><label>Customer</label><select name="contact_id">@foreach($contacts as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
        <div class="grid2">
          <div class="field"><label>Invoice date</label><input class="input" type="date" name="date" value="2026-10-01"></div>
          <div class="field"><label>Tax</label><select name="tax_id">@foreach($taxes as $t)<option value="{{ $t->id }}" {{ $t->is_default ? 'selected' : '' }}>{{ $t->name }} ({{ rtrim(rtrim(number_format($t->rate, 2), '0'), '.') }}%)</option>@endforeach</select></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Net amount (SAR)</label><input class="input" type="number" name="net" value="" min="0" step="0.01"></div>
          <div class="field"><label>Reference</label><input class="input" type="text" name="reference" placeholder="PO number or note"></div>
        </div>
        <div class="field"><label>Notes</label><textarea class="input" name="notes" rows="3"></textarea></div>
        <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-o" type="submit">Save invoice</button><a class="btn btn-line" href="{{ route('app.sales.index') }}">Cancel</a></div>
      </form>
      </div>

@endsection
