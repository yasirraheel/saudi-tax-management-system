<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxPayment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['date' => 'date'];

    public function vatReturn() { return $this->belongsTo(VatReturn::class); }
    public function bankAccount() { return $this->belongsTo(BankAccount::class); }
}
