<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $table = 'site_settings';
    protected $guarded = [];

    public static function val(string $key, $default = null)
    {
        $v = static::where('key', $key)->value('value');
        return ($v === null || $v === '') ? $default : $v;
    }
}
