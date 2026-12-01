@extends('layouts.app')
@section('title', 'Add user - Mizan')
@section('content')

      <div class="page-head"><div><h2>Add user</h2><p>They sign in with the temporary password <b>password</b> and change it after the first sign in.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('app.users.store') }}">@csrf
        <div class="grid2">
          <div class="field"><label>Full name</label><input name="name" required placeholder="e.g. Omar Farouk"></div>
          <div class="field"><label>Email</label><input name="email" type="email" required placeholder="name@company.sa"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Role</label><select name="role"><option>Admin</option><option>Accountant</option><option>Viewer</option><option>Owner</option></select></div>
          <div class="field"><label>Status</label><select name="status"><option>Active</option><option>Inactive</option></select></div>
        </div>
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Add user</button><a class="btn btn-line" href="{{ route('app.users.index') }}">Cancel</a></div>
      </form></div>


      @include('app.partials.module-guide', ['guide' => 'users'])
@endsection
