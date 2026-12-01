@extends('layouts.app')
@section('title', 'Edit user - Mizan')
@section('content')

      <div class="page-head"><div><h2>Edit user</h2><p>Role and access for {{ $user->name }}.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.users.update', $user->id) }}">@csrf @method('PUT')
        <div class="grid2">
          <div class="field"><label>Full name</label><input name="name" required value="{{ $user->name }}"></div>
          <div class="field"><label>Email</label><input name="email" type="email" required value="{{ $user->email }}"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Role</label><select name="role">@foreach(['Owner','Admin','Accountant','Viewer'] as $r)<option {{ $user->role === $r ? 'selected' : '' }}>{{ $r }}</option>@endforeach</select></div>
          <div class="field"><label>Status</label><select name="status"><option {{ $user->status === 'Active' ? 'selected' : '' }}>Active</option><option {{ $user->status === 'Inactive' ? 'selected' : '' }}>Inactive</option></select></div>
        </div>
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Save changes</button><a class="btn btn-line" href="{{ route('app.users.index') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'users'])
@endsection
