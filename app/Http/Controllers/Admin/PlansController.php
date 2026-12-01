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

    public function create() { return view('admin.plans.create'); }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:40|unique:plans,name', 'price' => 'required|integer|min:0',
            'companies' => 'required|integer|min:0', 'users' => 'required|integer|min:0', 'scans' => 'required|integer|min:0',
        ]);
        $features = collect(explode("\n", (string) $request->input('features', '')))->map(fn ($f) => trim($f))->filter()->values()->all();
        Plan::create([
            'name' => $data['name'], 'price' => $data['price'],
            'companies_limit' => $data['companies'], 'users_limit' => $data['users'], 'scans_quota' => $data['scans'],
            'features' => json_encode($features),
        ]);
        return redirect()->route('admin.plans.index')->with('success', 'Plan created. It is live on the pricing page and in the app.');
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
