@extends('layouts.app')
@section('title', 'New expense - Mizan')
@section('content')

      <div class="page-head"><div><h2>New expense</h2><p>Attach the receipt photo so your accountant can verify the VAT.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('app.expenses.store') }}">
        @csrf
        <div class="field"><label>Paid to</label><input class="input" type="text" name="contact" placeholder="Supplier or shop name"></div>
        <div class="grid2">
          <div class="field"><label>Date</label><input class="input" type="date" name="date" value="2026-10-01"></div>
          <div class="field"><label>Category</label><select name="category"><option>Utilities</option><option>Office supplies</option><option>Transport</option><option>Rent</option><option>Marketing</option><option>Other</option></select></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Total paid (SAR, incl. VAT)</label><input class="input" type="number" name="gross" min="0" step="0.01"></div>
          <div class="field"><label>Tax</label><select name="tax_id">@foreach($taxes as $t)<option value="{{ $t->id }}" {{ $t->is_default ? 'selected' : '' }}>{{ $t->name }} ({{ rtrim(rtrim(number_format($t->rate, 2), '0'), '.') }}%)</option>@endforeach</select></div>
        </div>
        <div class="field"><label>Receipt</label><input class="input" type="file" name="receipt"></div>
        <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-o" type="submit">Save expense</button><a class="btn btn-line" href="{{ route('app.expenses.index') }}">Cancel</a></div>
      </form>
      </div>


      @include('app.partials.module-guide', ['guide' => 'expenses'])
@endsection
