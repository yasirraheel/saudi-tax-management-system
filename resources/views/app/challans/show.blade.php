@extends('layouts.app')
@section('title', 'Challan '.$challan->number.' - Mizan')
@section('content')
@php($chip = ['Dispatched' => 'chip-n', 'Delivered' => 'chip-c', 'Invoiced' => 'chip-c', 'Draft' => 'chip-o'])
      <div class="page-head"><div><h2>Challan {{ $challan->number }} <span class="chip {{ $chip[$challan->status] ?? 'chip-n' }}">{{ $challan->status }}</span></h2><p>{{ $challan->contact->name ?? '' }} · {{ $challan->date->format('d M Y') }}@if($challan->reference) · Ref {{ $challan->reference }}@endif</p></div><div class="sp"></div>
        @if($challan->status === 'Draft')<form method="POST" action="{{ route('app.challans.mark-dispatched', $challan->number) }}">@csrf<button class="btn btn-green btn-sm" type="submit">Mark as Dispatched</button></form>@endif
        @if(in_array($challan->status, ['Draft', 'Dispatched'], true))<form method="POST" action="{{ route('app.challans.mark-delivered', $challan->number) }}">@csrf<button class="btn btn-o btn-sm" type="submit">Mark as Delivered</button></form>@endif
        @if($challan->status !== 'Invoiced')<form method="POST" action="{{ route('app.challans.convert', $challan->number) }}" data-confirm="Convert challan {{ $challan->number }} to a draft invoice? The challan will be marked as Invoiced.">@csrf<button class="btn btn-o btn-sm" type="submit">Convert to Invoice</button></form>@endif
        @if($challan->status === 'Invoiced' && $challan->invoice)<a class="btn btn-o btn-sm" href="{{ route('app.sales.show', $challan->invoice->number) }}">Invoice {{ $challan->invoice->number }}</a>@endif
        <a class="btn btn-line btn-sm" href="{{ route('app.challans.pdf', $challan->number) }}">Download PDF</a>
        @if($challan->status !== 'Invoiced')<a class="btn btn-line btn-sm" href="{{ route('app.challans.edit', $challan->number) }}">Edit</a>@endif
        <form method="POST" action="{{ route('app.challans.destroy', $challan->number) }}" data-confirm="Delete challan {{ $challan->number }}?">@csrf @method('DELETE')<button class="btn btn-line btn-sm" type="submit">Delete</button></form>
      </div>
      @include('app.partials.lifecycle', ['kind' => 'challan', 'status' => $challan->status])
      <div class="kpis">
        <div class="kpi"><div class="lbl">Goods value</div><div class="val num">SAR {{ number_format($challan->gross, 2) }}</div><div class="sub">Net SAR {{ number_format($challan->net, 2) }} + VAT SAR {{ number_format($challan->vat_amount, 2) }}</div></div>
        <div class="kpi"><div class="lbl">Status</div><div class="val">{{ $challan->status }}</div><div class="sub">{{ $challan->status === 'Invoiced' ? 'Converted to an invoice' : 'Challans never post to the ledger or the VAT return' }}</div></div>
        <div class="kpi"><div class="lbl">Lines</div><div class="val num">{{ $challan->lines->count() }}</div><div class="sub">Items on this delivery</div></div>
        <div class="kpi"><div class="lbl">Tax mode</div><div class="val">{{ ucfirst($challan->tax_mode) }}</div><div class="sub">Item tax preference</div></div>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Item details</th><th>Qty</th><th>Rate</th><th>Disc %</th><th>Tax</th><th>Amount</th></tr>
        @forelse($challan->lines as $line)
        <tr><td><b>{{ $line->item->name ?? '' }}</b>@if($line->description)<br><span style="color:var(--muted)">{{ $line->description }}</span>@endif</td><td class="num">{{ rtrim(rtrim(number_format($line->quantity, 2), '0'), '.') }}</td><td class="num">SAR {{ number_format($line->rate, 2) }}</td><td class="num">{{ rtrim(rtrim(number_format($line->discount_pct, 2), '0'), '.') }}%</td><td>{{ $line->tax->name ?? 'No tax' }} ({{ rtrim(rtrim(number_format($line->tax_rate, 2), '0'), '.') }}%)</td><td class="num">SAR {{ number_format($line->total_amount, 2) }}</td></tr>
        @empty
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:22px">No lines on this challan.</td></tr>
        @endforelse
      </table></div></div>
      @if($challan->lines->count() > 0)
      <div class="grid2" style="margin-top:16px">
        <div class="card"><h3 style="margin-top:0">Tax summary</h3><div class="tbl-wrap"><table class="data">
          <tr><th>Tax</th><th>Taxable amount</th><th>Tax amount</th></tr>
          @foreach($taxSummary as $row)<tr><td>{{ $row['name'] }} ({{ rtrim(rtrim(number_format($row['rate'], 2), '0'), '.') }}%)</td><td class="num">SAR {{ number_format($row['taxable'], 2) }}</td><td class="num">SAR {{ number_format($row['tax'], 2) }}</td></tr>@endforeach
        </table></div>
        @if($challan->notes)<p style="color:var(--muted);margin-bottom:0"><b style="color:var(--ink)">Notes:</b> {{ $challan->notes }}</p>@endif
        </div>
        <div class="card"><h3 style="margin-top:0">What happens next</h3><p style="color:var(--muted)">@if($challan->status === 'Invoiced')This challan became invoice <b style="color:var(--ink)">{{ $challan->invoice->number ?? '' }}</b>. The VAT counts from that invoice, not from the challan.@else Send the goods out with this challan, mark it dispatched, then delivered when the customer signs. Convert it to an invoice when the delivery is billed. @endif</p></div>
      </div>
      @endif


      @include('app.partials.attachments', ['attachType' => 'challan', 'attachId' => $challan->id])
      @include('app.partials.module-guide', ['guide' => 'challans'])
@endsection
