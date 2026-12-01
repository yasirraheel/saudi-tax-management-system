@extends('layouts.auth')
@section('title', 'Verify email - Mizan')
@section('content')

    <h1>Verify your email</h1>
    <p class="auth-sub">We sent a verification link to your email address. Click it to activate your workspace. If it has not arrived in a few minutes, check spam or request a new link.</p>
    <a class="btn btn-o" href="{{ route('app.dashboard') }}" style="width:100%;justify-content:center">Continue to the app</a>
    <p class="auth-alt"><a href="{{ route('login') }}">Back to sign in</a></p>

@endsection
