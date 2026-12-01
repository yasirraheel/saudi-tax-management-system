@extends('layouts.admin')
@section('title', 'Email Server - Mizan Admin')
@section('content')

      <div class="page-head"><div><h2>Email server (SMTP)</h2><p>One SMTP server for the whole platform. Registration OTP codes, password resets, invoice emails and payment notifications all go through it. Emails are sent directly, no queue.</p></div></div>

      @if($configured)
      <div class="card" style="border-inline-start:4px solid var(--cyan)"><strong>Email is configured and enabled.</strong> <span style="color:var(--muted)">Sending from {{ $s['from_address'] }} via {{ $s['host'] }}:{{ $s['port'] }}.</span></div>
      @else
      <div class="card" style="border-inline-start:4px solid var(--orange)"><strong>Email is not active yet.</strong> <span style="color:var(--muted)">Until a server is saved and enabled, new registrations skip the OTP step and no notification emails go out.</span></div>
      @endif

      <div class="card form-card">
      <form method="POST" action="{{ route('admin.mail.update') }}">
        @csrf
        @method('PUT')
        <div class="field">
          <label><input type="checkbox" name="mail_enabled" value="1" {{ $s['enabled'] ? 'checked' : '' }}> Enable email sending</label>
        </div>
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
        <form method="POST" action="{{ route('admin.mail.test') }}">
          @csrf
          <div class="grid2">
            <div class="field"><label>Send test to</label><input class="input" type="email" name="test_email" required placeholder="you@example.com"></div>
            <div class="field"><label>&nbsp;</label><br><button class="btn btn-g" type="submit">Send test email</button></div>
          </div>
        </form>
      </div>

      <div class="page-head"><div><h2>Email templates</h2><p>Subject and text for every email the platform sends. Keep the placeholders, they are replaced automatically.</p></div></div>
      <div class="card form-card">
      <form method="POST" action="{{ route('admin.mail.templates') }}">
        @csrf
        @method('PUT')
        @foreach($templates as $key => $tpl)
        <div style="border-top:1px solid var(--line);padding-top:16px;margin-top:16px">
          <h3 style="margin:0 0 4px">{{ $tpl['label'] }}</h3>
          <p style="margin:0 0 10px;color:var(--muted);font-size:12.5px">Placeholders: {{ $tpl['placeholders'] }}</p>
          <div class="field"><label>Subject</label><input class="input" type="text" name="tpl_{{ $key }}_subject" value="{{ $tpl['subject'] }}"></div>
          <div class="field"><label>Body</label><textarea class="input" name="tpl_{{ $key }}_body" rows="6">{{ $tpl['body'] }}</textarea></div>
        </div>
        @endforeach
        <button class="btn btn-o" type="submit" style="margin-top:16px">Save templates</button>
      </form>
      </div>

@endsection
