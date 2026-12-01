@extends('layouts.admin')
@section('title', 'New plan - Mizan Admin')
@section('content')

      <div class="page-head"><div><h2>New plan</h2><p>It goes live on the pricing page and in the app subscription screen as soon as you save.</p></div></div>
      <div class="card form-card"><form method="POST" action="{{ route('admin.plans.store') }}">@csrf
        <div class="grid2">
          <div class="field"><label>Plan name</label><input name="name" required placeholder="e.g. Growth"></div>
          <div class="field"><label>Price (SAR / month)</label><input name="price" type="number" min="0" required placeholder="99"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Companies limit (999 = unlimited)</label><input name="companies" type="number" min="0" required value="1"></div>
          <div class="field"><label>Users limit (999 = unlimited)</label><input name="users" type="number" min="0" required value="3"></div>
        </div>
        <div class="field"><label>Scans quota per month</label><input name="scans" type="number" min="0" required value="100"></div>
        <div class="field"><label>Features, one per line</label><textarea name="features" rows="5" placeholder="1 company, 3 users&#10;100 scans a month&#10;VAT return preparation"></textarea></div>
        <div style="display:flex;gap:10px"><button class="btn btn-green" type="submit">Create plan</button><a class="btn btn-line" href="{{ route('admin.plans.index') }}">Cancel</a></div>
      </form></div>

@endsection
