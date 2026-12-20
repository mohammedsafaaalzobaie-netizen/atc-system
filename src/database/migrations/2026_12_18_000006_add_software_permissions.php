<?php

use App\Support\AppPermissions;
use Illuminate\Database\Migrations\Migration;

/**
 * Creates the software permissions (softwares.view / create / edit / delete),
 * so the software admin pages can be given to roles and users, not only Super Admin.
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
