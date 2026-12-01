@extends('layouts.app')
@section('title', 'Users - Mizan')
@section('content')

      <div class="page-head"><div><h2>Users</h2><p>Your team on this company. Your {{ $planName }} plan includes {{ $planLimit >= 999 ? 'unlimited' : $planLimit }} users.</p></div><a class="btn btn-green" href="{{ route('app.users.create') }}">+ Add user</a></div>
      <div class="card"><div class="tbl-wrap"><table class="data">
        <tr><th>User</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr>
        @foreach($users as $u)
        <tr><td><span class="avatar" style="display:inline-grid;vertical-align:middle;margin-right:8px">{{ $u['initials'] }}</span><b>{{ $u['name'] }}</b></td><td>{{ $u['email'] }}</td><td>{{ $u['role'] }}</td><td>@if($u['status'] === 'Active')<span class="chip cg">Active</span>@else<span class="chip cr">Inactive</span>@endif</td><td class="num" style="white-space:nowrap"><a href="{{ route('app.users.edit', $u['id']) }}">Edit</a> · <form method="POST" action="{{ route('app.users.destroy', $u['id']) }}" style="display:inline" onsubmit="return confirm('Delete this user? They will no longer be able to sign in.')">@csrf @method('DELETE')<button type="submit" style="background:none;border:0;padding:0;color:var(--cyan-d);cursor:pointer;font:inherit">Delete</button></form></td></tr>
        @endforeach
      </table></div></div>

@endsection
