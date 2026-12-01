@extends('layouts.app')
@section('title', 'Vendor credit '.$credit->number.' - Mizan')
@section('content')
@php($chip = ['Open' => 'chip-n', 'Closed' => 'chip-c'])
      <div class="page-head"><div><h2>Vendor credit {{ $credit->number }} <span class="chip {{ $chip[$credit->status] ?? 'chip-n' }}">{{ $credit->status }}</span></h2><p>{{ $credit->contact->name ?? '' }} · {{ $credit->date->format('d M Y') }}@if($credit->reason) · {{ $credit->reason }}@endif</p></div><div class="sp"></div>
        <form method="POST" action="{{ route('app.vendor-credits.destroy', $credit->number) }}" data-confirm="Delete vendor credit {{ $credit->number }}? Its applications will be reversed.">@csrf @method('DELETE')<button class="btn btn-line btn-sm" type="submit">Delete</button></form>
      </div>
      @include('app.partials.lifecycle', ['kind' => 'vendor_credit', 'status' => $credit->status])
      <div class="kpis">
        <div class="kpi"><div class="lbl">Total credit</div><div class="val num">SAR {{ number_format($credit->gross, 2) }}</div><div class="sub">Net SAR {{ number_format($credit->net, 2) }} + VAT SAR {{ number_format($credit->vat_amount, 2) }}</div></div>
        <div class="kpi"><div class="lbl">Applied</div><div class="val num">SAR {{ number_format($credit->applied_amount, 2) }}</div><div class="sub">Settled against bills</div></div>
        <div class="kpi"><div class="lbl">Open balance</div><div class="val num">SAR {{ number_format($credit->balance(), 2) }}</div><div class="sub">Credit you still hold with this vendor</div></div>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Item details</th><th>Qty</th><th>Rate</th><th>Disc %</th><th>Tax</th><th>Amount</th></tr>
        @foreach($credit->lines as $line)
        <tr><td><b>{{ $line->item->name ?? '' }}</b>@if($line->description)<br><span style="color:var(--muted)">{{ $line->description }}</span>@endif</td><td class="num">{{ rtrim(rtrim(number_format($line->quantity, 2), '0'), '.') }}</td><td class="num">SAR {{ number_format($line->rate, 2) }}</td><td class="num">{{ rtrim(rtrim(number_format($line->discount_pct, 2), '0'), '.') }}%</td><td>{{ $line->tax->name ?? 'No tax' }} ({{ rtrim(rtrim(number_format($line->tax_rate, 2), '0'), '.') }}%)</td><td class="num">SAR {{ number_format($line->total_amount, 2) }}</td></tr>
        @endforeach
      </table></div></div>
      <div class="grid2" style="margin-top:16px">
        <div class="card"><h3 style="margin-top:0">Applied to</h3>
          @forelse($credit->applications as $app)
          <div style="display:flex;gap:10px;align-items:center;padding:7px 0;border-bottom:1px solid var(--line)"><a href="{{ route('app.purchases.show', $app->bill->number) }}"><b>{{ $app->bill->number }}</b></a><span class="sp" style="flex:1"></span><b class="num">SAR {{ number_format($app->amount, 2) }}</b></div>
          @empty<p style="color:var(--muted)">Not applied to any bill yet.</p>@endforelse
        </div>
        <div class="card"><h3 style="margin-top:0">Apply credit</h3>
          @if($credit->balance() > 0 && $openBills->count() > 0)
          <form method="POST" action="{{ route('app.vendor-credits.apply', $credit->number) }}">@csrf
            <div class="field"><label>Bill</label><select name="bill_id">@foreach($openBills as $b)<option value="{{ $b->id }}">{{ $b->number }} · Balance SAR {{ number_format($b->balanceDue(), 2) }}</option>@endforeach</select></div>
            <div class="field"><label>Amount (SAR)</label><input type="number" step="0.01" min="0.01" name="amount" required value="{{ number_format($credit->balance(), 2, '.', '') }}"></div>
            <button class="btn btn-green" type="submit">Apply credit</button>
          </form>
          @elseif($credit->balance() <= 0)<p style="color:var(--muted)">This credit is fully applied.</p>
          @else<p style="color:var(--muted)">This vendor has no open bill with a balance right now.</p>@endif
        </div>
      </div>


      @include('app.partials.attachments', ['attachType' => 'vendor_credit', 'attachId' => $credit->id])
      @include('app.partials.module-guide', ['guide' => 'vendor-credits'])
@endsection
