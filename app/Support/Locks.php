<?php

namespace App\Support;

use App\Models\ModuleLock;

/**
 * Transaction Locking: once a module is locked through a date,
 * documents dated on or before it cannot be created, changed or
 * deleted, except by the company Owner (Zoho lets the Admin role
 * through in the same way).
 */
class Locks
{
    public static function blocked(string $module, $date, $user = null): bool
    {
        $user = $user ?? auth()->user();
        if ($user && ($user->role ?? null) === 'Owner') {
            return false;
        }
        if (! $date) {
            return false;
        }
        $lock = ModuleLock::where('company_id', CurrentCompany::id())->where('module', $module)->first();
        if (! $lock) {
            return false;
        }
        return \Illuminate\Support\Carbon::parse($date)->lessThanOrEqualTo($lock->locked_through);
    }

    public static function message(string $module): string
    {
        $lock = ModuleLock::where('company_id', CurrentCompany::id())->where('module', $module)->first();
        $until = $lock ? $lock->locked_through->format('d M Y') : '';
        return "The {$module} module is locked through {$until}. Only the company owner can change documents in the locked period.";
    }
}
