<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreditApplication extends Model
{
    protected $guarded = [];

    public function creditNote() { return $this->belongsTo(CreditNote::class); }
    public function invoice() { return $this->belongsTo(Invoice::class); }
}
