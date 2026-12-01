@extends('layouts.app')
@section('title', 'Record payment - Mizan')
@section('content')

      <div class="page-head"><div><h2>Record payment</h2><p>Pick the document this payment settles. Its balance and status update right away.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.payments.store') }}">@csrf
        <div class="field"><label>Document</label><select name="document" required>
          <optgroup label="Invoices (payments received)">
            @foreach($invoices as $i)<option value="invoice:{{ $i->id }}" {{ $selected === 'invoice:'.$i->id ? 'selected' : '' }}>{{ $i->number }} · {{ $i->contact->name ?? '' }} · Balance SAR {{ number_format($i->balanceDue(), 2) }}</option>@endforeach
          </optgroup>
          <optgroup label="Bills (payments made)">
            @foreach($bills as $b)<option value="bill:{{ $b->id }}" {{ $selected === 'bill:'.$b->id ? 'selected' : '' }}>{{ $b->number }} · {{ $b->contact->name ?? '' }} · Balance SAR {{ number_format($b->balanceDue(), 2) }}</option>@endforeach
          </optgroup>
        </select></div>
        <div class="grid2">
          <div class="field"><label>Amount (SAR)</label><input type="number" step="0.01" min="0.01" name="amount" required placeholder="Full balance, or part of it"></div>
          <div class="field"><label>Date</label><input type="date" name="date" required value="{{ now()->toDateString() }}"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Payment mode</label><select name="mode"><option>Cash</option><option>Bank Transfer</option><option>Card</option><option>Cheque</option></select></div>
          <div class="field"><label>Account (deposit to / paid through)</label><select name="bank_account_id"><option value="">No account</option>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->bank_name }}{{ $a->account_last4 ? ' ····'.$a->account_last4 : '' }}</option>@endforeach</select></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Reference (optional)</label><input name="reference" placeholder="e.g. transfer number"></div>
          <div class="field"><label>Notes (optional)</label><input name="notes"></div>
        </div>
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Record payment</button><a class="btn btn-line" href="{{ route('app.sales.index') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'payments-received'])
      @include('app.partials.module-guide', ['guide' => 'payments-made'])
@endsection
