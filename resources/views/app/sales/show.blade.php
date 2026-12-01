@extends('layouts.app')
@section('title', 'Invoice '.$invoice->number.' - Mizan')
@section('content')
@php($chip = ['Sent' => 'chip-n', 'Open' => 'chip-n', 'Partially Paid' => 'chip-o', 'Paid' => 'chip-c', 'Draft' => 'chip-o', 'VAT check' => 'chip-o', 'Active' => 'chip-n', 'Trial' => 'chip-c', 'Suspended' => 'chip-o', 'Invited' => 'chip-c'])
      <div class="page-head"><div><h2>Invoice {{ $invoice->number }} <span class="chip {{ $chip[$invoice->status] ?? 'chip-n' }}">{{ $invoice->status }}</span></h2><p>{{ $invoice->contact->name ?? '' }} · {{ $invoice->date->format('d M Y') }} · Due {{ $invoice->due_date ? $invoice->due_date->format('d M Y') : '' }}</p></div><div class="sp"></div>
        @if($invoice->status === 'Draft')<form method="POST" action="{{ route('app.sales.mark-sent', $invoice->number) }}">@csrf<button class="btn btn-green btn-sm" type="submit">Mark as Sent</button></form>@endif
        @if($invoice->status !== 'Draft' && $invoice->balanceDue() > 0)<a class="btn btn-o btn-sm" href="{{ route('app.payments.create', ['invoice' => $invoice->number]) }}">Record Payment</a>@endif
        @if($invoice->status !== 'Draft')<a class="btn btn-line btn-sm" href="{{ route('app.credit-notes.create', ['invoice' => $invoice->number]) }}">Create Credit Note</a>@endif
        <a class="btn btn-line btn-sm" href="{{ route('app.sales.edit', $invoice->number) }}">Edit</a>
        <a class="btn btn-line btn-sm" href="{{ route('app.sales.pdf', $invoice->number) }}">Download PDF</a>
        @if($invoice->status !== 'Draft')<form method="POST" action="{{ route('app.sales.email', $invoice->number) }}">@csrf<button class="btn btn-line btn-sm" type="submit">Email Invoice</button></form>@endif
        <form method="POST" action="{{ route('app.sales.destroy', $invoice->number) }}" data-confirm="Delete invoice {{ $invoice->number }}? Its payments and credit applications are removed too.">@csrf @method('DELETE')<button class="btn btn-line btn-sm" type="submit">Delete</button></form>
      </div>
      @include('app.partials.lifecycle', ['kind' => 'invoice', 'status' => $invoice->status, 'overdue' => !in_array($invoice->status, ['Draft', 'Paid'], true) && $invoice->due_date && $invoice->due_date->isPast() && $invoice->balanceDue() > 0])
      <div class="kpis">
        <div class="kpi"><div class="lbl">Total</div><div class="val num">SAR {{ number_format($invoice->gross, 2) }}</div><div class="sub">Net SAR {{ number_format($invoice->net, 2) }} + VAT SAR {{ number_format($invoice->vat_amount, 2) }}</div></div>
        <div class="kpi"><div class="lbl">Payments received</div><div class="val num">SAR {{ number_format($invoice->amount_paid, 2) }}</div><div class="sub">{{ $invoice->payments->count() }} payment(s)</div></div>
        <div class="kpi"><div class="lbl">Credits applied</div><div class="val num">SAR {{ number_format($invoice->credit_applied, 2) }}</div><div class="sub">From credit notes</div></div>
        <div class="kpi"><div class="lbl">Balance due</div><div class="val num">SAR {{ number_format($invoice->balanceDue(), 2) }}</div><div class="sub">{{ $invoice->balanceDue() <= 0 ? 'Fully settled' : 'Still to collect' }}</div></div>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Item details</th><th>Qty</th><th>Rate</th><th>Disc %</th><th>Tax</th><th>Amount</th></tr>
        @forelse($invoice->lines as $line)
        <tr><td><b>{{ $line->item->name ?? '' }}</b>@if($line->description)<br><span style="color:var(--muted)">{{ $line->description }}</span>@endif</td><td class="num">{{ rtrim(rtrim(number_format($line->quantity, 2), '0'), '.') }}</td><td class="num">SAR {{ number_format($line->rate, 2) }}</td><td class="num">{{ rtrim(rtrim(number_format($line->discount_pct, 2), '0'), '.') }}%</td><td>{{ $line->tax->name ?? 'No tax' }} ({{ rtrim(rtrim(number_format($line->tax_rate, 2), '0'), '.') }}%)</td><td class="num">SAR {{ number_format($line->total_amount, 2) }}</td></tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:22px">This invoice was created before line items, so it only carries header totals.</td></tr>
        @endforelse
      </table></div></div>
      @if($invoice->lines->count() > 0)
      <div class="grid2" style="margin-top:16px">
        <div class="card"><h3 style="margin-top:0">Tax summary</h3><div class="tbl-wrap"><table class="data">
          <tr><th>Tax</th><th>Taxable amount</th><th>Tax amount</th></tr>
          @foreach($taxSummary as $row)<tr><td>{{ $row['name'] }} ({{ rtrim(rtrim(number_format($row['rate'], 2), '0'), '.') }}%)</td><td class="num">SAR {{ number_format($row['taxable'], 2) }}</td><td class="num">SAR {{ number_format($row['tax'], 2) }}</td></tr>@endforeach
        </table></div>
        @if($invoice->notes)<p style="color:var(--muted);margin-bottom:0"><b style="color:var(--ink)">Notes:</b> {{ $invoice->notes }}</p>@endif
        </div>
        <div class="card"><h3 style="margin-top:0">Payments</h3>
          @forelse($invoice->payments as $p)
          <div style="display:flex;gap:10px;align-items:center;padding:7px 0;border-bottom:1px solid var(--line)"><span>{{ $p->date->format('d M Y') }}</span><span class="chip chip-n">{{ $p->mode }}</span><span style="color:var(--muted)">{{ $p->bankAccount->bank_name ?? '' }}</span><span class="sp" style="flex:1"></span><b class="num">SAR {{ number_format($p->amount, 2) }}</b><form method="POST" action="{{ route('app.payments.destroy', $p->id) }}" data-confirm="Delete this payment? The invoice balance and status will be recalculated.">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form></div>
          @empty<p style="color:var(--muted)">No payments recorded yet.</p>@endforelse
          @if($invoice->creditApplications->count() > 0)
          <h3>Credits applied</h3>
          @foreach($invoice->creditApplications as $app)
          <div style="display:flex;gap:10px;align-items:center;padding:7px 0;border-bottom:1px solid var(--line)"><a href="{{ route('app.credit-notes.show', $app->creditNote->number) }}"><b>{{ $app->creditNote->number }}</b></a><span class="sp" style="flex:1"></span><b class="num">SAR {{ number_format($app->amount, 2) }}</b></div>
          @endforeach
          @endif
        </div>
      </div>
      @endif
@include('app.partials.fatoora-panel', ['doc' => $invoice, 'qrUrl' => route('app.sales.fatoora.qr', $invoice->number), 'xmlUrl' => route('app.sales.fatoora.xml', $invoice->number), 'sendUrl' => route('app.sales.fatoora.send', $invoice->number)])


      @include('app.partials.unused-payments', ['doc' => $invoice, 'docKind' => 'invoice'])
      @include('app.partials.attachments', ['attachType' => 'invoice', 'attachId' => $invoice->id])
      @include('app.partials.module-guide', ['guide' => 'sales'])
@endsection
