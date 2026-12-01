@extends('layouts.auth')
@section('title', 'Forgot password - Mizan')
@section('content')

    <h1>Forgot your password?</h1>
    <p class="auth-sub">Enter your account email and we will send you a secure reset link.</p>
    <form method="POST" action="{{ route('forgot.submit') }}">
      @csrf
      <div class="field"><label>Email</label><input class="input" type="email" name="email" required></div>
      <button class="btn btn-o" type="submit" style="width:100%;justify-content:center">Send reset link</button>
    </form>
    <p class="auth-alt"><a href="{{ route('login') }}">Back to sign in</a></p>

@endsection
