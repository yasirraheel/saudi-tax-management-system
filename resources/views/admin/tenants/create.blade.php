@extends('layouts.admin')
@section('title', 'New tenant - Mizan Admin')
@section('content')

      <div class="page-head"><div><h2>New tenant</h2><p>Creates the company workspace and invites the owner.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('admin.tenants.store') }}">
        @csrf
        <div class="field"><label>Company name</label><input class="input" type="text" name="company" required></div>
        <div class="grid2">
          <div class="field"><label>Owner name</label><input class="input" type="text" name="owner" required></div>
          <div class="field"><label>Owner email</label><input class="input" type="email" name="email" required></div>
        </div>
        <div class="field"><label>Plan</label><select name="plan">@foreach($plans as $p)<option>{{ $p['name'] }}</option>@endforeach</select></div>
        <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-o" type="submit">Create tenant</button><a class="btn btn-line" href="{{ route('admin.tenants.index') }}">Cancel</a></div>
      </form>
      </div>

@endsection
