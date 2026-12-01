<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModuleLock extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['locked_through' => 'date'];

    public const MODULES = ['Sales', 'Purchases', 'Banking', 'Accountant'];
}
