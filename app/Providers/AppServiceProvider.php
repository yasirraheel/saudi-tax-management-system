<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\View::composer('partials.app-sidebar', function ($view) {
            try {
                $company = \App\Support\CurrentCompany::get();
                $company->loadMissing('plan');
                $used = \App\Models\Invoice::where('company_id', $company->id)->count()
                    + \App\Models\Bill::where('company_id', $company->id)->count()
                    + \App\Models\Expense::where('company_id', $company->id)->count();
                $quota = $company->plan->scans_quota ?? 100;
                $initials = collect(explode(' ', $company->name))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('');
                $view->with([
                    'currentCompany' => $company,
                    'companyInitials' => $initials !== '' ? $initials : 'M',
                    'planName' => $company->plan->name ?? 'Professional',
                    'scansUsed' => $used,
                    'scansQuota' => $quota,
                    'meterPct' => $quota > 0 ? min(100, (int) round($used / $quota * 100)) : 0,
                    'expenseChecks' => \App\Models\Expense::where('company_id', $company->id)->where('status', 'VAT check')->count(),
                    'unmatchedLines' => \App\Models\BankTransaction::whereIn('bank_account_id', \App\Models\BankAccount::where('company_id', $company->id)->pluck('id'))->whereNull('matched_ref')->whereNull('category')->count(),
                ]);
            } catch (\Throwable $e) {
                // Database not ready yet; the view falls back to its defaults.
            }
        });

        \Illuminate\Support\Facades\View::composer('partials.app-topbar', function ($view) {
            try {
                $person = auth('web')->user() ?? auth('admin')->user();
                if (! $person) {
                    $person = \App\Models\User::where('company_id', \App\Support\CurrentCompany::id())->where('role', 'Owner')->first();
                }
                $initials = $person ? collect(explode(' ', $person->name))->filter()->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('') : 'AS';
                $view->with(['ownerName' => $person->name ?? '', 'ownerInitials' => $initials !== '' ? $initials : 'AS']);
            } catch (\Throwable $e) {
            }
        });

        \Illuminate\Support\Facades\View::composer(['partials.site-header', 'partials.site-footer', 'partials.admin-sidebar'], function ($view) {
            try {
                $settings = \App\Models\SiteSetting::pluck('value', 'key');
                $tenantTotal = \App\Models\Company::count();
                $tenantActive = \App\Models\Company::where('status', 'Active')->count();
                $view->with([
                    'platformName' => $settings['platform_name'] ?? 'Mizan',
                    'footerAbout' => $settings['footer_about'] ?? null,
                    'tenantTotal' => $tenantTotal,
                    'tenantActive' => $tenantActive,
                    'tenantActivePct' => $tenantTotal > 0 ? (int) round($tenantActive * 100 / $tenantTotal) : 0,
                ]);
            } catch (\Throwable $e) {
            }
        });
    }
}
