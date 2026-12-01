@extends('layouts.admin')
@section('title', 'Admin Dashboard - Mizan')
@section('content')
@php($chip = ['Sent' => 'chip-n', 'Open' => 'chip-n', 'Partially Paid' => 'chip-o', 'Paid' => 'chip-c', 'Draft' => 'chip-o', 'Posted' => 'chip-n', 'VAT check' => 'chip-o', 'Active' => 'chip-n', 'Trial' => 'chip-c', 'Suspended' => 'chip-o', 'Invited' => 'chip-c', 'Closed' => 'chip-c'])
      <div class="page-head"><div><h2>Platform overview</h2><p>All tenants on Mizan, at a glance.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('admin.tenants.create') }}">+ New tenant</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Active tenants</div><div class="val num">{{ $tenantCount }}</div><div class="sub">Companies on the platform</div></div>
        <div class="kpi"><div class="lbl">Active users</div><div class="val num">{{ $userCount }}</div><div class="sub">Across all companies</div></div>
        <div class="kpi"><div class="lbl">Monthly revenue</div><div class="val num">SAR {{ number_format($mrr) }}</div><div class="sub">Subscriptions only</div></div>
        <div class="kpi"><div class="lbl">Trials running</div><div class="val num">{{ $trials }}</div><div class="sub">On a free trial now</div></div>
      </div>
      <div class="card"><h3>Recent tenants</h3><div class="tbl-wrap"><table class="data">
        <tr><th>Company</th><th>Owner</th><th>Plan</th><th>Users</th><th>Status</th><th>Joined</th></tr>
        @foreach($tenants as $t)
        <tr><td><b>{{ $t['company'] }}</b></td><td>{{ $t['owner'] }}</td><td>{{ $t['plan'] }}</td><td class="num">{{ $t['users'] }}</td><td><span class="chip {{ $chip[$t['status']] ?? 'chip-c' }}">{{ $t['status'] }}</span></td><td>{{ $t['joined'] }}</td></tr>
        @endforeach
      </table></div></div>

@endsection
