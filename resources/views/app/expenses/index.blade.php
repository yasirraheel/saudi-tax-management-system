@extends('layouts.app')
@section('title', 'Expenses - Mizan')
@section('content')
@php($chip = ['Posted' => 'chip-n', 'Ready to post' => 'chip-n', 'Draft' => 'chip-c', 'VAT check' => 'chip-o', 'Active' => 'chip-n', 'Trial' => 'chip-c', 'Suspended' => 'chip-o', 'Invited' => 'chip-c'])
      <div class="page-head"><div><h2>Expenses</h2><p>Day to day costs, with receipts attached and VAT separated.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('app.expenses.create') }}">+ New expense</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Expenses</div><div class="val num">{{ $stats['count'] }}</div><div class="sub">This period</div></div>
        <div class="kpi"><div class="lbl">Total spent</div><div class="val num">SAR {{ number_format($stats['gross']) }}</div><div class="sub">Including VAT</div></div>
        <div class="kpi"><div class="lbl">VAT paid</div><div class="val num">SAR {{ number_format($stats['vat']) }}</div><div class="sub">On expenses</div></div>
        <div class="kpi"><div class="lbl">VAT checks</div><div class="val num">{{ $stats['checks'] }}</div><div class="sub">Need review</div></div>
      </div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Number</th><th>Paid to</th><th>Date</th><th>Category</th><th>Total</th><th>Status</th></tr>
        @foreach($expenses as $e)
        <tr><td><b>{{ $e['number'] }}</b></td><td>{{ $e['contact'] }}</td><td>{{ $e['date'] }}</td><td>{{ $e['category'] }}</td><td class="num"><b>SAR {{ number_format($e['gross']) }}</b></td><td><span class="chip {{ $chip[$e['status']] ?? 'chip-c' }}">{{ $e['status'] }}</span></td></tr>
        @endforeach
      </table></div></div>

@endsection
