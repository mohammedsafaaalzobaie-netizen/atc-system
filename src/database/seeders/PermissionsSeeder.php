<?php

namespace Database\Seeders;

use App\Support\AppPermissions;
use Illuminate\Database\Seeder;

/** Creates any missing permission and the Super Admin role. Safe to run again. */
class PermissionsSeeder extends Seeder
{
    public function run(): void
    {
        AppPermissions::sync();
    }
}
