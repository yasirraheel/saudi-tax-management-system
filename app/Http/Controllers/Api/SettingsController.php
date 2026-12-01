<?php

namespace App\Http\Controllers\Api;

use App\Models\Bill;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\User;
use App\Support\Fatoora\FatooraService;
use App\Support\Fatoora\Signer;
use App\Support\Fatoora\ZatcaClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Dashboard summary, company settings, Fatoora onboarding, company users and subscription. */
class SettingsController extends ApiController
{
    public function dashboard(Request $request)
    {
        $cid = $this->cid($request);
        $period = in_array($request->input('period'), ['month', 'quarter', 'year', 'all'], true) ? $request->input('period') : 'quarter';
        $now = now();
        [$start, $end] = match ($period) {
            'month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'year' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'all' => [null, null],
            default => [$now->copy()->startOfQuarter(), $now->copy()->endOfQuarter()],
        };
        $range = function ($q) use ($start, $end) {
            if ($start) {
                $q->whereDate('date', '>=', $start->toDateString())->whereDate('date', '<=', $end->toDateString());
            }
            return $q;
        };
        $sales = (float) $range(Invoice::where('company_id', $cid)->where('status', '!=', 'Draft'))->sum('gross');
        $purchases = (float) $range(Bill::where('company_id', $cid)->where('status', '!=', 'Draft'))->sum('gross');
        $expenses = (float) $range(Expense::where('company_id', $cid))->sum('gross');
        $receivables = Invoice::where('company_id', $cid)->whereNotIn('status', ['Draft', 'Paid'])->get()->sum(fn ($i) => $i->balanceDue());
        $payables = Bill::where('company_id', $cid)->whereNotIn('status', ['Draft', 'Paid'])->get()->sum(fn ($b) => $b->balanceDue());
        $recent = Invoice::with('contact')->where('company_id', $cid)->orderByDesc('date')->orderByDesc('id')->take(5)->get()
            ->map(fn ($i) => $this->docArray($i))->all();
        return response()->json(['data' => [
            'period' => $period, 'sales' => $sales, 'purchases' => $purchases, 'expenses' => $expenses,
            'receivables' => (float) $receivables, 'payables' => (float) $payables,
            'draft_invoices' => Invoice::where('company_id', $cid)->where('status', 'Draft')->count(),
            'draft_bills' => Bill::where('company_id', $cid)->where('status', 'Draft')->count(),
            'recent_invoices' => $recent,
        ]]);
    }

    public function show(Request $request)
    {
        $c = $this->company($request);
        return response()->json(['data' => [
            'name' => $c->name, 'vat_number' => $c->vat_number, 'cr_number' => $c->cr_number, 'city' => $c->city,
            'street' => $c->street, 'building_number' => $c->building_number, 'district' => $c->district, 'postal_code' => $c->postal_code,
            'plan' => $c->plan->name ?? null, 'status' => $c->status,
            'fatoora' => [
                'env' => $c->fatoora_env, 'egs_name' => $c->fatoora_egs_name, 'short_address' => $c->fatoora_short_address,
                'business_category' => $c->fatoora_business_category, 'has_key' => ! empty($c->fatoora_private_key),
                'csr' => $c->fatoora_csr, 'compliance_ready' => ! empty($c->fatoora_compliance_token),
                'production_ready' => ! empty($c->fatoora_production_token), 'icv' => (int) $c->fatoora_icv,
            ],
        ]]);
    }

    public function update(Request $request)
    {
        $company = $this->company($request);
        $data = $request->validate([
            'name' => 'required|string|max:120', 'vat_number' => 'nullable|string|max:20', 'cr_number' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:60', 'street' => 'nullable|string|max:120', 'building_number' => 'nullable|string|max:20',
            'district' => 'nullable|string|max:60', 'postal_code' => 'nullable|string|max:10',
            'fatoora_env' => 'nullable|in:sandbox,simulation,production', 'fatoora_egs_name' => 'nullable|string|max:80',
            'fatoora_short_address' => 'nullable|string|max:20', 'fatoora_business_category' => 'nullable|string|max:80',
        ]);
        $company->update($data);
        return $this->show($request);
    }

    // ---- Fatoora ----------------------------------------------------------

    public function fatooraKeys(Request $request)
    {
        $company = $this->company($request);
        if (empty($company->fatoora_egs_serial)) {
            $company->fatoora_egs_serial = (string) Str::uuid();
        }
        $company->fatoora_private_key = Signer::generatePrivateKey();
        $company->fatoora_csr = Signer::createCsr($company, $company->fatoora_private_key);
        $company->save();
        return response()->json(['message' => 'New key pair and CSR generated.', 'csr' => $company->fatoora_csr]);
    }

    public function fatooraCompliance(Request $request)
    {
        $company = $this->company($request);
        $data = $request->validate(['otp' => 'required|string|max:12']);
        if (empty($company->fatoora_csr)) {
            $this->fatooraKeys($request);
            $company->refresh();
        }
        $result = (new ZatcaClient($company))->complianceCsid($data['otp']);
        if (! $result['ok']) {
            return response()->json(['message' => 'ZATCA refused the compliance request (HTTP '.$result['status'].').'], 422);
        }
        $company->update([
            'fatoora_compliance_token' => $result['body']['binarySecurityToken'] ?? null,
            'fatoora_compliance_secret' => $result['body']['secret'] ?? null,
            'fatoora_compliance_request_id' => (string) ($result['body']['requestID'] ?? ''),
        ]);
        return response()->json(['message' => 'Compliance CSID received from ZATCA.']);
    }

    public function fatooraComplianceCheck(Request $request)
    {
        $company = $this->company($request);
        if (empty($company->fatoora_compliance_token)) {
            return response()->json(['message' => 'Get the compliance CSID first (step 2).'], 422);
        }
        $client = new ZatcaClient($company);
        $results = [];
        foreach (FatooraService::complianceSamples($company) as $sample) {
            $res = $client->complianceInvoice($sample['xml'], $sample['hash'], $sample['uuid']);
            $results[] = ['label' => $sample['label'], 'http' => $res['status'], 'ok' => $res['ok']];
        }
        return response()->json(['data' => $results]);
    }

    public function fatooraProduction(Request $request)
    {
        $company = $this->company($request);
        if (empty($company->fatoora_compliance_token) || empty($company->fatoora_compliance_request_id)) {
            return response()->json(['message' => 'Complete the compliance steps first.'], 422);
        }
        $result = (new ZatcaClient($company))->productionCsid();
        if (! $result['ok']) {
            return response()->json(['message' => 'ZATCA refused the production CSID (HTTP '.$result['status'].'). Run the compliance check first.'], 422);
        }
        $company->update([
            'fatoora_production_token' => $result['body']['binarySecurityToken'] ?? null,
            'fatoora_production_secret' => $result['body']['secret'] ?? null,
        ]);
        return response()->json(['message' => 'Production CSID received. Invoices can now be sent to ZATCA.']);
    }

    public function fatooraSendInvoice(Request $request, string $number)
    {
        $invoice = Invoice::where('company_id', $this->cid($request))->where('number', $number)->firstOrFail();
        $result = FatooraService::send($this->company($request), $invoice);
        return response()->json(['message' => $result['message'], 'status' => $invoice->fresh()->fatoora_status], $result['ok'] ? 200 : 422);
    }

    public function fatooraSendCreditNote(Request $request, string $number)
    {
        $note = \App\Models\CreditNote::where('company_id', $this->cid($request))->where('number', $number)->firstOrFail();
        $result = FatooraService::send($this->company($request), $note);
        return response()->json(['message' => $result['message'], 'status' => $note->fresh()->fatoora_status], $result['ok'] ? 200 : 422);
    }

    // ---- Company users ------------------------------------------------------

    public function users(Request $request)
    {
        $users = User::where('company_id', $this->cid($request))->orderBy('name')->get();
        return response()->json(['data' => $users->map(fn ($u) => [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'status' => $u->status ?? 'Active',
        ])->all()]);
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80', 'email' => 'required|email|unique:users,email',
            'role' => 'required|in:Owner,Admin,Accountant,Viewer', 'password' => 'required|string|min:8',
        ]);
        $user = User::create(['company_id' => $this->cid($request), 'name' => $data['name'], 'email' => $data['email'],
            'role' => $data['role'], 'password' => Hash::make($data['password'])]);
        return response()->json(['data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role]], 201);
    }

    public function updateUser(Request $request, int $id)
    {
        $user = User::where('company_id', $this->cid($request))->findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:80', 'email' => 'required|email|unique:users,email,'.$id,
            'role' => 'required|in:Owner,Admin,Accountant,Viewer', 'status' => 'nullable|in:Active,Inactive',
            'password' => 'nullable|string|min:8',
        ]);
        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }
        $user->update($data);
        return response()->json(['data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role]]);
    }

    public function destroyUser(Request $request, int $id)
    {
        $user = User::where('company_id', $this->cid($request))->findOrFail($id);
        if ($user->role === 'Owner') {
            return response()->json(['message' => 'The company owner cannot be removed.'], 422);
        }
        $user->delete();
        return response()->json(['message' => 'User removed.']);
    }

    // ---- Subscription ----------------------------------------------------------

    public function subscription(Request $request)
    {
        $company = $this->company($request);
        return response()->json(['data' => [
            'current' => $company->plan ? ['name' => $company->plan->name, 'price' => (int) $company->plan->price] : null,
            'plans' => Plan::orderBy('price')->get()->map(fn ($p) => [
                'name' => $p->name, 'price' => (int) $p->price, 'companies_limit' => (int) $p->companies_limit,
                'users_limit' => (int) $p->users_limit, 'scans_quota' => (int) $p->scans_quota,
                'features' => json_decode($p->features ?? '[]', true) ?: [],
            ])->all(),
        ]]);
    }

    public function switchPlan(Request $request)
    {
        $data = $request->validate(['plan' => 'required|string']);
        $plan = Plan::where('name', $data['plan'])->firstOrFail();
        $this->company($request)->update(['plan_id' => $plan->id]);
        return response()->json(['message' => "Plan switched to {$plan->name}."]);
    }
}
