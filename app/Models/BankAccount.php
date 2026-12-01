<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    protected $table = 'bank_accounts';
    protected $guarded = [];

    public function transactions() { return $this->hasMany(BankTransaction::class); }
    public function company() { return $this->belongsTo(Company::class); }
    public function reconciliations() { return $this->hasMany(Reconciliation::class)->orderByDesc('statement_date'); }

    /** Lines still waiting for a decision: neither categorized nor matched. */
    public function uncategorizedCount(): int
    {
        return $this->transactions()->whereNull('category')->whereNull('matched_ref')->count();
    }

    /** Book balance of counted lines up to a date, on top of the opening balance. */
    public function bookBalanceAt(string $date): float
    {
        $sum = $this->transactions()->where('counted', true)->whereDate('date', '<=', $date)->sum('amount');
        return round((float) $this->opening_balance + (float) $sum, 2);
    }
}
