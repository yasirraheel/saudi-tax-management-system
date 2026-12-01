<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login() { return view('auth.admin-login'); }

    public function loginSubmit(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::guard('admin')->attempt($credentials)) {
            $request->session()->regenerate();
            $first = explode(' ', Auth::guard('admin')->user()->name)[0];
            return redirect()->intended(route('admin.dashboard'))->with('success', "Welcome back, {$first}");
        }

        return back()->withInput($request->only('email'))
            ->with('error', 'These credentials do not match our admin records.');
    }

    public function logout(Request $request)
    {
        // Guard-only logout: a company user session in another tab
        // of the same browser must stay signed in.
        Auth::guard('admin')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Signed out of the admin console.');
    }
}
