<?php

namespace App\Support;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Every permission the application checks, in one place.
 *
 * Names follow "<area>.<action>". The routes use them with `can:` middleware,
 * so a user with the "Super Admin" role passes every check (Gate::before in
 * AppServiceProvider), and everyone else needs the permission itself, given
 * directly or through a role.
 *
 * Managing users' permissions and roles stays
 * Super-Admin-only (role:Super Admin), so nobody can grant themselves more.
 */
class AppPermissions
{
    public const SUPER_ADMIN = 'Super Admin';

    public const GUARD = 'web';

    /** @var list<string> */
    public const ALL = [
        'dashboard.view',

        'devices.view', 'devices.create', 'devices.edit', 'devices.delete',

        'reports.view', 'reports.create', 'reports.edit', 'reports.delete',

        'wifi.view',

        // Blocks, their rooms and their Wi-Fi networks.
        'blocks.view', 'blocks.create', 'blocks.edit', 'blocks.delete',

        'companies.view', 'companies.create', 'companies.edit', 'companies.delete',

        // Software library admin pages (the public /programs pages stay open).
        'softwares.view', 'softwares.create', 'softwares.edit', 'softwares.delete',

        'users.view',

        'roles.view',
    ];

    /** A short description of what a permission allows, in the current language. */
    public static function describe(string $name): ?string
    {
        $labels = [
            'dashboard.view' => __('فتح لوحة التحكم'),
            'devices.view' => __('عرض الأجهزة'),
            'devices.create' => __('إضافة أجهزة'),
            'devices.edit' => __('تعديل الأجهزة'),
            'devices.delete' => __('حذف الأجهزة'),
            'reports.view' => __('عرض التقارير اليومية'),
            'reports.create' => __('إضافة تقارير'),
            'reports.edit' => __('تعديل التقارير'),
            'reports.delete' => __('حذف التقارير'),
            'wifi.view' => __('عرض صفحة معلومات Wi-Fi'),
            'blocks.view' => __('عرض البلوكات وغرفها وشبكاتها'),
            'blocks.create' => __('إضافة بلوكات وغرف وشبكات'),
            'blocks.edit' => __('تعديل البلوكات والغرف والشبكات'),
            'blocks.delete' => __('حذف البلوكات والغرف والشبكات'),
            'companies.view' => __('عرض الشركات وراوتراتها'),
            'companies.create' => __('إضافة شركات وراوترات'),
            'companies.edit' => __('تعديل الشركات والراوترات'),
            'companies.delete' => __('حذف الشركات والراوترات'),
            'softwares.view' => __('عرض صفحة إدارة البرامج'),
            'softwares.create' => __('إضافة برامج'),
            'softwares.edit' => __('تعديل البرامج'),
            'softwares.delete' => __('حذف البرامج'),
            'users.view' => __('عرض قائمة المستخدمين'),
            'roles.view' => __('عرض صفحة إدارة الأدوار'),
        ];

        return $labels[$name] ?? null;
    }

    /**
     * Creates any permission that is missing and the Super Admin role.
     * Safe to run any number of times; it never removes anything.
     */
    public static function sync(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        foreach (self::ALL as $name) {
            Permission::findOrCreate($name, self::GUARD);
        }

        Role::findOrCreate(self::SUPER_ADMIN, self::GUARD);

        $registrar->forgetCachedPermissions();
    }
}
