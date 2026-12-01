<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CurrencyAdjustment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['date' => 'date'];

    public function account() { return $this->belongsTo(Account::class); }
}
