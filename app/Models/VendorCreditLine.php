<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorCreditLine extends Model
{
    protected $guarded = [];

    public function item() { return $this->belongsTo(Item::class); }
    public function tax() { return $this->belongsTo(Tax::class); }
}
