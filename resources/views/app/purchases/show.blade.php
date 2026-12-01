@extends('layouts.app')
@section('title', 'Bill '.$bill->number.' - Mizan')
@section('content')
@php($chip = ['Sent' => 'chip-n', 'Open' => 'chip-n', 'Partially Paid' => 'chip-o', 'Paid' => 'chip-c', 'Draft' => 'chip-o', 'VAT check' => 'chip-o', 'Active' => 'chip-n', 'Trial' => 'chip-c', 'Suspended' => 'chip-o', 'Invited' => 'chip-c'])
      <div class="page-head"><div><h2>Bill {{ $bill->number }} <span class="chip {{ $chip[$bill->status] ?? 'chip-n' }}">{{ $bill->status }}</span></h2><p>{{ $bill->contact->name ?? '' }} · {{ $bill->date->format('d M Y') }} · Due {{ $bill->due_date ? $bill->due_date->format('d M Y') : '' }}</p></div><div class="sp"></div>
        @if($bill->status === 'Draft')<form method="POST" action="{{ route('app.purchases.mark-open', $bill->number) }}">@csrf<button class="btn btn-green btn-sm" type="submit">Mark as Open</button></form>@endif
        @if($bill->status !== 'Draft' && $bill->balanceDue() > 0)<a class="btn btn-o btn-sm" href="{{ route('app.payments.create', ['bill' => $bill->number]) }}">Record Payment</a>@endif
        @if($bill->status !== 'Draft')<a class="btn btn-line btn-sm" href="{{ route('app.vendor-credits.create', ['bill' => $bill->number]) }}">Create Vendor Credit</a>@endif
        <a class="btn btn-line btn-sm" href="{{ route('app.purchases.edit', $bill->number) }}">Edit</a>
        <form method="POST" action="{{ route('app.purchases.destroy', $bill->number) }}" data-confirm="Delete bill {{ $bill->number }}? Its payments and credit applications are removed too.">@csrf @method('DELETE')<button class="btn btn-line btn-sm" type="submit">Delete</button></form>
      </div>
      @include('app.partials.lifecycle', ['kind' => 'bill', 'status' => $bill->status, 'overdue' => !in_array($bill->status, ['Draft', 'Paid'], true) && $bill->due_date && $bill->due_date->isPast() && $bill->balanceDue() > 0])
      <div class="kpis">
        <div class="kpi"><div class="lbl">Total</div><div class="val num">SAR {{ number_format($bill->gross, 2) }}</div><div class="sub">Net SAR {{ number_format($bill->net, 2) }} + VAT SAR {{ number_format($bill->vat_amount, 2) }}@if($bill->discount_amount > 0) · Discount SAR {{ number_format($bill->discount_amount, 2) }}@endif</div></div>
        <div class="kpi"><div class="lbl">Payments made</div><div class="val num">SAR {{ number_format($bill->amount_paid, 2) }}</div><div class="sub">{{ $bill->payments->count() }} payment(s)</div></div>
        <div class="kpi"><div class="lbl">Credits applied</div><div class="val num">SAR {{ number_format($bill->credit_applied, 2) }}</div><div class="sub">From vendor credits</div></div>
        <div class="kpi"><div class="lbl">Balance due</div><div class="val num">SAR {{ number_format($bill->balanceDue(), 2) }}</div><div class="sub">{{ $bill->balanceDue() <= 0 ? 'Fully settled' : 'Still to pay' }}</div></div>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Item details</th><th>Qty</th><th>Rate</th><th>Disc %</th><th>Tax</th><th>Amount</th></tr>
        @forelse($bill->lines as $line)
        <tr><td><b>{{ $line->item->name ?? '' }}</b>@if($line->description)<br><span style="color:var(--muted)">{{ $line->description }}</span>@endif</td><td class="num">{{ rtrim(rtrim(number_format($line->quantity, 2), '0'), '.') }}</td><td class="num">SAR {{ number_format($line->rate, 2) }}</td><td class="num">{{ rtrim(rtrim(number_format($line->discount_pct, 2), '0'), '.') }}%</td><td>{{ $line->tax->name ?? 'No tax' }} ({{ rtrim(rtrim(number_format($line->tax_rate, 2), '0'), '.') }}%)</td><td class="num">SAR {{ number_format($line->total_amount, 2) }}</td></tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:22px">This bill was created before line items, so it only carries header totals.</td></tr>
        @endforelse
      </table></div></div>
      @if($bill->lines->count() > 0)
      <div class="grid2" style="margin-top:16px">
        <div class="card"><h3 style="margin-top:0">Tax summary</h3><div class="tbl-wrap"><table class="data">
          <tr><th>Tax</th><th>Taxable amount</th><th>Tax amount</th></tr>
          @foreach($taxSummary as $row)<tr><td>{{ $row['name'] }} ({{ rtrim(rtrim(number_format($row['rate'], 2), '0'), '.') }}%)</td><td class="num">SAR {{ number_format($row['taxable'], 2) }}</td><td class="num">SAR {{ number_format($row['tax'], 2) }}</td></tr>@endforeach
        </table></div>
        @if($bill->notes)<p style="color:var(--muted);margin-bottom:0"><b style="color:var(--ink)">Notes:</b> {{ $bill->notes }}</p>@endif
        </div>
        <div class="card"><h3 style="margin-top:0">Payments</h3>
          @forelse($bill->payments as $p)
          <div style="display:flex;gap:10px;align-items:center;padding:7px 0;border-bottom:1px solid var(--line)"><span>{{ $p->date->format('d M Y') }}</span><span class="chip chip-n">{{ $p->mode }}</span><span style="color:var(--muted)">{{ $p->bankAccount->bank_name ?? '' }}</span><span class="sp" style="flex:1"></span><b class="num">SAR {{ number_format($p->amount, 2) }}</b><form method="POST" action="{{ route('app.payments.destroy', $p->id) }}" data-confirm="Delete this payment? The bill balance and status will be recalculated.">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form></div>
          @empty<p style="color:var(--muted)">No payments recorded yet.</p>@endforelse
          @if($bill->creditApplications->count() > 0)
          <h3>Credits applied</h3>
          @foreach($bill->creditApplications as $app)
          <div style="display:flex;gap:10px;align-items:center;padding:7px 0;border-bottom:1px solid var(--line)"><a href="{{ route('app.vendor-credits.show', $app->vendorCredit->number) }}"><b>{{ $app->vendorCredit->number }}</b></a><span class="sp" style="flex:1"></span><b class="num">SAR {{ number_format($app->amount, 2) }}</b></div>
          @endforeach
          @endif
        </div>
      </div>
      @endif


      @include('app.partials.unused-payments', ['doc' => $bill, 'docKind' => 'bill'])
      @include('app.partials.attachments', ['attachType' => 'bill', 'attachId' => $bill->id])
      @include('app.partials.module-guide', ['guide' => 'purchases'])
@endsection
