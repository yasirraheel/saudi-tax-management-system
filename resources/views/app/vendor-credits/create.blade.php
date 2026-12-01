@extends('layouts.app')
@section('title', 'New vendor credit - Mizan')
@section('content')

      <div class="page-head"><div><h2>New vendor credit</h2><p>@if($bill)Created from bill {{ $bill->number }}. On saving, the credit applies to that bill first, up to what it still owes.@elseThe credit can be applied to an open bill of the same vendor right away, or later from the credit page.@endif</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.vendor-credits.store') }}">@csrf
        <div class="grid2">
          <div class="field"><label>Vendor</label>@if($bill)<input value="{{ $bill->contact->name ?? '' }}" disabled><input type="hidden" name="contact_id" value="{{ $bill->contact_id }}">@else<select name="contact_id" required>@foreach($contacts as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>@endif</div>
          <div class="field"><label>Vendor credit number</label><input value="Auto, next in sequence" disabled></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Date</label><input type="date" name="date" required value="{{ now()->toDateString() }}"></div>
          <div class="field"><label>Reason</label><select name="reason">@foreach($reasons as $r)<option {{ $r === 'Goods or services refund' ? 'selected' : '' }}>{{ $r }}</option>@endforeach</select></div>
        </div>
        @if($bill)<input type="hidden" name="bill_id" value="{{ $bill->id }}">
        @else
        <div class="field"><label>Apply to bill (optional)</label><select name="bill_id"><option value="">Do not apply yet</option>@foreach($openBills as $b)<option value="{{ $b->id }}">{{ $b->number }} · {{ $b->contact->name ?? '' }} · Balance SAR {{ number_format($b->balanceDue(), 2) }}</option>@endforeach</select></div>
        @endif
@include('app.partials.lines-editor', ['editorLines' => $prefill, 'editorItems' => $items, 'editorTaxes' => $taxes, 'editorTaxMode' => $bill->tax_mode ?? 'exclusive', 'editorPriceField' => 'cost_price'])
        <div class="field"><label>Subject</label><input name="subject" maxlength="250" value="{{ old('subject') }}" placeholder="A line about this vendor credit"></div>
        <div class="field"><label>Notes</label><textarea name="notes" rows="2">{{ old('notes') }}</textarea></div>
        <div class="field"><label>Terms and conditions</label><textarea name="terms_conditions" rows="2">{{ old('terms_conditions') }}</textarea></div>
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Create vendor credit</button><a class="btn btn-line" href="{{ route('app.vendor-credits.index') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'vendor-credits'])
@endsection
