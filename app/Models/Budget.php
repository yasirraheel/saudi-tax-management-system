<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Budget extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['amounts' => 'array'];

    public const PERIODS = ['Monthly', 'Quarterly', 'Half-yearly', 'Yearly'];

    /** The 12 monthly amounts planned for an account. */
    public function monthsFor(int $accountId): array
    {
        $row = ($this->amounts ?? [])[$accountId] ?? [];
        return array_map(fn ($i) => (float) ($row[$i] ?? 0), range(0, 11));
    }

    public function totalFor(int $accountId): float
    {
        return array_sum($this->monthsFor($accountId));
    }
}
