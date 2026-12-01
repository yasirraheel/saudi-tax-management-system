@extends('layouts.app')
@section('title', 'Sales - Mizan')
@section('content')
@php($chip = ['Posted' => 'chip-n', 'Ready to post' => 'chip-n', 'Draft' => 'chip-c', 'VAT check' => 'chip-o', 'Active' => 'chip-n', 'Trial' => 'chip-c', 'Suspended' => 'chip-o', 'Invited' => 'chip-c'])
      <div class="page-head"><div><h2>Sales</h2><p>Customer invoices. Output VAT is tracked on every invoice.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.sales.create') }}">+ New invoice</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Invoices</div><div class="val num">{{ $stats['count'] }}</div><div class="sub">This period</div></div>
        <div class="kpi"><div class="lbl">Total invoiced</div><div class="val num">SAR {{ number_format($stats['gross']) }}</div><div class="sub">Including VAT</div></div>
        <div class="kpi"><div class="lbl">Output VAT</div><div class="val num">SAR {{ number_format($stats['vat']) }}</div><div class="sub">For the VAT return</div></div>
        <div class="kpi"><div class="lbl">Drafts</div><div class="val num">{{ $stats['drafts'] }}</div><div class="sub">Not posted yet</div></div>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Number</th><th>Customer</th><th>Date</th><th>Net</th><th>VAT</th><th>Total</th><th>Status</th><th></th></tr>
        @foreach($invoices as $inv)
        <tr><td><b>{{ $inv['number'] }}</b></td><td>{{ $inv['contact'] }}</td><td>{{ $inv['date'] }}</td><td class="num">SAR {{ number_format($inv['net']) }}</td><td class="num">SAR {{ number_format($inv['vat']) }}</td><td class="num"><b>SAR {{ number_format($inv['gross']) }}</b></td><td><span class="chip {{ $chip[$inv['status']] ?? 'chip-c' }}">{{ $inv['status'] }}</span></td><td><a href="{{ route('app.sales.edit', $inv['number']) }}">Edit</a></td></tr>
        @endforeach
      </table></div></div>

@endsection
