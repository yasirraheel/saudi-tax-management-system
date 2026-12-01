<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    protected $table = 'accounts';
    protected $guarded = [];

    public function lines() { return $this->hasMany(JournalLine::class); }
    public function company() { return $this->belongsTo(Company::class); }

    /** Signed balance in the account's natural direction: debit positive for Asset/Expense, credit positive otherwise. */
    public function balance(): float
    {
        $debit = (float) $this->lines()->sum('debit');
        $credit = (float) $this->lines()->sum('credit');
        return round(in_array($this->type, ['Asset', 'Expense'], true) ? $debit - $credit : $credit - $debit, 2);
    }
}
