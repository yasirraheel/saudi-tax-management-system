@extends('layouts.app')
@section('title', 'New bill - Mizan')
@section('content')

      <div class="page-head"><div><h2>New bill</h2><p>Record a supplier bill and its input VAT.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('app.purchases.store') }}">
        @csrf
        <div class="field"><label>Supplier</label><select name="contact_id">@foreach($contacts as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
        <div class="grid2">
          <div class="field"><label>Bill date</label><input class="input" type="date" name="date" value="2026-10-01"></div>
          <div class="field"><label>Tax</label><select name="tax_id">@foreach($taxes as $t)<option value="{{ $t->id }}" {{ $t->is_default ? 'selected' : '' }}>{{ $t->name }} ({{ rtrim(rtrim(number_format($t->rate, 2), '0'), '.') }}%)</option>@endforeach</select></div>
        </div>
        <div class="field"><label>Net amount (SAR)</label><input class="input" type="number" name="net" min="0" step="0.01"></div>
        <div class="field"><label>Notes</label><textarea class="input" name="notes" rows="3"></textarea></div>
        <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-o" type="submit">Save bill</button><a class="btn btn-line" href="{{ route('app.purchases.index') }}">Cancel</a></div>
      </form>
      </div>

@endsection
