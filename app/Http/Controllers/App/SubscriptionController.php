<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\User;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index()
    {
        $company = CurrentCompany::get();
        $cid = $company->id;
        $scans = Invoice::where('company_id', $cid)->count() + Bill::where('company_id', $cid)->count() + Expense::where('company_id', $cid)->count();
        $plans = Plan::orderBy('price')->get()->map(fn ($p) => [
            'id' => $p->id, 'name' => $p->name, 'price' => $p->price,
            'features' => json_decode($p->features ?? '[]', true) ?: [],
            'current' => $company->plan_id === $p->id,
        ]);
        return view('app.subscription.index', [
            'company' => $company, 'plan' => $company->plan, 'plans' => $plans,
            'usersCount' => User::where('company_id', $cid)->count(), 'scans' => $scans,
        ]);
    }

    public function update(Request $request)
    {
        $company = CurrentCompany::get();
        $plan = Plan::findOrFail($request->input('plan_id'));
        $company->update(['plan_id' => $plan->id]);
        return redirect()->route('app.subscription.index')->with('success', "Plan changed to {$plan->name}. The new limits apply right away.");
    }
}
