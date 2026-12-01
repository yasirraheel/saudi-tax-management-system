<?php

namespace App\Support;

use App\Models\Company;

/**
 * The tenant workspace of the signed-in company user.
 * Resolves from the authenticated web user, never from a fixed record,
 * so every company only ever sees its own data.
 */
class CurrentCompany
{
    public static function get(): Company
    {
        $user = auth('web')->user();

        if ($user && $user->company) {
            return $user->company;
        }

        abort(403, 'No company workspace is linked to this account.');
    }

    public static function id(): int
    {
        return self::get()->id;
    }
}
