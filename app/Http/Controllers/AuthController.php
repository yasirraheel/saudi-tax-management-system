<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function login() { return view('auth.login'); }
    public function loginSubmit(Request $request) { return redirect()->route('app.dashboard')->with('success', 'Welcome back, Ahmed'); }
    public function register() { return view('auth.register'); }
    public function registerSubmit(Request $request) { return redirect()->route('app.dashboard')->with('success', 'Your workspace is ready. Start with your first invoice.'); }
    public function forgot() { return view('auth.forgot-password'); }
    public function forgotSubmit(Request $request) { return redirect()->route('login')->with('success', 'Password reset link sent to your email.'); }
    public function reset() { return view('auth.reset-password'); }
    public function resetSubmit(Request $request) { return redirect()->route('login')->with('success', 'Password updated. Sign in with your new password.'); }
    public function verify() { return view('auth.verify-email'); }
}
