@extends('layouts.site')
@section('title', 'Pricing - Mizan')
@section('content')
<div class="wrap">
  <div class="sec" style="padding-bottom:30px"><span class="kick" data-i18n="pr_kick">Pricing</span><h2 data-i18n="pr_h2">Clear pricing in Saudi Riyal.</h2><p class="sub">Every plan starts with a 14 day free trial. No card required, cancel anytime.</p>
    <div class="prices">
      @foreach($plans as $i => $plan)
      <div class="price {{ $i === 1 ? 'pop' : '' }}"><h3>{{ $plan->name }}</h3><div class="amt num">SAR {{ $plan->price }}<small> / month</small></div><ul><li>{{ $plan->companies_limit >= 999 ? 'Unlimited companies' : $plan->companies_limit.($plan->companies_limit == 1 ? ' company' : ' companies').', '.$plan->users_limit.' users' }}</li>@foreach(json_decode($plan->features ?? '[]') as $f)<li>{{ $f }}</li>@endforeach</ul>@if(auth()->check())<a class="btn {{ $i === 1 ? 'btn-o' : 'btn-line' }}" href="{{ route('app.dashboard') }}" data-i18n="go_dash">Go to dashboard</a>@else<a class="btn {{ $i === 1 ? 'btn-o' : 'btn-line' }}" href="{{ route('register') }}" data-i18n="btn_trial">Start trial</a>@endif</div>
      @endforeach
    </div>
  </div>
</div>
@endsection
