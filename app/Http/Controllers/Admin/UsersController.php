<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;

class UsersController extends Controller
{
    public function index()
    {
        $users = User::with('company')->orderBy('name')->get()->map(fn ($u) => [
            'name' => $u->name, 'email' => $u->email, 'company' => $u->company->name ?? 'No company',
            'id' => $u->id, 'role' => $u->role ?? 'User', 'status' => $u->status ?? 'Active',
        ]);
        return view('admin.users.index', ['users' => $users]);
    }

    public function edit(int $id)
    {
        return view('admin.users.edit', ['user' => User::findOrFail($id), 'companies' => Company::orderBy('name')->get()]);
    }

    public function update(Request $request, int $id)
    {
        $user = User::findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:80', 'email' => 'required|email|unique:users,email,'.$id,
            'role' => 'required|in:Owner,Admin,Accountant,Viewer', 'status' => 'required|in:Active,Inactive',
            'company_id' => 'nullable|exists:companies,id',
        ]);
        $user->update($data);
        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }
}
