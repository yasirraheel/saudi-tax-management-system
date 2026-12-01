@extends('layouts.app')
@section('title', 'Edit invoice - Mizan')
@section('content')
      <div class="page-head"><div><h2>Edit invoice {{ $invoice->number }}</h2><p>Posted invoices keep a full audit trail of every change.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('app.sales.update', $invoice->number) }}">
        @csrf
        @method('PUT')
        <div class="field"><label>Customer</label><select name="contact_id">@foreach($contacts as $c)<option value="{{ $c->id }}" {{ $c->id === $invoice->contact_id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select></div>
        <div class="grid2">
          <div class="field"><label>Invoice date</label><input class="input" type="date" name="date" value="{{ $invoice->date }}"></div>
          <div class="field"><label>VAT treatment</label><select name="vat_rate"><option value="15" {{ $invoice->vat_rate == 15 ? 'selected' : '' }}>Standard rated 15%</option><option value="0" {{ $invoice->vat_rate == 0 ? 'selected' : '' }}>Zero rated 0%</option><option value="exempt">Exempt</option></select></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Net amount (SAR)</label><input class="input" type="number" name="net" value="{{ $invoice->net }}" min="0" step="0.01"></div>
          <div class="field"><label>Status</label><input class="input" type="text" value="{{ $invoice->status }}" disabled></div>
        </div>
        <div class="field"><label>Notes</label><textarea class="input" name="notes" rows="3">{{ $invoice->notes }}</textarea></div>
        <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-o" type="submit">Save invoice</button><a class="btn btn-line" href="{{ route('app.sales.index') }}">Cancel</a></div>
      </form>
      </div>
@endsection
