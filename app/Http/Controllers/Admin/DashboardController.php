<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $tenants = Company::with(['plan', 'users'])->latest('id')->take(6)->get()->map(fn ($c) => [
            'company' => $c->name,
            'owner' => optional($c->users->firstWhere('role', 'Owner'))->name ?? '',
            'plan' => $c->plan->name ?? '', 'users' => $c->users->count(),
            'status' => $c->status, 'joined' => $c->created_at?->toDateString() ?? '',
        ]);
        $mrr = Company::with('plan')->get()->sum(fn ($c) => $c->plan->price ?? 0);
        return view('admin.dashboard', [
            'tenants' => $tenants,
            'tenantCount' => Company::count(),
            'userCount' => User::count(),
            'mrr' => $mrr,
            'trials' => Company::where('status', 'Trial')->count(),
        ]);
    }
}
