@extends('layouts.app')
@section('title', 'Plan - Mizan')
@section('content')

      <div class="page-head"><div><h2>Plan and billing</h2><p>{{ $company->name }} is on the {{ $plan->name }} plan. Switch any time, the change applies right away.</p></div></div>
      <div class="kpis">
        <div class="kpi"><div class="lbl">Current plan</div><div class="val">{{ $plan->name }}</div><div class="sub">SAR {{ number_format($plan->price) }} / month</div></div>
        <div class="kpi"><div class="lbl">Team users</div><div class="val num">{{ $usersCount }} of {{ $plan->users_limit >= 999 ? 'Unlimited' : $plan->users_limit }}</div><div class="sub">People on this company</div></div>
        <div class="kpi"><div class="lbl">Document scans</div><div class="val num">{{ $scans }} of {{ $plan->scans_quota }}</div><div class="sub">Used this month</div></div>
        <div class="kpi"><div class="lbl">Companies</div><div class="val num">1 of {{ $plan->companies_limit >= 999 ? 'Unlimited' : $plan->companies_limit }}</div><div class="sub">On this account</div></div>
      </div>
      <div class="prices" style="margin-top:20px">
        @foreach($plans as $p)
        <div class="price{{ $loop->index === 1 ? ' pop' : '' }}">
          <h3>{{ $p['name'] }}</h3>
          <div class="amt num">SAR {{ number_format($p['price']) }}<small> / month</small></div>
          <ul>@foreach($p['features'] as $f)<li>{{ $f }}</li>@endforeach</ul>
          @if($p['current'])
          <span class="btn btn-green" style="pointer-events:none">Current plan</span>
          @else
          <form method="POST" action="{{ route('app.subscription.update') }}">@csrf @method('PUT')<input type="hidden" name="plan_id" value="{{ $p['id'] }}"><button class="btn {{ $p['price'] > $plan->price ? 'btn-blue' : 'btn-line' }}" type="submit">{{ $p['price'] > $plan->price ? 'Upgrade to '.$p['name'] : 'Switch to '.$p['name'] }}</button></form>
          @endif
        </div>
        @endforeach
      </div>


      @include('app.partials.module-guide', ['guide' => 'subscription'])
@endsection
