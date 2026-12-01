@extends('layouts.app')
@section('title', 'Tax Payments - Mizan')
@section('content')
      <div class="page-head"><div><h2>Tax Payments</h2><p>What ZATCA is owed from your filed returns, and the payments you recorded against it.</p></div></div>
      <div class="tabs" data-tabs>
        <button type="button" class="tab-btn on" data-tab="dues">Tax Dues</button>
        <button type="button" class="tab-btn" data-tab="history">Payment History</button>
      </div>
      <div data-pane="dues">
        <div class="card"><div class="tbl-wrap"><table class="data">
          <tr><th>Period</th><th>From</th><th>To</th><th class="num">Net due</th><th class="num">Paid</th><th class="num">Still due</th><th>Status</th></tr>
          @forelse($returns as $r)
            <tr><td><b>{{ $r->period }}</b></td><td>{{ \Illuminate\Support\Carbon::parse($r->period_start)->format('d M Y') }}</td><td>{{ \Illuminate\Support\Carbon::parse($r->period_end)->format('d M Y') }}</td><td class="num">SAR {{ number_format($r->net_due, 2) }}</td><td class="num">SAR {{ number_format($r->paid_amount, 2) }}</td><td class="num">SAR {{ number_format($r->due_amount, 2) }}</td><td><span class="tag {{ $r->status === 'Paid' ? 'ok' : ($r->status === 'Filed' ? 'info' : 'warn') }}">{{ $r->status }}</span></td></tr>
          @empty
            <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">No VAT returns saved yet, so nothing is due.</td></tr>
          @endforelse
        </table></div></div>
        <form class="card" method="post" action="{{ route('app.accounting.tax-payments.store') }}" style="margin-top:16px">
          @csrf
          <h3 style="margin-bottom:12px">Record a tax payment</h3>
          <div class="grid3">
            <div class="field"><label>Against return</label><select name="vat_return_id"><option value="">Not tied to a return</option>@foreach($returns as $r)<option value="{{ $r->id }}">{{ $r->period }} (due SAR {{ number_format($r->due_amount, 2) }})</option>@endforeach</select></div>
            <div class="field"><label>Payment date *</label><input type="date" name="date" required value="{{ now()->toDateString() }}"></div>
            <div class="field"><label>Amount (SAR) *</label><input type="number" step="0.01" min="0.01" name="amount" required></div>
          </div>
          <div class="grid3">
            <div class="field"><label>Paid from *</label><select name="bank_account_id" required>@foreach($banks as $b)<option value="{{ $b->id }}">{{ $b->bank_name }}</option>@endforeach</select></div>
            <div class="field"><label>Reference</label><input name="reference" placeholder="SADAD or bank reference"></div>
            <div class="field"><label>Notes</label><input name="notes"></div>
          </div>
          <button class="btn btn-green" style="margin-top:12px">Record payment</button>
        </form>
      </div>
      <div data-pane="history" hidden>
        <div class="card"><div class="tbl-wrap"><table class="data">
          <tr><th>Date</th><th>Return</th><th>Paid from</th><th>Reference</th><th class="num">Amount</th><th></th></tr>
          @forelse($history as $h)
            <tr><td>{{ $h->date->format('d M Y') }}</td><td>{{ $h->vatReturn->period ?? 'Not tied' }}</td><td>{{ $h->bankAccount->bank_name ?? '' }}</td><td>{{ $h->reference }}</td><td class="num">SAR {{ number_format($h->amount, 2) }}</td>
            <td class="act-btn"><form method="post" action="{{ route('app.accounting.tax-payments.destroy', $h->id) }}" onsubmit="return confirm('Remove this payment and reverse its journal?')">@csrf @method('delete')<button class="btn btn-line btn-sm">Delete</button></form></td></tr>
          @empty
            <tr><td colspan="6" class="muted" style="text-align:center;padding:24px">No tax payments recorded yet.</td></tr>
          @endforelse
        </table></div></div>
      </div>
      @include('app.partials.module-guide', ['guide' => 'taxes'])
@endsection
