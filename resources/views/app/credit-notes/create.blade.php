@extends('layouts.app')
@section('title', 'New credit note - Mizan')
@section('content')

      <div class="page-head"><div><h2>New credit note</h2><p>@if($invoice)Created from invoice {{ $invoice->number }}. On saving, the credit applies to that invoice first, up to what it still owes.@elseThe credit can be applied to an open invoice of the same customer right away, or later from the note page.@endif</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.credit-notes.store') }}">@csrf
        <div class="grid2">
          <div class="field"><label>Customer</label>@if($invoice)<input value="{{ $invoice->contact->name ?? '' }}" disabled><input type="hidden" name="contact_id" value="{{ $invoice->contact_id }}">@else<select name="contact_id" required>@foreach($contacts as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>@endif</div>
          <div class="field"><label>Credit note number</label><input value="Auto, next in sequence" disabled></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Date</label><input type="date" name="date" required value="{{ now()->toDateString() }}"></div>
          <div class="field"><label>Reason</label><select name="reason">@foreach($reasons as $r)<option {{ $r === 'Goods or services refund' ? 'selected' : '' }}>{{ $r }}</option>@endforeach</select></div>
        </div>
        <div class="field"><label>Transaction type (ZATCA)</label><select name="transaction_type"><option value="standard">Standard supply</option><option value="nominal">Nominal supply</option><option value="export">Export</option><option value="summary">Summary invoice</option></select></div>
        @if($invoice)<input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
        @else
        <div class="field"><label>Apply to invoice (optional)</label><select name="invoice_id"><option value="">Do not apply yet</option>@foreach($openInvoices as $i)<option value="{{ $i->id }}">{{ $i->number }} · {{ $i->contact->name ?? '' }} · Balance SAR {{ number_format($i->balanceDue(), 2) }}</option>@endforeach</select></div>
        @endif
@include('app.partials.lines-editor', ['editorLines' => $prefill, 'editorItems' => $items, 'editorTaxes' => $taxes, 'editorTaxMode' => $invoice->tax_mode ?? 'exclusive', 'editorPriceField' => 'selling_price'])
        <div class="field"><label>Subject</label><input name="subject" maxlength="255" value="{{ old('subject') }}" placeholder="A line about this credit note"></div>
        <div class="field"><label>Customer notes</label><textarea name="notes" rows="2">{{ old('notes') }}</textarea></div>
        <div class="field"><label>Terms and conditions</label><textarea name="terms_conditions" rows="2">{{ old('terms_conditions') }}</textarea></div>
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Create credit note</button><a class="btn btn-line" href="{{ route('app.credit-notes.index') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'credit-notes'])
@endsection
