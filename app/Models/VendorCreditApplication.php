<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorCreditApplication extends Model
{
    protected $guarded = [];

    public function vendorCredit() { return $this->belongsTo(VendorCredit::class); }
    public function bill() { return $this->belongsTo(Bill::class); }
}
