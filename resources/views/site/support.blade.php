@extends('layouts.site')
@section('title', 'Support - Mizan')
@section('content')
<div class="wrap">

  <div class="sec" style="padding-bottom:34px"><span class="kick">Support</span><h2>How can we help?</h2><p class="sub">Most questions are answered in the guides below. Still stuck? <a href="{{ route('contact') }}">Contact us</a>.</p>
    <div class="feats">
      <div class="feat"><h3>Getting started</h3><p>Create your company, add your VAT number, and record your first invoice in under five minutes.</p></div>
      <div class="feat"><h3>VAT returns</h3><p>How output and input tax are tracked, how to review the return box by box, and how to submit it on the ZATCA portal.</p></div>
      <div class="feat"><h3>Bank imports</h3><p>Supported statement formats, how matching works, and what to do with lines that will not match.</p></div>
      <div class="feat"><h3>Billing and plans</h3><p>Changing plans, invoice scanning quotas, payment methods and cancellation.</p></div>
      <div class="feat"><h3>Team and roles</h3><p>Inviting your accountant, assigning companies, and what each role can see and do.</p></div>
      <div class="feat"><h3>Data and privacy</h3><p>Exports, backups, and how your company data is isolated from every other tenant.</p></div>
    </div>
  </div>
</div>
@endsection
