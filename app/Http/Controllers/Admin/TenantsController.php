<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class TenantsController extends Controller
{
    public function index()
    {
        $tenants = Company::with(['plan', 'users'])->orderBy('name')->get()->map(fn ($c) => [
            'company' => $c->name,
            'owner' => optional($c->users->firstWhere('role', 'Owner'))->name ?? '',
            'plan' => $c->plan->name ?? '', 'users' => $c->users->count(),
            'status' => $c->status, 'joined' => $c->created_at?->toDateString() ?? '',
        ]);
        return view('admin.tenants.index', ['tenants' => $tenants]);
    }

    public function create()
    {
        return view('admin.tenants.create', ['plans' => Plan::orderBy('price')->get()]);
    }

    public function store(Request $request)
    {
        $plan = Plan::where('name', $request->input('plan'))->first();
        $company = Company::create([
            'name' => $request->input('company'), 'plan_id' => $plan?->id, 'status' => 'Trial',
        ]);
        User::create([
            'name' => $request->input('owner'), 'email' => $request->input('email'),
            'password' => Hash::make('password'), 'company_id' => $company->id, 'role' => 'Owner',
        ]);
        return redirect()->route('admin.tenants.index')->with('success', 'Tenant created successfully. Owner invite recorded.');
    }
}
