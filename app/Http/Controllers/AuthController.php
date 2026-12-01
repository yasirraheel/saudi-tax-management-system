<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Plan;
use App\Models\User;
use App\Support\CompanyProvisioner;
use App\Support\EmailOtp;
use App\Support\Notifier;
use App\Support\SmtpMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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
            $user = Auth::user();
            // With email live, an account that never finished its OTP step
            // has to finish it before it can use the app.
            if (SmtpMailer::configured() && ! $user->email_verified_at) {
                Auth::guard('web')->logout();
                Notifier::otp($user);
                $request->session()->put('verify_email', $user->email);
                return redirect()->route('verify')->with('error', 'Your email is not verified yet. We sent you a new verification code.');
            }
            $request->session()->regenerate();
            $first = explode(' ', $user->name)[0];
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

        $mailLive = SmtpMailer::configured();

        $user = DB::transaction(function () use ($data, $mailLive) {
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
                // Without a mail server there is nothing to verify with,
                // so the account starts verified and the OTP step is skipped.
                'email_verified_at' => $mailLive ? null : now(),
            ]);
        });

        if ($mailLive) {
            Notifier::otp($user);
            $request->session()->put('verify_email', $user->email);
            return redirect()->route('verify')->with('success', 'Account created. We sent a 6-digit verification code to your email.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('app.dashboard')->with('success', 'Your workspace is ready. Start with your first invoice.');
    }

    public function verify(Request $request)
    {
        $email = $request->session()->get('verify_email');
        if (! $email) {
            return redirect()->route('login');
        }
        return view('auth.verify-email', ['email' => $email]);
    }

    public function verifySubmit(Request $request)
    {
        $request->validate(['code' => 'required|string|min:6|max:6']);
        $email = $request->session()->get('verify_email');
        if (! $email) {
            return redirect()->route('login');
        }
        if (! EmailOtp::verify($email, $request->input('code'))) {
            return back()->with('error', 'That code is not correct, or it has expired. Check the code and try again, or ask for a new one.');
        }
        $user = User::where('email', $email)->firstOrFail();
        $user->forceFill(['email_verified_at' => now()])->save();
        $request->session()->forget('verify_email');
        Notifier::welcome($user);
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('app.dashboard')->with('success', 'Email verified. Your workspace is ready.');
    }

    public function verifyResend(Request $request)
    {
        $email = $request->session()->get('verify_email');
        if (! $email) {
            return redirect()->route('login');
        }
        $user = User::where('email', $email)->first();
        if ($user) {
            Notifier::otp($user);
        }
        return back()->with('success', 'A new verification code was sent to your email.');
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

    public function forgotSubmit(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $user = User::where('email', $request->input('email'))->where('status', 'Active')->first();
        // The answer is the same whether the account exists or not.
        if ($user && SmtpMailer::configured()) {
            $token = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($token), 'created_at' => now()]
            );
            Notifier::resetLink($user, route('reset', ['token' => $token, 'email' => $user->email]));
        }
        return redirect()->route('login')->with('success', 'If that email has an account, a password reset link is on its way.');
    }

    public function reset(Request $request)
    {
        return view('auth.reset-password', [
            'token' => (string) $request->query('token', ''),
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetSubmit(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'token' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $row = DB::table('password_reset_tokens')->where('email', $data['email'])->first();
        $valid = $row && Hash::check($data['token'], $row->token)
            && now()->diffInMinutes(\Illuminate\Support\Carbon::parse($row->created_at)) < 60;
        if (! $valid) {
            return back()->with('error', 'This reset link is not valid anymore. Request a new one from the forgot password page.');
        }
        $user = User::where('email', $data['email'])->firstOrFail();
        $user->forceFill(['password' => Hash::make($data['password'])])->save();
        DB::table('password_reset_tokens')->where('email', $data['email'])->delete();
        return redirect()->route('login')->with('success', 'Password updated. Sign in with your new password.');
    }
}
