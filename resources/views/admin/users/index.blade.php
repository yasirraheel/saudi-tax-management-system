@extends('layouts.admin')
@section('title', 'Users - Mizan Admin')
@section('content')
@php($chip = ['Sent' => 'chip-n', 'Open' => 'chip-n', 'Partially Paid' => 'chip-o', 'Paid' => 'chip-c', 'Draft' => 'chip-o', 'Posted' => 'chip-n', 'VAT check' => 'chip-o', 'Active' => 'chip-n', 'Trial' => 'chip-c', 'Suspended' => 'chip-o', 'Invited' => 'chip-c', 'Closed' => 'chip-c'])
      <div class="page-head"><div><h2>Users</h2><p>Every user across every tenant.</p></div></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>Name</th><th>Email</th><th>Company</th><th>Role</th><th>Status</th><th style="text-align:right">Actions</th></tr>
        @foreach($users as $u)
        <tr><td><b>{{ $u['name'] }}</b></td><td>{{ $u['email'] }}</td><td>{{ $u['company'] }}</td><td>{{ $u['role'] }}</td><td><span class="chip {{ $chip[$u['status']] ?? 'chip-c' }}">{{ $u['status'] }}</span></td><td class="num"><a class="act-btn" href="{{ route('admin.users.edit', $u['id']) }}">Edit</a></td></tr>
        @endforeach
      </table></div></div>

@endsection
