@extends('layouts.auth')
@section('title', 'Reset password - Mizan')
@section('content')

    <h1>Set a new password</h1>
    <p class="auth-sub">Choose a strong password you do not use anywhere else.</p>
    <form method="POST" action="{{ route('reset.submit') }}">
      @csrf
      <div class="field"><label>New password</label><input class="input" type="password" name="password" required></div>
      <div class="field"><label>Confirm new password</label><input class="input" type="password" name="password_confirmation" required></div>
      <button class="btn btn-o" type="submit" style="width:100%;justify-content:center">Update password</button>
    </form>
    <p class="auth-alt"><a href="{{ route('login') }}">Back to sign in</a></p>

@endsection
