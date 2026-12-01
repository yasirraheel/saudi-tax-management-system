<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;

class UsersController extends Controller
{
    public function index()
    {
        $users = User::with('company')->orderBy('name')->get()->map(fn ($u) => [
            'name' => $u->name, 'email' => $u->email, 'company' => $u->company->name ?? 'Platform',
            'role' => $u->role ?? 'User', 'status' => 'Active',
        ]);
        return view('admin.users.index', ['users' => $users]);
    }
}
