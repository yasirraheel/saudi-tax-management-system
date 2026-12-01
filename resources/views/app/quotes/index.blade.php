@extends('layouts.app')
@section('title', 'Quotes - Mizan')
@section('content')
@php($chip = ['Sent' => 'chip-n', 'Accepted' => 'chip-c', 'Invoiced' => 'chip-c', 'Draft' => 'chip-o', 'Declined' => 'chip-o', 'Expired' => 'chip-o'])
      <div class="page-head"><div><h2>Quotes</h2><p>Estimates you send before the work starts. Accepted quotes convert to invoices.</p></div><div class="sp"></div><a class="btn btn-line btn-sm" href="{{ route('app.sales.index') }}">Sales</a><a class="btn btn-o btn-sm" href="{{ route('app.quotes.create') }}">+ New quote</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Quotes</div><div class="val num">{{ $stats['count'] }}</div><div class="sub">All time</div></div>
        <div class="kpi"><div class="lbl">Total quoted</div><div class="val num">SAR {{ number_format($stats['gross']) }}</div><div class="sub">Including VAT</div></div>
        <div class="kpi"><div class="lbl">Waiting on customer</div><div class="val num">{{ $stats['sent'] }}</div><div class="sub">Sent quotes</div></div>
        <div class="kpi"><div class="lbl">Accepted</div><div class="val num">{{ $stats['accepted'] }}</div><div class="sub">Ready to invoice</div></div>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Quote</th><th>Customer</th><th>Status</th><th>Expiry date</th><th>Amount</th><th style="text-align:right">Actions</th></tr>
        @forelse($quotes as $q)
        <tr><td>{{ $q->date->format('d M Y') }}</td><td><a href="{{ route('app.quotes.show', $q->number) }}"><b>{{ $q->number }}</b></a></td><td>{{ $q->contact->name ?? '' }}</td><td><span class="chip {{ $chip[$q->displayStatus()] ?? 'chip-n' }}">{{ $q->displayStatus() }}</span></td><td>{{ $q->expiry_date ? $q->expiry_date->format('d M Y') : '' }}</td><td class="num">SAR {{ number_format($q->gross, 2) }}</td><td class="num" style="white-space:nowrap"><a class="act-btn" href="{{ route('app.quotes.show', $q->number) }}">View</a> @if($q->status !== 'Invoiced')<a class="act-btn" href="{{ route('app.quotes.edit', $q->number) }}">Edit</a> @endif<form method="POST" action="{{ route('app.quotes.destroy', $q->number) }}" style="display:inline" data-confirm="Delete quote {{ $q->number }}?">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form></td></tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:26px">No quotes yet. Create your first quote and it will appear here.</td></tr>
        @endforelse
      </table></div></div>


      @include('app.partials.module-guide', ['guide' => 'quotes'])
@endsection
