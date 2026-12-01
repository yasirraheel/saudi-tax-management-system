<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UsersController extends Controller
{
    public function index()
    {
        $cid = CurrentCompany::id();
        $users = User::where('company_id', $cid)->orderBy('name')->get()->map(fn ($u) => [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role ?? 'User',
            'status' => $u->status ?? 'Active', 'initials' => collect(explode(' ', $u->name))->map(fn ($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode(''),
        ]);
        $company = CurrentCompany::get();
        return view('app.users.index', ['users' => $users, 'planLimit' => $company->plan->users_limit ?? 0, 'planName' => $company->plan->name ?? '']);
    }

    public function create() { return view('app.users.create'); }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80', 'email' => 'required|email|unique:users,email',
            'role' => 'required|in:Owner,Admin,Accountant,Viewer',
        ]);
        User::create($data + [
            'company_id' => CurrentCompany::id(), 'password' => Hash::make('password'),
            'status' => $request->input('status', 'Active'),
        ]);
        return redirect()->route('app.users.index')->with('success', "User {$data['name']} added with the temporary password 'password'. Ask them to change it after signing in.");
    }

    public function edit(int $id)
    {
        return view('app.users.edit', ['user' => User::where('company_id', CurrentCompany::id())->findOrFail($id)]);
    }

    public function update(Request $request, int $id)
    {
        $user = User::where('company_id', CurrentCompany::id())->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:80', 'email' => 'required|email|unique:users,email,'.$id,
            'role' => 'required|in:Owner,Admin,Accountant,Viewer', 'status' => 'required|in:Active,Inactive',
        ]);
        $user->update($data);
        return redirect()->route('app.users.index')->with('success', 'User updated successfully.');
    }

    public function destroy(int $id)
    {
        if ((int) auth('web')->id() === $id) {
            return redirect()->route('app.users.index')->with('error', 'You cannot delete your own account.');
        }
        $user = User::where('company_id', CurrentCompany::id())->findOrFail($id);
        $user->delete();
        return redirect()->route('app.users.index')->with('success', 'User deleted.');
    }
}
