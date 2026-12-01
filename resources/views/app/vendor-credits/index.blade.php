@extends('layouts.app')
@section('title', 'Vendor Credits - Mizan')
@section('content')
@php($chip = ['Open' => 'chip-n', 'Closed' => 'chip-c'])
      <div class="page-head"><div><h2>Vendor Credits</h2><p>Credits your suppliers issued to you. A credit applies to its bill first, and any rest stays as open credit.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.vendor-credits.create') }}">+ New vendor credit</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Vendor credits</div><div class="val num">{{ $stats['count'] }}</div><div class="sub">Received so far</div></div>
        <div class="kpi"><div class="lbl">Total credited</div><div class="val num">SAR {{ number_format($stats['total'], 2) }}</div><div class="sub">Including VAT</div></div>
        <div class="kpi"><div class="lbl">Open credit</div><div class="val num">SAR {{ number_format($stats['open'], 2) }}</div><div class="sub">Still available to apply</div></div>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Vendor credit</th><th>Vendor</th><th>Bill</th><th>Status</th><th>Amount</th><th>Balance</th><th style="text-align:right">Actions</th></tr>
        @forelse($credits as $n)
        <tr><td>{{ $n->date->format('d M Y') }}</td><td><a href="{{ route('app.vendor-credits.show', $n->number) }}"><b>{{ $n->number }}</b></a></td><td>{{ $n->contact->name ?? '' }}</td><td>{{ $n->bill->number ?? '' }}</td><td><span class="chip {{ $chip[$n->status] ?? 'chip-n' }}">{{ $n->status }}</span></td><td class="num">SAR {{ number_format($n->gross, 2) }}</td><td class="num">SAR {{ number_format($n->balance(), 2) }}</td><td class="num" style="white-space:nowrap"><a class="act-btn" href="{{ route('app.vendor-credits.show', $n->number) }}">View</a> <form method="POST" action="{{ route('app.vendor-credits.destroy', $n->number) }}" style="display:inline" data-confirm="Delete vendor credit {{ $n->number }}? Its applications will be reversed.">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form></td></tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px">No vendor credits yet. Create one from a bill, or start one here.</td></tr>
        @endforelse
      </table></div></div>


      @include('app.partials.module-guide', ['guide' => 'vendor-credits'])
@endsection
