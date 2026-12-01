<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = [];
    protected $casts = ['date' => 'date'];

    public function contact() { return $this->belongsTo(Contact::class); }
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function bill() { return $this->belongsTo(Bill::class); }
    public function bankAccount() { return $this->belongsTo(BankAccount::class); }
}
