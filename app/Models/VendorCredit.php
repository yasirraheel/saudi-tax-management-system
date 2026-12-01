<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorCredit extends Model
{
    protected $guarded = [];
    protected $casts = ['date' => 'date'];

    public function contact() { return $this->belongsTo(Contact::class); }
    public function bill() { return $this->belongsTo(Bill::class); }
    public function lines() { return $this->hasMany(VendorCreditLine::class)->orderBy('sort'); }
    public function applications() { return $this->hasMany(VendorCreditApplication::class); }

    public function balance(): float
    {
        return round((float) $this->gross - (float) $this->applied_amount, 2);
    }
}
