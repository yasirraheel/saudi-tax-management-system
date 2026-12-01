@extends('layouts.app')
@section('title', 'Credit note '.$note->number.' - Mizan')
@section('content')
@php($chip = ['Open' => 'chip-n', 'Closed' => 'chip-c'])
      <div class="page-head"><div><h2>Credit note {{ $note->number }} <span class="chip {{ $chip[$note->status] ?? 'chip-n' }}">{{ $note->status }}</span></h2><p>{{ $note->contact->name ?? '' }} · {{ $note->date->format('d M Y') }}@if($note->reason) · {{ $note->reason }}@endif</p></div><div class="sp"></div>
        <form method="POST" action="{{ route('app.credit-notes.destroy', $note->number) }}" data-confirm="Delete credit note {{ $note->number }}? Its applications will be reversed.">@csrf @method('DELETE')<button class="btn btn-line btn-sm" type="submit">Delete</button></form>
      </div>
      @include('app.partials.lifecycle', ['kind' => 'credit_note', 'status' => $note->status])
      <div class="kpis">
        <div class="kpi"><div class="lbl">Total credit</div><div class="val num">SAR {{ number_format($note->gross, 2) }}</div><div class="sub">Net SAR {{ number_format($note->net, 2) }} + VAT SAR {{ number_format($note->vat_amount, 2) }}</div></div>
        <div class="kpi"><div class="lbl">Applied</div><div class="val num">SAR {{ number_format($note->applied_amount, 2) }}</div><div class="sub">Settled against invoices</div></div>
        <div class="kpi"><div class="lbl">Open balance</div><div class="val num">SAR {{ number_format($note->balance(), 2) }}</div><div class="sub">Credit the customer still holds</div></div>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Item details</th><th>Qty</th><th>Rate</th><th>Disc %</th><th>Tax</th><th>Amount</th></tr>
        @foreach($note->lines as $line)
        <tr><td><b>{{ $line->item->name ?? '' }}</b>@if($line->description)<br><span style="color:var(--muted)">{{ $line->description }}</span>@endif</td><td class="num">{{ rtrim(rtrim(number_format($line->quantity, 2), '0'), '.') }}</td><td class="num">SAR {{ number_format($line->rate, 2) }}</td><td class="num">{{ rtrim(rtrim(number_format($line->discount_pct, 2), '0'), '.') }}%</td><td>{{ $line->tax->name ?? 'No tax' }} ({{ rtrim(rtrim(number_format($line->tax_rate, 2), '0'), '.') }}%)</td><td class="num">SAR {{ number_format($line->total_amount, 2) }}</td></tr>
        @endforeach
      </table></div></div>
      <div class="grid2" style="margin-top:16px">
        <div class="card"><h3 style="margin-top:0">Applied to</h3>
          @forelse($note->applications as $app)
          <div style="display:flex;gap:10px;align-items:center;padding:7px 0;border-bottom:1px solid var(--line)"><a href="{{ route('app.sales.show', $app->invoice->number) }}"><b>{{ $app->invoice->number }}</b></a><span class="sp" style="flex:1"></span><b class="num">SAR {{ number_format($app->amount, 2) }}</b></div>
          @empty<p style="color:var(--muted)">Not applied to any invoice yet.</p>@endforelse
        </div>
        <div class="card"><h3 style="margin-top:0">Apply credit</h3>
          @if($note->balance() > 0 && $openInvoices->count() > 0)
          <form method="POST" action="{{ route('app.credit-notes.apply', $note->number) }}">@csrf
            <div class="field"><label>Invoice</label><select name="invoice_id">@foreach($openInvoices as $i)<option value="{{ $i->id }}">{{ $i->number }} · Balance SAR {{ number_format($i->balanceDue(), 2) }}</option>@endforeach</select></div>
            <div class="field"><label>Amount (SAR)</label><input type="number" step="0.01" min="0.01" name="amount" required value="{{ number_format($note->balance(), 2, '.', '') }}"></div>
            <button class="btn btn-green" type="submit">Apply credit</button>
          </form>
          @elseif($note->balance() <= 0)<p style="color:var(--muted)">This note is fully applied.</p>
          @else<p style="color:var(--muted)">This customer has no open invoice with a balance right now.</p>@endif
        </div>
      </div>
@include('app.partials.fatoora-panel', ['doc' => $note, 'qrUrl' => route('app.credit-notes.fatoora.qr', $note->number), 'xmlUrl' => route('app.credit-notes.fatoora.xml', $note->number), 'sendUrl' => route('app.credit-notes.fatoora.send', $note->number)])


      @include('app.partials.attachments', ['attachType' => 'credit_note', 'attachId' => $note->id])
      @include('app.partials.module-guide', ['guide' => 'credit-notes'])
@endsection
