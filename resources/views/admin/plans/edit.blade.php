@extends('layouts.admin')
@section('title', 'Edit plan - Mizan Admin')
@section('content')
      <div class="page-head"><div><h2>Edit plan · {{ $plan->name }}</h2><p>Changes apply to new subscriptions immediately.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('admin.plans.update', $plan->name) }}">
        @csrf
        @method('PUT')
        <div class="grid2">
          <div class="field"><label>Plan name</label><input class="input" type="text" name="name" value="{{ $plan->name }}"></div>
          <div class="field"><label>Price (SAR / month)</label><input class="input" type="number" name="price" value="{{ $plan->price }}" min="0"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Companies included</label><input class="input" type="number" name="companies" value="{{ $plan->companies_limit }}" min="1"></div>
          <div class="field"><label>Users included</label><input class="input" type="number" name="users" value="{{ $plan->users_limit }}" min="1"></div>
        </div>
        <div class="field"><label>Invoice scans per month</label><input class="input" type="number" name="scans" value="{{ $plan->scans_quota }}" min="0"></div>
        <div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn btn-o" type="submit">Save plan</button><a class="btn btn-line" href="{{ route('admin.plans.index') }}">Cancel</a></div>
      </form>
      </div>
@endsection
