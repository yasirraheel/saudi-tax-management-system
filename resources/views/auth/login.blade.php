@extends('layouts.auth')
@section('title', 'Sign in - Mizan')
@section('content')

    <h1 data-i18n="signin">Sign in</h1>
    <p class="auth-sub">Welcome back. Sign in to your company workspace.</p>
    <form method="POST" action="{{ route('login.submit') }}">
      @csrf
      <div class="field"><label>Email</label><input class="input" type="email" name="email" required placeholder="you@company.sa"></div>
      <div class="field"><label>Password</label><input class="input" type="password" name="password" required placeholder="••••••••"></div>
      <button class="btn btn-o" type="submit" style="width:100%;justify-content:center">Sign in</button>
    </form>
    <p class="auth-alt"><a href="{{ route('forgot') }}">Forgot your password?</a></p>
    <p class="auth-alt">New to Mizan? <a href="{{ route('register') }}">Start a free trial</a></p>

@endsection
