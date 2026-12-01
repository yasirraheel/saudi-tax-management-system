<?php

namespace App\Http\Controllers\Api;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends ApiController
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'These credentials do not match our records.'], 422);
        }
        $token = $user->createToken('mizan-android')->plainTextToken;
        return response()->json(['token' => $token, 'user' => $this->userArray($user)]);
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
