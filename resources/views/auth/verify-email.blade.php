@extends('layouts.auth')
@section('title', 'Verify email - Mizan')
@section('content')

    <p class="auth-sub">Verify your email</p>
    <p style="color:var(--ink2);line-height:1.7;font-size:14px;text-align:center">We sent a verification link to your email address. Click it to activate your workspace. If it has not arrived in a few minutes, check spam or request a new link.</p>
    <a class="btn btn-o" href="{{ route('app.dashboard') }}" style="width:100%;justify-content:center;margin-top:16px">Continue to the app</a>
    <p class="auth-alt"><a href="{{ route('login') }}">Back to sign in</a></p>

@endsection
