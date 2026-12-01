@extends('layouts.site')
@section('title', 'Contact - Mizan')
@section('content')

    <section class="page-hero"><div class="wrap">
      <h2>Talk to us</h2>
      <p>Questions about VAT, pricing or moving your books over? Send a message and a person, not a bot, will reply.</p>
    </div></section>
    <section><div class="wrap">
      <div class="contact-grid">
        <div class="cinfo">
          <h3>Talk to a person</h3>
          <p class="cinfo-sub">Real answers from the team in Riyadh, not a ticket black hole.</p>
          <div class="crow"><span>Support email</span><b>support@mizan.sa</b></div>
          <div class="crow"><span>Sales email</span><b>sales@mizan.sa</b></div>
          <div class="crow"><span>Phone and WhatsApp</span><b>+966 11 000 0000</b></div>
          <div class="crow"><span>Working hours</span><b>Sunday to Thursday, 9 am to 6 pm AST</b></div>
          <div class="crow"><span>Office</span><b>King Fahd Road, Riyadh, Saudi Arabia</b></div>
          <div class="cnote">Average first reply: within one working day. VAT deadline week, we answer support messages the same day.</div>
        </div>
        <div class="card form-card">
          <h3 style="margin-bottom:14px">Send us a message</h3>
          <form method="POST" action="{{ route('contact.store') }}">@csrf
            <div class="grid2">
              <div class="field"><label>Your name</label><input name="name" required placeholder="Full name"></div>
              <div class="field"><label>Email</label><input name="email" type="email" required placeholder="you@company.sa"></div>
            </div>
            <div class="field"><label>Subject</label><input name="subject" placeholder="What is this about?"></div>
            <div class="field"><label>Message</label><textarea name="message" rows="6" required placeholder="Tell us what you need help with"></textarea></div>
            <button class="btn btn-green" type="submit">Send message</button>
          </form>
        </div>
      </div>
    </div></section>

@endsection
