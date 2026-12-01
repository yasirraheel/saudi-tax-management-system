<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;

class PlansController extends Controller
{
    public function index()
    {
        $plans = Plan::orderBy('price')->get()->map(fn ($p) => [
            'name' => $p->name, 'price' => $p->price,
            'companies' => $p->companies_limit >= 999 ? 'Unlimited client companies' : $p->companies_limit.' companies, '.$p->users_limit.' users',
        ]);
        return view('admin.plans.index', ['plans' => $plans]);
    }

    public function edit(string $name)
    {
        return view('admin.plans.edit', ['plan' => Plan::where('name', $name)->firstOrFail()]);
    }

    public function update(Request $request, string $name)
    {
        $plan = Plan::where('name', $name)->firstOrFail();
        $plan->update([
            'name' => $request->input('name'), 'price' => (int) $request->input('price'),
            'companies_limit' => (int) $request->input('companies'), 'users_limit' => (int) $request->input('users'),
            'scans_quota' => (int) $request->input('scans'),
        ]);
        return redirect()->route('admin.plans.index')->with('success', 'Plan updated successfully.');
    }
}
