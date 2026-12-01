<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankTransaction extends Model
{
    protected $table = 'bank_transactions';
    protected $guarded = [];

    public function bankAccount() { return $this->belongsTo(BankAccount::class); }
}
