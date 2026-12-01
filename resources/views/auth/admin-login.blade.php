@extends('layouts.auth')
@section('title', 'Admin sign in - Mizan')
@section('content')

    <h1>Platform admin</h1>
    <p class="auth-sub">Sign in to the Mizan platform console. This is separate from company accounts.</p>
    <form method="POST" action="{{ route('admin.login.submit') }}">
      @csrf
      <div class="field"><label>Email</label><input class="input" type="email" name="email" required placeholder="admin@mizan.sa"></div>
      <div class="field"><label>Password</label><input class="input" type="password" name="password" required placeholder="••••••••"></div>
      <button class="btn btn-o" type="submit" style="width:100%;justify-content:center">Sign in to admin</button>
    </form>
    @include('auth.partials.demo-login', ['demoAccounts' => [['admin@mizan.sa', 'Platform Admin']]])
    <p class="auth-alt">Company user? <a href="{{ route('login') }}">Sign in to your workspace</a></p>

@endsection
