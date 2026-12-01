<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreditNote extends Model
{
    protected $guarded = [];
    protected $casts = ['date' => 'date'];

    public function contact() { return $this->belongsTo(Contact::class); }
    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function lines() { return $this->hasMany(CreditNoteLine::class)->orderBy('sort'); }
    public function applications() { return $this->hasMany(CreditApplication::class); }

    public function balance(): float
    {
        return round((float) $this->gross - (float) $this->applied_amount, 2);
    }
}
