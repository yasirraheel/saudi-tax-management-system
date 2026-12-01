@extends('layouts.admin')
@section('title', 'Tenants - Mizan Admin')
@section('content')
@php($chip = ['Sent' => 'chip-n', 'Open' => 'chip-n', 'Partially Paid' => 'chip-o', 'Paid' => 'chip-c', 'Draft' => 'chip-o', 'Posted' => 'chip-n', 'VAT check' => 'chip-o', 'Active' => 'chip-n', 'Trial' => 'chip-c', 'Suspended' => 'chip-o', 'Invited' => 'chip-c', 'Closed' => 'chip-c'])
      <div class="page-head"><div><h2>Tenants</h2><p>Every company workspace on the platform.</p></div><div class="sp"></div><a class="btn btn-o btn-sm" href="{{ route('admin.tenants.create') }}">+ New tenant</a></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Company</th><th>Owner</th><th>Plan</th><th>Users</th><th>Status</th><th>Joined</th></tr>
        @foreach($tenants as $t)
        <tr><td><b>{{ $t['company'] }}</b></td><td>{{ $t['owner'] }}</td><td>{{ $t['plan'] }}</td><td class="num">{{ $t['users'] }}</td><td><span class="chip {{ $chip[$t['status']] ?? 'chip-c' }}">{{ $t['status'] }}</span></td><td>{{ $t['joined'] }}</td></tr>
        @endforeach
      </table></div></div>

@endsection
