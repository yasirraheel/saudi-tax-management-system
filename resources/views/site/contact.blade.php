@extends('layouts.site')
@section('title', 'Contact - Mizan')
@section('content')
<div class="wrap">

  <div class="sec" style="padding-bottom:34px"><span class="kick">Company</span><h2>Contact us</h2><p class="sub">Questions about plans, VAT or your account. We reply within one working day.</p>
    <div class="card form-card">
      <form method="POST" action="{{ route('contact.store') }}">
        @csrf
        <div class="field"><label>Your name</label><input class="input" type="text" name="name" required></div>
        <div class="field"><label>Email</label><input class="input" type="email" name="email" required></div>
        <div class="field"><label>Subject</label><select name="subject"><option>Sales question</option><option>VAT help</option><option>Account support</option><option>Partnership</option></select></div>
        <div class="field"><label>Message</label><textarea class="input" name="message" rows="5" required></textarea></div>
        <button class="btn btn-o" type="submit">Send message</button>
      </form>
    </div>
  </div>
</div>
@endsection
