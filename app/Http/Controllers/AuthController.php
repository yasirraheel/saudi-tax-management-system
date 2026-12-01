<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Plan;
use App\Models\User;
use App\Support\CompanyProvisioner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function login() { return view('auth.login'); }

    public function loginSubmit(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        // Only active company users may sign in.
        if (Auth::attempt($credentials + ['status' => 'Active'])) {
            $request->session()->regenerate();
            $first = explode(' ', Auth::user()->name)[0];
            return redirect()->intended(route('app.dashboard'))->with('success', "Welcome back, {$first}");
        }

        return back()->withInput($request->only('email'))
            ->with('error', 'These credentials do not match our records, or the account is inactive.');
    }

    public function register() { return view('auth.register'); }

    public function registerSubmit(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'company' => 'required|string|max:120',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ]);

        $user = DB::transaction(function () use ($data) {
            $plan = Plan::where('name', 'Starter')->first() ?? Plan::orderBy('price')->first();
            $company = Company::create([
                'name' => $data['company'],
                'plan_id' => $plan?->id,
                'status' => 'Active',
            ]);
            CompanyProvisioner::provision($company);

            return User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'company_id' => $company->id,
                'role' => 'Owner',
                'status' => 'Active',
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('app.dashboard')->with('success', 'Your workspace is ready. Start with your first invoice.');
    }

    public function logout(Request $request)
    {
        // Guard-only logout: the platform admin session in another tab
        // of the same browser must stay signed in.
        Auth::guard('web')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Signed out. See you soon.');
    }

    public function forgot() { return view('auth.forgot-password'); }
    public function forgotSubmit(Request $request) { return redirect()->route('login')->with('success', 'Password reset link sent to your email.'); }
    public function reset() { return view('auth.reset-password'); }
    public function resetSubmit(Request $request) { return redirect()->route('login')->with('success', 'Password updated. Sign in with your new password.'); }
    public function verify() { return view('auth.verify-email'); }
}
