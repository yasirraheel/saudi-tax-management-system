@extends('layouts.auth')
@section('title', 'Start free trial - Mizan')
@section('content')

    <p class="auth-sub" data-i18n="trial">Start free trial</p>
    <form method="POST" action="{{ route('register.submit') }}">
      @csrf
      <div class="field"><label>Full name</label><input class="input" type="text" name="name" required></div>
      <div class="field"><label>Company name</label><input class="input" type="text" name="company" required></div>
      <div class="field"><label>Email</label><input class="input" type="email" name="email" required></div>
      <div class="field"><label>Password</label><input class="input" type="password" name="password" required></div>
      <button class="btn btn-o" type="submit" style="width:100%;justify-content:center">Create my workspace</button>
    </form>
    <p class="auth-alt">14 day free trial. No card required.</p>
    <p class="auth-alt">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>

@endsection
