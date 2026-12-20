<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DevicePermissionsSeeder extends Seeder
{
    /** صلاحيات الأجهزة بنفس نمط users.* و reports.* — آمن للتشغيل أكثر من مرة. */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $names = [
            'devices.view',
            'devices.create',
            'devices.edit',
            'devices.delete',
        ];

        foreach ($names as $name) {
            Permission::findOrCreate($name, 'web');
        }

        Role::findOrCreate('Super Admin', 'web')->givePermissionTo($names);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
