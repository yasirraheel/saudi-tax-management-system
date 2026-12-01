<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = [];
    protected $casts = ['date' => 'date', 'bank_charges' => 'decimal:2'];

    public function contact() { return $this->belongsTo(Contact::class); }
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function bill() { return $this->belongsTo(Bill::class); }
    public function bankAccount() { return $this->belongsTo(BankAccount::class); }

    public function allocations()
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /** How much of this payment is applied to documents. */
    public function allocated(): float
    {
        return round((float) $this->allocations()->sum('amount'), 2);
    }

    /** The part not applied anywhere yet: the customer's or vendor's credit. */
    public function unused(): float
    {
        return round((float) $this->amount - $this->allocated(), 2);
    }

    /** Net cash that actually moved after bank charges. */
    public function netCash(): float
    {
        return round((float) $this->amount - (float) ($this->bank_charges ?? 0), 2);
    }
}
