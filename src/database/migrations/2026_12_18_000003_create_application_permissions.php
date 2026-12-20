<?php

use App\Support\AppPermissions;
use Illuminate\Database\Migrations\Migration;

/**
 * Creates every permission the application checks (see App\Support\AppPermissions)
 * and the "Super Admin" role. Before this, only the device and report
 * permissions were created (by seeders), so pages such as the dashboard,
 * users and Wi-Fi info could not be granted to anyone.
 */
return new class extends Migration
{
    public function up(): void
    {
        AppPermissions::sync();
    }

    public function down(): void
    {
        // Permissions may already be given to users and roles; keep them.
    }
};
