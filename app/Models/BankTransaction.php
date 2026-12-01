<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankTransaction extends Model
{
    protected $table = 'bank_transactions';
    protected $guarded = [];
    protected $casts = ['date' => 'date', 'counted' => 'boolean', 'reconciled_at' => 'datetime'];

    public function bankAccount() { return $this->belongsTo(BankAccount::class); }
    public function payment() { return $this->belongsTo(Payment::class); }

    public function needsWork(): bool
    {
        return $this->category === null && $this->matched_ref === null;
    }
}
