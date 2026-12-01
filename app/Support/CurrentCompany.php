<?php

namespace App\Support;

use App\Models\Company;

/**
 * The tenant workspace the demo session is working in.
 * When real authentication lands, this resolves from the signed-in user.
 */
class CurrentCompany
{
    public static function get(): Company
    {
        return Company::query()->orderBy('id')->firstOrFail();
    }

    public static function id(): int
    {
        return self::get()->id;
    }
}
