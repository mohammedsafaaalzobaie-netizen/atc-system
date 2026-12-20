<?php

namespace App\Support;

use App\Models\User;

/**
 * Public sign-up is only for the very first account (a fresh install).
 * That account becomes Super Admin; after it exists, new accounts are
 * created by a Super Admin from the users page.
 */
class Registration
{
    public static function isOpen(): bool
    {
        return ! User::query()->exists();
    }
}
