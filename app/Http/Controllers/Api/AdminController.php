<?php

namespace App\Http\Controllers\Api;

use App\Models\Company;
use App\Models\Plan;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Platform admin over JSON: dashboard, tenants, users, plans, content, settings. */
class AdminController extends ApiController
{
    public function dashboard()
    {
        $tenants = Company::with(['plan', 'users'])->latest('id')->take(6)->get()->map(fn ($c) => [
            'company' => $c->name, 'owner' => optional($c->users->firstWhere('role', 'Owner'))->name ?? '',
            'plan' => $c->plan->name ?? '', 'users' => $c->users->count(), 'status' => $c->status,
            'joined' => $c->created_at?->toDateString() ?? '',
        ]);
        return response()->json(['data' => [
            'tenants' => $tenants, 'tenant_count' => Company::count(), 'user_count' => User::count(),
            'mrr' => Company::with('plan')->get()->sum(fn ($c) => $c->plan->price ?? 0),
            'trials' => Company::where('status', 'Trial')->count(),
        ]]);
    }

    private function tenantArray(Company $c): array
    {
        return ['id' => $c->id, 'name' => $c->name, 'vat_number' => $c->vat_number, 'city' => $c->city,
            'plan' => $c->plan->name ?? null, 'plan_price' => $c->plan->price ?? null, 'status' => $c->status,
            'users' => $c->users->count(), 'owner' => optional($c->users->firstWhere('role', 'Owner'))->name ?? '',
            'owner_email' => optional($c->users->firstWhere('role', 'Owner'))->email ?? '',
            'joined' => $c->created_at?->toDateString() ?? ''];
    }

    public function tenants()
    {
        $tenants = Company::with(['plan', 'users'])->latest('id')->get();
        return response()->json(['data' => $tenants->map(fn ($c) => $this->tenantArray($c))->all()]);
    }

    public function storeTenant(Request $request)
    {
        $data = $request->validate([
            'company' => 'required|string|max:120', 'plan' => 'required|string', 'owner' => 'required|string|max:80',
            'email' => 'required|email|unique:users,email',
        ]);
        $plan = Plan::where('name', $data['plan'])->first();
        $company = Company::create(['name' => $data['company'], 'plan_id' => $plan?->id, 'status' => 'Trial']);
        User::create(['name' => $data['owner'], 'email' => $data['email'], 'password' => Hash::make('password'),
            'company_id' => $company->id, 'role' => 'Owner']);
        return response()->json(['data' => $this->tenantArray($company->fresh())], 201);
    }

    public function updateTenant(Request $request, int $id)
    {
        $company = Company::findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:120', 'plan' => 'nullable|string', 'status' => 'required|in:Trial,Active,Suspended',
            'vat_number' => 'nullable|string|max:20', 'city' => 'nullable|string|max:60',
        ]);
        if (! empty($data['plan'])) {
            $company->plan_id = Plan::where('name', $data['plan'])->value('id');
        }
        $company->update(['name' => $data['name'], 'status' => $data['status'], 'vat_number' => $data['vat_number'] ?? $company->vat_number, 'city' => $data['city'] ?? $company->city]);
        return response()->json(['data' => $this->tenantArray($company->fresh())]);
    }

    public function users()
    {
        $users = User::with('company')->orderBy('name')->get();
        return response()->json(['data' => $users->map(fn ($u) => [
            'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role,
            'status' => $u->status ?? 'Active', 'company' => $u->company->name ?? null, 'company_id' => $u->company_id,
        ])->all()]);
    }

    public function updateUser(Request $request, int $id)
    {
        $user = User::findOrFail($id);
        $data = $request->validate([
            'name' => 'required|string|max:80', 'email' => 'required|email|unique:users,email,'.$id,
            'role' => 'required|in:Owner,Admin,Accountant,Viewer', 'status' => 'required|in:Active,Inactive',
            'company_id' => 'nullable|exists:companies,id',
        ]);
        $user->update($data);
        return response()->json(['data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->role, 'status' => $user->status ?? 'Active']]);
    }

    private function planArray(Plan $p): array
    {
        return ['name' => $p->name, 'price' => (int) $p->price, 'companies' => (int) $p->companies_limit,
            'users' => (int) $p->users_limit, 'scans' => (int) $p->scans_quota,
            'features' => json_decode($p->features ?? '[]', true) ?: []];
    }

    public function plans()
    {
        return response()->json(['data' => Plan::orderBy('price')->get()->map(fn ($p) => $this->planArray($p))->all()]);
    }

    public function storePlan(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:40|unique:plans,name', 'price' => 'required|integer|min:0',
            'companies' => 'required|integer|min:0', 'users' => 'required|integer|min:0', 'scans' => 'required|integer|min:0',
            'features' => 'nullable|array',
        ]);
        $plan = Plan::create(['name' => $data['name'], 'price' => $data['price'], 'companies_limit' => $data['companies'],
            'users_limit' => $data['users'], 'scans_quota' => $data['scans'], 'features' => json_encode($data['features'] ?? [])]);
        return response()->json(['data' => $this->planArray($plan)], 201);
    }

    public function updatePlan(Request $request, string $name)
    {
        $plan = Plan::where('name', $name)->firstOrFail();
        $data = $request->validate([
            'name' => 'required|string|max:40', 'price' => 'required|integer|min:0',
            'companies' => 'required|integer|min:0', 'users' => 'required|integer|min:0', 'scans' => 'required|integer|min:0',
            'features' => 'nullable|array',
        ]);
        $plan->update(['name' => $data['name'], 'price' => $data['price'], 'companies_limit' => $data['companies'],
            'users_limit' => $data['users'], 'scans_quota' => $data['scans'],
            'features' => isset($data['features']) ? json_encode($data['features']) : $plan->features]);
        return response()->json(['data' => $this->planArray($plan->fresh())]);
    }

    public function destroyPlan(string $name)
    {
        $plan = Plan::where('name', $name)->firstOrFail();
        if (\App\Models\Company::where('plan_id', $plan->id)->exists()) {
            return response()->json(['message' => 'This plan is assigned to companies and cannot be deleted. Move those companies to another plan first.'], 422);
        }
        $plan->delete();
        return response()->json(['data' => ['deleted' => $name]]);
    }

    public function content()
    {
        return response()->json(['data' => SiteSetting::pluck('value', 'key')]);
    }

    public function updateContent(Request $request)
    {
        foreach (['hero_title', 'hero_text', 'announcement', 'footer_about'] as $key) {
            if ($request->has($key)) {
                SiteSetting::updateOrCreate(['key' => $key], ['value' => $request->input($key)]);
            }
        }
        return response()->json(['message' => 'Site content updated.']);
    }

    public function settings()
    {
        return response()->json(['data' => SiteSetting::pluck('value', 'key')]);
    }

    public function updateSettings(Request $request)
    {
        foreach (['platform' => 'platform_name', 'support_email' => 'support_email', 'trial_days' => 'trial_days'] as $field => $key) {
            if ($request->has($field)) {
                SiteSetting::updateOrCreate(['key' => $key], ['value' => $request->input($field)]);
            }
        }
        return response()->json(['message' => 'Platform settings saved.']);
    }

    /** SMTP server settings. The password itself is never sent back, only whether one is saved. */
    public function mailSettings()
    {
        $s = \App\Support\SmtpMailer::settings();
        unset($s['password']);
        $s['password_set'] = SiteSetting::where('key', 'mail_password')->value('value') ? true : false;
        $s['configured'] = \App\Support\SmtpMailer::configured();
        $templates = [];
        foreach (\App\Support\MailTemplates::definitions() as $key => $def) {
            $templates[$key] = [
                'label' => $def['label'],
                'placeholders' => $def['placeholders'],
                'subject' => SiteSetting::where('key', "tpl_{$key}_subject")->value('value') ?: $def['subject'],
                'body' => SiteSetting::where('key', "tpl_{$key}_body")->value('value') ?: $def['body'],
            ];
        }
        return response()->json(['data' => $s, 'templates' => $templates]);
    }

    public function updateMailSettings(Request $request)
    {
        $data = $request->validate([
            'mail_enabled' => 'nullable|boolean',
            'mail_host' => 'nullable|string|max:120',
            'mail_port' => 'nullable|integer|min:1|max:65535',
            'mail_username' => 'nullable|string|max:160',
            'mail_password' => 'nullable|string|max:200',
            'mail_encryption' => 'nullable|in:tls,ssl,none',
            'mail_from_address' => 'nullable|email|max:160',
            'mail_from_name' => 'nullable|string|max:80',
        ]);
        \App\Support\SmtpMailer::save($data);
        foreach (array_keys(\App\Support\MailTemplates::definitions()) as $key) {
            if ($request->has("tpl_{$key}_subject")) {
                SiteSetting::updateOrCreate(['key' => "tpl_{$key}_subject"], ['value' => (string) $request->input("tpl_{$key}_subject")]);
            }
            if ($request->has("tpl_{$key}_body")) {
                SiteSetting::updateOrCreate(['key' => "tpl_{$key}_body"], ['value' => (string) $request->input("tpl_{$key}_body")]);
            }
        }
        return response()->json(['message' => 'Email settings saved.']);
    }

    public function testMail(Request $request)
    {
        $data = $request->validate(['test_email' => 'required|email']);
        if (! \App\Support\SmtpMailer::configured()) {
            return response()->json(['message' => 'Email is not configured yet. Save the SMTP settings first and make sure sending is enabled.'], 422);
        }
        try {
            \App\Support\SmtpMailer::send($data['test_email'], 'Mizan test email', "Hello,\n\nThis is a test email from your Mizan platform. If you received it, your SMTP server settings are working.\n\nThe Mizan team");
            return response()->json(['message' => 'Test email sent to '.$data['test_email'].'.']);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Test email failed: '.$e->getMessage()], 422);
        }
    }
}
