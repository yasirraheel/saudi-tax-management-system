@extends('layouts.app')
@section('title', 'Purchases - Mizan')
@section('content')
@php($chip = ['Sent' => 'chip-n', 'Open' => 'chip-n', 'Partially Paid' => 'chip-o', 'Paid' => 'chip-c', 'Draft' => 'chip-o', 'VAT check' => 'chip-o', 'Active' => 'chip-n', 'Trial' => 'chip-c', 'Suspended' => 'chip-o', 'Invited' => 'chip-c'])
      <div class="page-head"><div><h2>Purchases</h2><p>Supplier bills. Input VAT is tracked on every bill, ready to claim back.</p></div><div class="sp"></div><a class="btn btn-line btn-sm" href="{{ route('app.payments.made') }}">Payments Made</a><a class="btn btn-line btn-sm" href="{{ route('app.vendor-credits.index') }}">Vendor Credits</a><a class="btn btn-o btn-sm" href="{{ route('app.purchases.create') }}">+ New bill</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Bills</div><div class="val num">{{ $stats['count'] }}</div><div class="sub">This period</div></div>
        <div class="kpi"><div class="lbl">Total billed</div><div class="val num">SAR {{ number_format($stats['gross']) }}</div><div class="sub">Including VAT</div></div>
        <div class="kpi"><div class="lbl">Input VAT</div><div class="val num">SAR {{ number_format($stats['vat']) }}</div><div class="sub">Claimable on the return</div></div>
        <div class="kpi"><div class="lbl">Balance due</div><div class="val num">SAR {{ number_format($stats['balance']) }}</div><div class="sub">Still to pay</div></div>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Bill</th><th>Vendor</th><th>Status</th><th>Due date</th><th>Amount</th><th>Balance due</th><th style="text-align:right">Actions</th></tr>
        @forelse($bills as $b)
        <tr><td>{{ \Illuminate\Support\Carbon::parse($b['date'])->format('d M Y') }}</td><td><a href="{{ route('app.purchases.show', $b['number']) }}"><b>{{ $b['number'] }}</b></a></td><td>{{ $b['contact'] }}</td><td><span class="chip {{ $chip[$b['status']] ?? 'chip-n' }}">{{ $b['status'] }}</span></td><td>{{ $b['due_date'] ? \Illuminate\Support\Carbon::parse($b['due_date'])->format('d M Y') : '' }}</td><td class="num">SAR {{ number_format($b['gross'], 2) }}</td><td class="num">SAR {{ number_format($b['balance'], 2) }}</td><td class="num" style="white-space:nowrap"><a class="act-btn" href="{{ route('app.purchases.show', $b['number']) }}">View</a> <a class="act-btn" href="{{ route('app.purchases.edit', $b['number']) }}">Edit</a> <form method="POST" action="{{ route('app.purchases.destroy', $b['number']) }}" style="display:inline" data-confirm="Delete bill {{ $b['number'] }}? Its payments and credit applications are removed too.">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form></td></tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px">No bills yet. Record your first supplier bill and it will appear here.</td></tr>
        @endforelse
      </table></div></div>


      @include('app.partials.module-guide', ['guide' => 'purchases'])
@endsection
