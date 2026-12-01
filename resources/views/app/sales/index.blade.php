@extends('layouts.app')
@section('title', 'Sales - Mizan')
@section('content')
@php($chip = ['Sent' => 'chip-n', 'Open' => 'chip-n', 'Partially Paid' => 'chip-o', 'Paid' => 'chip-c', 'Draft' => 'chip-o', 'VAT check' => 'chip-o', 'Active' => 'chip-n', 'Trial' => 'chip-c', 'Suspended' => 'chip-o', 'Invited' => 'chip-c'])
      <div class="page-head"><div><h2>Sales</h2><p>Customer invoices. Output VAT is tracked on every invoice.</p></div><div class="sp"></div><a class="btn btn-line btn-sm" href="{{ route('app.payments.received') }}">Payments Received</a><a class="btn btn-line btn-sm" href="{{ route('app.credit-notes.index') }}">Credit Notes</a><a class="btn btn-o btn-sm" href="{{ route('app.sales.create') }}">+ New invoice</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Invoices</div><div class="val num">{{ $stats['count'] }}</div><div class="sub">This period</div></div>
        <div class="kpi"><div class="lbl">Total invoiced</div><div class="val num">SAR {{ number_format($stats['gross']) }}</div><div class="sub">Including VAT</div></div>
        <div class="kpi"><div class="lbl">Output VAT</div><div class="val num">SAR {{ number_format($stats['vat']) }}</div><div class="sub">For the VAT return</div></div>
        <div class="kpi"><div class="lbl">Balance due</div><div class="val num">SAR {{ number_format($stats['balance']) }}</div><div class="sub">Still to collect</div></div>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Date</th><th>Invoice</th><th>Customer</th><th>Status</th><th>Due date</th><th>Amount</th><th>Balance due</th><th style="text-align:right">Actions</th></tr>
        @forelse($invoices as $i)
        <tr><td>{{ \Illuminate\Support\Carbon::parse($i['date'])->format('d M Y') }}</td><td><a href="{{ route('app.sales.show', $i['number']) }}"><b>{{ $i['number'] }}</b></a></td><td>{{ $i['contact'] }}</td><td><span class="chip {{ $chip[$i['status']] ?? 'chip-n' }}">{{ $i['status'] }}</span></td><td>{{ $i['due_date'] ? \Illuminate\Support\Carbon::parse($i['due_date'])->format('d M Y') : '' }}</td><td class="num">SAR {{ number_format($i['gross'], 2) }}</td><td class="num">SAR {{ number_format($i['balance'], 2) }}</td><td class="num" style="white-space:nowrap"><a class="act-btn" href="{{ route('app.sales.show', $i['number']) }}">View</a> <a class="act-btn" href="{{ route('app.sales.edit', $i['number']) }}">Edit</a> <form method="POST" action="{{ route('app.sales.destroy', $i['number']) }}" style="display:inline" data-confirm="Delete invoice {{ $i['number'] }}? Its payments and credit applications are removed too.">@csrf @method('DELETE')<button type="submit" class="act-btn danger">Delete</button></form></td></tr>
        @empty
        <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:26px">No invoices yet. Create your first invoice and it will appear here.</td></tr>
        @endforelse
      </table></div></div>


      @include('app.partials.module-guide', ['guide' => 'sales'])
@endsection
