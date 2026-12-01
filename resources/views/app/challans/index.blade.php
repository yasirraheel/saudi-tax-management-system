@extends('layouts.app')
@section('title', 'Delivery Challans - Mizan')
@section('content')
@php($chip = ['Dispatched' => 'chip-n', 'Delivered' => 'chip-c', 'Invoiced' => 'chip-c', 'Draft' => 'chip-o'])
      <div class="page-head"><div><h2>Delivery Challans</h2><p>Proof of delivery for goods you send out. A challan becomes an invoice when it is billed.</p></div><div class="sp"></div><a class="btn btn-line btn-sm" href="{{ route('app.sales.index') }}">Sales</a><a class="btn btn-o btn-sm" href="{{ route('app.challans.create') }}">+ New challan</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Challans</div><div class="val num">{{ $stats['count'] }}</div><div class="sub">All time</div></div>
        <div class="kpi"><div class="lbl">Goods value</div><div class="val num">SAR {{ number_format($stats['gross']) }}</div><div class="sub">Including VAT</div></div>
        <div class="kpi"><div class="lbl">On the road</div><div class="val num">{{ $stats['dispatched'] }}</div><div class="sub">Dispatched, not yet delivered</div></div>
        <div class="kpi"><div class="lbl">Delivered</div><div class="val num">{{ $stats['delivered'] }}</div><div class="sub">Completed deliveries</div></div>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Challan</th><th>Customer</th><th>Status</th><th>Reference</th><th>Amount</th><th style="text-align:right">Actions</th></tr>
        @forelse($challans as $ch)
        <tr><td>{{ $ch->date->format('d M Y') }}</td><td><a href="{{ route('app.challans.show', $ch->number) }}"><b>{{ $ch->number }}</b></a></td><td>{{ $ch->contact->name ?? '' }}</td><td><span class="chip {{ $chip[$ch->status] ?? 'chip-n' }}">{{ $ch->status }}</span></td><td>{{ $ch->reference ?? '' }}</td><td class="num">SAR {{ number_format($ch->gross, 2) }}</td><td class="num" style="white-space:nowrap"><a class="act-btn" href="{{ route('app.challans.show', $ch->number) }}">View</a> @if($ch->status !== 'Invoiced')<a class="act-btn" href="{{ route('app.challans.edit', $ch->number) }}">Edit</a> @endif<form method="POST" action="{{ route('app.challans.destroy', $ch->number) }}" style="display:inline" data-confirm="Delete challan {{ $ch->number }}?">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form></td></tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:26px">No delivery challans yet. Create your first challan and it will appear here.</td></tr>
        @endforelse
      </table></div></div>


      @include('app.partials.module-guide', ['guide' => 'challans'])
@endsection
