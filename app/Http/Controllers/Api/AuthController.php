<?php

namespace App\Http\Controllers\Api;

use App\Models\Admin;
use App\Models\Company;
use App\Models\Plan;
use App\Models\User;
use App\Support\CompanyProvisioner;
use App\Support\EmailOtp;
use App\Support\Notifier;
use App\Support\SmtpMailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends ApiController
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'These credentials do not match our records.'], 422);
        }
        if (SmtpMailer::configured() && ! $user->email_verified_at) {
            Notifier::otp($user);
            return response()->json(['message' => 'Your email is not verified yet. We sent a verification code to your email.', 'verification_required' => true, 'email' => $user->email], 403);
        }
        $token = $user->createToken('mizan-android')->plainTextToken;
        return response()->json(['token' => $token, 'user' => $this->userArray($user)]);
    }

    public function register(Request $request)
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
            $company = Company::create(['name' => $data['company'], 'plan_id' => $plan?->id, 'status' => 'Active']);
            CompanyProvisioner::provision($company);
            return User::create([
                'name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'],
                'company_id' => $company->id, 'role' => 'Owner', 'status' => 'Active',
                'email_verified_at' => $mailLive ? null : now(),
            ]);
        });
        if ($mailLive) {
            Notifier::otp($user);
            return response()->json(['message' => 'Account created. Enter the 6-digit code we emailed you.', 'verification_required' => true, 'email' => $user->email], 201);
        }
        $token = $user->createToken('mizan-android')->plainTextToken;
        return response()->json(['token' => $token, 'user' => $this->userArray($user)], 201);
    }

    public function verifyOtp(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'code' => 'required|string|min:6|max:6']);
        if (! EmailOtp::verify($data['email'], $data['code'])) {
            return response()->json(['message' => 'That code is not correct, or it has expired.'], 422);
        }
        $user = User::where('email', $data['email'])->firstOrFail();
        $user->forceFill(['email_verified_at' => now()])->save();
        Notifier::welcome($user);
        $token = $user->createToken('mizan-android')->plainTextToken;
        return response()->json(['token' => $token, 'user' => $this->userArray($user)]);
    }

    public function resendOtp(Request $request)
    {
        $data = $request->validate(['email' => 'required|email']);
        $user = User::where('email', $data['email'])->first();
        if ($user) {
            Notifier::otp($user);
        }
        return response()->json(['message' => 'If that account exists, a new code is on its way.']);
    }

    public function forgotPassword(Request $request)
    {
        $data = $request->validate(['email' => 'required|email']);
        $user = User::where('email', $data['email'])->where('status', 'Active')->first();
        if ($user && SmtpMailer::configured()) {
            $token = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $user->email],
                ['token' => Hash::make($token), 'created_at' => now()]
            );
            Notifier::resetLink($user, url('/reset-password?token='.$token.'&email='.urlencode($user->email)));
        }
        return response()->json(['message' => 'If that email has an account, a password reset link is on its way.']);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'token' => 'required|string',
            'password' => 'required|string|min:8',
        ]);
        $row = DB::table('password_reset_tokens')->where('email', $data['email'])->first();
        $valid = $row && Hash::check($data['token'], $row->token)
            && now()->diffInMinutes(\Illuminate\Support\Carbon::parse($row->created_at)) < 60;
        if (! $valid) {
            return response()->json(['message' => 'This reset link is not valid anymore. Request a new one.'], 422);
        }
        $user = User::where('email', $data['email'])->firstOrFail();
        $user->forceFill(['password' => Hash::make($data['password'])])->save();
        DB::table('password_reset_tokens')->where('email', $data['email'])->delete();
        return response()->json(['message' => 'Password updated. Sign in with your new password.']);
    }

    public function adminLogin(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $admin = Admin::where('email', $data['email'])->first();
        if (! $admin || ! Hash::check($data['password'], $admin->password)) {
            return response()->json(['message' => 'These credentials do not match our records.'], 422);
        }
        $token = $admin->createToken('mizan-android-admin')->plainTextToken;
        return response()->json(['token' => $token, 'user' => ['id' => $admin->id, 'name' => $admin->name, 'email' => $admin->email, 'role' => 'Platform Admin']]);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        if ($user instanceof Admin) {
            return response()->json(['user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => 'Platform Admin']]);
        }
        return response()->json(['user' => $this->userArray($user)]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Signed out.']);
    }

    private function userArray(User $user): array
    {
        $company = $user->company;
        return [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role,
            'company' => $company ? [
                'id' => $company->id, 'name' => $company->name, 'vat_number' => $company->vat_number,
                'city' => $company->city, 'plan' => $company->plan->name ?? null,
            ] : null,
        ];
    }
}
