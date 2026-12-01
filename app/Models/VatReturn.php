<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VatReturn extends Model
{
    protected $table = 'vat_returns';
    protected $guarded = [];
    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'details' => 'array',
    ];

    public function company() { return $this->belongsTo(Company::class); }

    public function adjustments(): array
    {
        return $this->details['adjustments'] ?? [];
    }
}
