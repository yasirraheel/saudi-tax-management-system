<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reconciliation extends Model
{
    protected $guarded = [];
    protected $casts = ['statement_date' => 'date'];

    public function bankAccount() { return $this->belongsTo(BankAccount::class); }
}
