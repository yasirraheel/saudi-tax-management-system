<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    protected $table = 'bank_accounts';
    protected $guarded = [];

    public function transactions() { return $this->hasMany(BankTransaction::class); }
}
