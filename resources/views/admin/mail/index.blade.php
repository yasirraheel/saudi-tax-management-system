@extends('layouts.admin')
@section('title', 'Email Server - Mizan Admin')
@section('content')

      <div class="page-head"><div><h2>Email server (SMTP)</h2><p>One SMTP server for the whole platform. Registration OTP codes, password resets, invoice emails and payment notifications all go through it. Emails are sent directly, no queue. The email designs live under <a href="{{ route('admin.mail.templates') }}">Email Templates</a>.</p></div></div>

      <div class="stack-cards">
      @if($configured)
      <div class="card" style="border-inline-start:4px solid var(--cyan)"><strong>Email is configured and enabled.</strong> <span style="color:var(--muted)">Sending from {{ $s['from_address'] }} via {{ $s['host'] }}:{{ $s['port'] }}.</span></div>
      @else
      <div class="card" style="border-inline-start:4px solid var(--orange)"><strong>Email is not active yet.</strong> <span style="color:var(--muted)">Until a server is saved and enabled, new registrations skip the OTP step and no notification emails go out.</span></div>
      @endif

      <div class="card form-card">
      <form method="POST" action="{{ route('admin.mail.update') }}">
        @csrf
        @method('PUT')
        <div class="field"><label class="switch-row"><input type="checkbox" class="switch" name="mail_enabled" value="1" {{ $s['enabled'] ? 'checked' : '' }}><span class="switch-txt">Enable email sending</span><span class="switch-state" data-on="ON" data-off="OFF"></span></label></div>
        <div class="grid2">
          <div class="field"><label>SMTP host</label><input class="input" type="text" name="mail_host" value="{{ $s['host'] }}" placeholder="mail.yourdomain.com"></div>
          <div class="field"><label>SMTP port</label><input class="input" type="number" name="mail_port" value="{{ $s['port'] }}" min="1" max="65535"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Username</label><input class="input" type="text" name="mail_username" value="{{ $s['username'] }}" placeholder="noreply@yourdomain.com"></div>
          <div class="field"><label>Password</label><input class="input" type="password" name="mail_password" value="" placeholder="{{ $s['password_set'] ? 'Saved. Leave blank to keep it.' : 'Mailbox password' }}"></div>
        </div>
        <div class="grid2">
          <div class="field"><label>Encryption</label>
            <select class="input" name="mail_encryption">
              <option value="tls" {{ $s['encryption'] === 'tls' ? 'selected' : '' }}>TLS (STARTTLS, usually port 587)</option>
              <option value="ssl" {{ $s['encryption'] === 'ssl' ? 'selected' : '' }}>SSL (usually port 465)</option>
              <option value="none" {{ $s['encryption'] === 'none' ? 'selected' : '' }}>None (not recommended)</option>
            </select>
          </div>
          <div class="field"><label>From name</label><input class="input" type="text" name="mail_from_name" value="{{ $s['from_name'] }}" placeholder="Mizan"></div>
        </div>
        <div class="field"><label>From email address</label><input class="input" type="email" name="mail_from_address" value="{{ $s['from_address'] }}" placeholder="noreply@yourdomain.com"></div>
        <button class="btn btn-o" type="submit">Save email settings</button>
      </form>
      </div>

      <div class="card form-card">
        <h3 style="margin-top:0">Send a test email</h3>
        <p style="color:var(--muted);margin:0 0 14px;font-size:13px">Send a test to any address to confirm the SMTP server saved above is working.</p>
        <form method="POST" action="{{ route('admin.mail.test') }}">
          @csrf
          <div class="field" style="margin-bottom:0"><label>Send test to</label>
            <div class="test-row">
              <input class="input" type="email" name="test_email" required placeholder="you@example.com">
              <button class="btn btn-o" type="submit">Send test email</button>
            </div>
          </div>
        </form>
      </div>
      </div>

@endsection
