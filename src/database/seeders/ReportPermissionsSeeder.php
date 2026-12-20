<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ReportPermissionsSeeder extends Seeder
{
    /**
     * صلاحيات التقارير اليومية، بنفس نمط صلاحيات المستخدمين والأدوار.
     * آمن للتشغيل أكثر من مرة: لا يكرر ما هو موجود.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $names = [
            'reports.view',
            'reports.create',
            'reports.edit',
            'reports.delete',
        ];

        foreach ($names as $name) {
            Permission::findOrCreate($name, 'web');
        }

        Role::findOrCreate('Super Admin', 'web')->givePermissionTo($names);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
