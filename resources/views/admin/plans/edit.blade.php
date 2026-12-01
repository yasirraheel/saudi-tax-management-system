@extends('layouts.admin')
@section('title', 'Edit plan - Mizan Admin')
@section('content')

      <div class="page-head"><div><h2>Edit plan · Professional</h2><p>Changes apply to new subscriptions immediately.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('admin.plans.update', 'Professional') }}">
        @csrf
        @method('PUT')
        <div class="grid2">
          <div class="field"><label>Plan name</label><input class="input" type="text" name="name" value="Professional"></div>
          <div class="field"><label>Price (SAR / month)</label><input class="input" type="number" name="price" value="69" min="0"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Companies included</label><input class="input" type="number" name="companies" value="3" min="1"></div>
          <div class="field"><label>Users included</label><input class="input" type="number" name="users" value="5" min="1"></div>
        </div>
        <div class="field"><label>Invoice scans per month</label><input class="input" type="number" name="scans" value="100" min="0"></div>
        <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-o" type="submit">Save plan</button><a class="btn btn-line" href="{{ route('admin.plans.index') }}">Cancel</a></div>
      </form>
      </div>

@endsection
