@extends('layouts.admin')
@section('title', 'Admin Dashboard - Mizan')
@section('content')
@php($chip = ['Posted' => 'chip-n', 'Ready to post' => 'chip-n', 'Draft' => 'chip-c', 'VAT check' => 'chip-o', 'Active' => 'chip-n', 'Trial' => 'chip-c', 'Suspended' => 'chip-o', 'Invited' => 'chip-c'])
      <div class="page-head"><div><h2>Platform overview</h2><p>All tenants on Mizan, at a glance.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('admin.tenants.create') }}">+ New tenant</a></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Active tenants</div><div class="val num">128</div><div class="sub"><span class="up">▲ 6.2%</span> vs last quarter</div></div>
        <div class="kpi"><div class="lbl">Active users</div><div class="val num">342</div><div class="sub">Across all companies</div></div>
        <div class="kpi"><div class="lbl">Monthly revenue</div><div class="val num">SAR 8,940</div><div class="sub">Subscriptions only</div></div>
        <div class="kpi"><div class="lbl">Trials running</div><div class="val num">17</div><div class="sub">4 end this week</div></div>
      </div>
      <div class="card"><h3>Recent tenants</h3><div class="tbl-wrap"><table class="data">
        <tr><th>Company</th><th>Owner</th><th>Plan</th><th>Users</th><th>Status</th><th>Joined</th></tr>
        @foreach($tenants as $t)
        <tr><td><b>{{ $t['company'] }}</b></td><td>{{ $t['owner'] }}</td><td>{{ $t['plan'] }}</td><td class="num">{{ $t['users'] }}</td><td><span class="chip {{ $chip[$t['status']] ?? 'chip-c' }}">{{ $t['status'] }}</span></td><td>{{ $t['joined'] }}</td></tr>
        @endforeach
      </table></div></div>

@endsection
