@extends('layouts.auth')
@section('title', 'Verify email - Mizan')
@section('content')

    <h1>Check your email</h1>
    <p class="auth-sub">We sent a 6-digit verification code to <strong>{{ $email }}</strong>. Enter it below to activate your workspace. The code expires in 10 minutes.</p>
    <form method="POST" action="{{ route('verify.submit') }}">
      @csrf
      <div class="field"><label>Verification code</label><input class="input" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required style="letter-spacing:6px;font-size:19px;text-align:center"></div>
      <button class="btn btn-o" type="submit" style="width:100%;justify-content:center">Verify and continue</button>
    </form>
    <form method="POST" action="{{ route('verify.resend') }}" style="margin-top:12px">
      @csrf
      <button class="btn btn-g" type="submit" style="width:100%;justify-content:center">Send a new code</button>
    </form>
    <p class="auth-alt"><a href="{{ route('login') }}">Back to sign in</a></p>

@endsection
