@extends('layouts.app')
@section('title', 'Quote '.$quote->number.' - Mizan')
@section('content')
@php($chip = ['Sent' => 'chip-n', 'Accepted' => 'chip-c', 'Invoiced' => 'chip-c', 'Draft' => 'chip-o', 'Declined' => 'chip-o', 'Expired' => 'chip-o'])
      <div class="page-head"><div><h2>Quote {{ $quote->number }} <span class="chip {{ $chip[$quote->displayStatus()] ?? 'chip-n' }}">{{ $quote->displayStatus() }}</span></h2><p>{{ $quote->contact->name ?? '' }} · {{ $quote->date->format('d M Y') }}@if($quote->expiry_date) · Valid until {{ $quote->expiry_date->format('d M Y') }}@endif @if($quote->reference) · Ref {{ $quote->reference }}@endif</p></div><div class="sp"></div>
        @if($quote->status === 'Draft')<form method="POST" action="{{ route('app.quotes.mark-sent', $quote->number) }}">@csrf<button class="btn btn-green btn-sm" type="submit">Mark as Sent</button></form>@endif
        @if(in_array($quote->status, ['Draft', 'Sent'], true))<form method="POST" action="{{ route('app.quotes.accept', $quote->number) }}">@csrf<button class="btn btn-o btn-sm" type="submit">Mark Accepted</button></form><form method="POST" action="{{ route('app.quotes.decline', $quote->number) }}">@csrf<button class="btn btn-line btn-sm" type="submit">Mark Declined</button></form>@endif
        @if($quote->status !== 'Invoiced')<form method="POST" action="{{ route('app.quotes.convert', $quote->number) }}" data-confirm="Convert quote {{ $quote->number }} to a draft invoice? The quote will be marked as Invoiced.">@csrf<button class="btn btn-o btn-sm" type="submit">Convert to Invoice</button></form>@endif
        @if($quote->status === 'Invoiced' && $quote->invoice)<a class="btn btn-o btn-sm" href="{{ route('app.sales.show', $quote->invoice->number) }}">Invoice {{ $quote->invoice->number }}</a>@endif
        <a class="btn btn-line btn-sm" href="{{ route('app.quotes.pdf', $quote->number) }}">Download PDF</a>
        @if($quote->status !== 'Invoiced')<a class="btn btn-line btn-sm" href="{{ route('app.quotes.edit', $quote->number) }}">Edit</a>@endif
        <form method="POST" action="{{ route('app.quotes.destroy', $quote->number) }}" data-confirm="Delete quote {{ $quote->number }}?">@csrf @method('DELETE')<button class="btn btn-line btn-sm" type="submit">Delete</button></form>
      </div>
      @include('app.partials.lifecycle', ['kind' => 'quote', 'status' => $quote->status, 'flag' => $quote->displayStatus() !== $quote->status ? $quote->displayStatus() : null])
      <div class="kpis">
        <div class="kpi"><div class="lbl">Total</div><div class="val num">SAR {{ number_format($quote->gross, 2) }}</div><div class="sub">Net SAR {{ number_format($quote->net, 2) }} + VAT SAR {{ number_format($quote->vat_amount, 2) }}</div></div>
        <div class="kpi"><div class="lbl">Status</div><div class="val">{{ $quote->displayStatus() }}</div><div class="sub">{{ $quote->status === 'Invoiced' ? 'Converted to an invoice' : 'Quotes never post to the ledger or the VAT return' }}</div></div>
        <div class="kpi"><div class="lbl">Lines</div><div class="val num">{{ $quote->lines->count() }}</div><div class="sub">Items and services</div></div>
        <div class="kpi"><div class="lbl">Tax mode</div><div class="val">{{ ucfirst($quote->tax_mode) }}</div><div class="sub">Item tax preference</div></div>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Item details</th><th>Qty</th><th>Rate</th><th>Disc %</th><th>Tax</th><th>Amount</th></tr>
        @forelse($quote->lines as $line)
        <tr><td><b>{{ $line->item->name ?? '' }}</b>@if($line->description)<br><span style="color:var(--muted)">{{ $line->description }}</span>@endif</td><td class="num">{{ rtrim(rtrim(number_format($line->quantity, 2), '0'), '.') }}</td><td class="num">SAR {{ number_format($line->rate, 2) }}</td><td class="num">{{ rtrim(rtrim(number_format($line->discount_pct, 2), '0'), '.') }}%</td><td>{{ $line->tax->name ?? 'No tax' }} ({{ rtrim(rtrim(number_format($line->tax_rate, 2), '0'), '.') }}%)</td><td class="num">SAR {{ number_format($line->total_amount, 2) }}</td></tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:22px">No lines on this quote.</td></tr>
        @endforelse
      </table></div></div>
      @if($quote->lines->count() > 0)
      <div class="grid2" style="margin-top:16px">
        <div class="card"><h3 style="margin-top:0">Tax summary</h3><div class="tbl-wrap"><table class="data">
          <tr><th>Tax</th><th>Taxable amount</th><th>Tax amount</th></tr>
          @foreach($taxSummary as $row)<tr><td>{{ $row['name'] }} ({{ rtrim(rtrim(number_format($row['rate'], 2), '0'), '.') }}%)</td><td class="num">SAR {{ number_format($row['taxable'], 2) }}</td><td class="num">SAR {{ number_format($row['tax'], 2) }}</td></tr>@endforeach
        </table></div>
        @if($quote->notes)<p style="color:var(--muted);margin-bottom:0"><b style="color:var(--ink)">Notes:</b> {{ $quote->notes }}</p>@endif
        </div>
        <div class="card"><h3 style="margin-top:0">What happens next</h3><p style="color:var(--muted)">@if($quote->status === 'Invoiced')This quote became invoice <b style="color:var(--ink)">{{ $quote->invoice->number ?? '' }}</b>. The VAT counts from that invoice, not from the quote.@else When the customer agrees, mark the quote accepted and convert it to an invoice. The invoice starts as a draft with the same lines and totals. @endif</p></div>
      </div>
      @endif


      @include('app.partials.attachments', ['attachType' => 'quote', 'attachId' => $quote->id])
      @include('app.partials.module-guide', ['guide' => 'quotes'])
@endsection
