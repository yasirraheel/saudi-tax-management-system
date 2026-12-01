@extends('layouts.site')
@section('title', 'Pricing - Mizan')
@section('content')
<div class="wrap">

  <div class="sec" style="padding-bottom:30px"><span class="kick" data-i18n="pr_kick">Pricing</span><h2 data-i18n="pr_h2">Clear pricing in Saudi Riyal.</h2><p class="sub">Every plan starts with a 14 day free trial. No card required, cancel anytime.</p>

    <div class="prices">
      <div class="price"><h3 data-i18n="pl1">Starter</h3><div class="amt num">SAR 39<small> / month</small></div><ul><li data-i18n="p1a">1 company, 2 users</li><li data-i18n="p1b">Invoices, bills, expenses</li><li data-i18n="p1c">VAT return preparation</li><li data-i18n="p1d">Core reports</li></ul><a class="btn btn-line" href="{{ route('register') }}" data-i18n="btn_trial">Start trial</a></div>
      <div class="price pop"><h3 data-i18n="pl2">Professional</h3><div class="amt num">SAR 69<small> / month</small></div><ul><li data-i18n="p2a">3 companies, 5 users</li><li data-i18n="p2b">Everything in Starter</li><li data-i18n="p2c">Bank reconciliation</li><li data-i18n="p2d">CSV import, recurring entries</li><li data-i18n="p2e">Invoice scanning quota</li></ul><a class="btn btn-o" href="{{ route('register') }}" data-i18n="btn_trial">Start trial</a></div>
      <div class="price"><h3 data-i18n="pl3">Accountant</h3><div class="amt num">SAR 149<small> / month</small></div><ul><li data-i18n="p3a">Unlimited client companies</li><li data-i18n="p3b">Everything in Professional</li><li data-i18n="p3c">Client review queues</li><li data-i18n="p3d">Team roles, audit trail</li></ul><a class="btn btn-line" href="{{ route('contact') }}" data-i18n="btn_talk">Talk to us</a></div>
    </div>
  </div>
</div>
@endsection
