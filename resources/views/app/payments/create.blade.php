@extends('layouts.app')
@section('title', 'Record payment - Mizan')
@section('content')
@php $isReceived = $kind === 'received'; @endphp
      <div class="page-head"><div><h2>{{ $isReceived ? 'Record Payment Received' : 'Record Payment Made' }}</h2><p>Pick the {{ $isReceived ? 'customer' : 'vendor' }} first. Their unpaid {{ $isReceived ? 'invoices' : 'bills' }} appear below, and one payment can settle several at once. Anything left over stays as unused credit.</p></div><div class="sp"></div>
        <a class="btn btn-sm {{ $isReceived ? 'btn-o' : 'btn-line' }}" href="{{ route('app.payments.create', ['kind' => 'received']) }}">Payment Received</a>
        <a class="btn btn-sm {{ !$isReceived ? 'btn-o' : 'btn-line' }}" href="{{ route('app.payments.create', ['kind' => 'made']) }}">Payment Made</a>
      </div>
      <div class="card form-card">
      <form method="GET" action="{{ route('app.payments.create') }}" style="margin-bottom:18px">
        <input type="hidden" name="kind" value="{{ $kind }}">
        <div class="field"><label>{{ $isReceived ? 'Customer name' : 'Vendor name' }} *</label>
          <select name="contact" onchange="this.form.submit()">
            <option value="">Select a {{ $isReceived ? 'customer' : 'vendor' }}</option>
            @foreach($contacts as $c)<option value="{{ $c->id }}" {{ $contactId === $c->id ? 'selected' : '' }}>{{ $c->display_name ?: $c->name }}</option>@endforeach
          </select>
        </div>
      </form>
      <form method="POST" action="{{ route('app.payments.store') }}">@csrf
        <input type="hidden" name="kind" value="{{ $kind }}">
        <input type="hidden" name="contact_id" value="{{ $contactId }}">
        <div class="grid3">
          <div class="field"><label>{{ $isReceived ? 'Amount received' : 'Payment made' }} (SAR) *</label><input type="number" step="0.01" min="0.01" name="amount" id="payAmount" required value="{{ old('amount') }}" {{ !$contactId ? 'disabled' : '' }}></div>
          @if($isReceived)<div class="field"><label>Bank charges (if any)</label><input type="number" step="0.01" min="0" name="bank_charges" id="payCharges" value="{{ old('bank_charges', '0') }}"></div>@endif
          <div class="field"><label>Payment date *</label><input type="date" name="date" required value="{{ old('date', now()->toDateString()) }}"></div>
        </div>
        <div class="grid3">
          <div class="field"><label>Payment mode</label><select name="mode">@foreach(['Cash','Bank Transfer','Card','Cheque'] as $m)<option {{ old('mode') === $m ? 'selected' : '' }}>{{ $m }}</option>@endforeach</select></div>
          <div class="field"><label>{{ $isReceived ? 'Deposit to' : 'Paid through' }} *</label><select name="bank_account_id"><option value="">Petty Cash / not set</option>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->bank_name }}{{ $a->account_last4 ? ' ····' . $a->account_last4 : '' }}</option>@endforeach</select></div>
          <div class="field"><label>Reference number</label><input type="text" name="reference" value="{{ old('reference') }}"></div>
        </div>
        @if($contactId)
        <h4 style="margin:16px 0 10px">Unpaid {{ $isReceived ? 'invoices' : 'bills' }}</h4>
        @if($documents->count())
        <div class="tbl-wrap"><table class="data">
          <tr><th>Date</th><th>{{ $isReceived ? 'Invoice' : 'Bill' }} number</th><th style="text-align:right">{{ $isReceived ? 'Invoice' : 'Bill' }} amount</th><th style="text-align:right">Amount due</th><th style="text-align:right">Payment</th></tr>
          @foreach($documents as $d)
          <tr>
            <td>{{ $d->date->format('d M Y') }}</td>
            <td><b>{{ $d->number }}</b></td>
            <td class="num" style="text-align:right">{{ number_format($d->gross, 2) }}</td>
            <td class="num" style="text-align:right">{{ number_format($d->balanceDue(), 2) }}</td>
            <td style="text-align:right"><input type="number" step="0.01" min="0" max="{{ $d->balanceDue() }}" name="alloc[{{ $d->id }}]" class="alloc-input" style="max-width:150px;margin-left:auto" value="{{ $prefill[$d->id] ?? '' }}" placeholder="0.00"></td>
          </tr>
          @endforeach
        </table></div>
        <div class="tbl-wrap" style="margin-top:12px"><table class="data">
          <tr><td style="width:60%">{{ $isReceived ? 'Amount received' : 'Amount paid' }}</td><td class="num" style="text-align:right" id="totReceived">0.00</td></tr>
          <tr><td>Amount used for payments</td><td class="num" style="text-align:right" id="totUsed">0.00</td></tr>
          <tr><td><b>Amount in excess (unused credit)</b></td><td class="num" style="text-align:right"><b id="totExcess">0.00</b></td></tr>
        </table></div>
        @else
        <p style="color:var(--muted)">This {{ $isReceived ? 'customer' : 'vendor' }} has no unpaid {{ $isReceived ? 'invoices' : 'bills' }}. You can still record the payment; the whole amount will stay as unused credit.</p>
        @endif
        @endif
        <div class="field" style="margin-top:14px"><label>Notes (internal only)</label><textarea name="notes" rows="2" maxlength="500">{{ old('notes') }}</textarea></div>
        <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-green" type="submit" {{ !$contactId ? 'disabled' : '' }}>Save payment</button><a class="btn btn-line" href="{{ route($isReceived ? 'app.payments.received' : 'app.payments.made') }}">Cancel</a></div>
      </form></div>
      <script>
      (function(){
        var amount = document.getElementById('payAmount');
        function recalc(){
          var used = 0;
          document.querySelectorAll('.alloc-input').forEach(function(i){ used += parseFloat(i.value || '0') || 0; });
          var received = amount ? (parseFloat(amount.value || '0') || 0) : 0;
          var set = function(id, v){ var el = document.getElementById(id); if (el) el.textContent = v.toFixed(2); };
          set('totReceived', received); set('totUsed', used); set('totExcess', Math.max(0, received - used));
        }
        document.querySelectorAll('.alloc-input').forEach(function(i){ i.addEventListener('input', recalc); });
        if (amount) amount.addEventListener('input', recalc);
        recalc();
      })();
      </script>

      @include('app.partials.module-guide', ['guide' => $isReceived ? 'payments-received' : 'payments-made'])
@endsection
