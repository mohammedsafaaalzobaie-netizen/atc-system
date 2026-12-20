<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | عرض الأدوار
    |--------------------------------------------------------------------------
    */

    public function index()
    {
        $roles = Role::where('guard_name', 'web')
            ->withCount(['users', 'permissions'])
            ->orderBy('name')
            ->get();

        return view('roles.index', compact('roles'));
    }


    /*
    |--------------------------------------------------------------------------
    | صفحة إنشاء دور
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $permissions = Permission::where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        return view('roles.create', compact('permissions'));
    }


    /*
    |--------------------------------------------------------------------------
    | حفظ دور جديد
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $request->validate([

            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9_-]+$/',
                Rule::unique('roles', 'name')
                    ->where('guard_name', 'web'),
            ],

            'permissions' => ['nullable', 'array'],

            'permissions.*' => [
                'required',
                'string',
                Rule::exists('permissions', 'name')
                    ->where('guard_name', 'web'),
            ],

        ], [
            'name.required' => __('اسم الدور مطلوب.'),
            'name.regex'    => __('اسم الدور يقبل الأحرف الإنجليزية والأرقام والشرطة (-) والشرطة السفلية (_) فقط، بدون مسافات.'),
            'name.unique'   => __('يوجد دور بهذا الاسم مسبقاً.'),
            'permissions.*.exists' => __('إحدى الصلاحيات المختارة غير موجودة.'),
        ]);

        DB::transaction(function () use ($validated) {

            $role = Role::create([
                'name' => $validated['name'],
                'guard_name' => 'web',
            ]);

            $role->syncPermissions(
                $validated['permissions'] ?? []
            );

        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('roles.index')
            ->with('success', __('تم إنشاء الدور بنجاح'));
    }


    /*
    |--------------------------------------------------------------------------
    | صفحة تعديل دور
    |--------------------------------------------------------------------------
    */

    public function edit(Role $role)
    {
        abort_unless($role->guard_name === 'web', 404);

        $permissions = Permission::where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        $role->load('permissions');

        return view('roles.edit', compact(
            'role',
            'permissions'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | تحديث الدور وصلاحياته
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, Role $role)
    {
        abort_unless($role->guard_name === 'web', 404);

        // اسم دور Super Admin لا يتغير، وحقله معطّل في النموذج فلا يُرسل،
        // لذلك لا نطلبه هنا وإلا فشل حفظ صلاحيات هذا الدور.
        $isSuperAdmin = $role->name === 'Super Admin';

        $validated = $request->validate([

            'name' => $isSuperAdmin ? ['nullable'] : [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9_-]+$/',
                Rule::unique('roles', 'name')
                    ->where('guard_name', 'web')
                    ->ignore($role->id),
            ],

            'permissions' => ['nullable', 'array'],

            'permissions.*' => [
                'required',
                'string',
                Rule::exists('permissions', 'name')
                    ->where('guard_name', 'web'),
            ],

        ], [
            'name.required' => __('اسم الدور مطلوب.'),
            'name.regex'    => __('اسم الدور يقبل الأحرف الإنجليزية والأرقام والشرطة (-) والشرطة السفلية (_) فقط، بدون مسافات.'),
            'name.unique'   => __('يوجد دور بهذا الاسم مسبقاً.'),
            'permissions.*.exists' => __('إحدى الصلاحيات المختارة غير موجودة.'),
        ]);

        DB::transaction(function () use ($validated, $role, $isSuperAdmin) {

            // عدم السماح بإعادة تسمية Super Admin
            if (! $isSuperAdmin) {
                $role->name = $validated['name'];
                $role->save();
            }

            // تحديث صلاحيات الدور
            $role->syncPermissions(
                $validated['permissions'] ?? []
            );

        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('roles.index')
            ->with('success', __('تم تحديث الدور وصلاحياته بنجاح'));
    }


    /*
    |--------------------------------------------------------------------------
    | حذف الدور
    |--------------------------------------------------------------------------
    */

    public function destroy(Role $role)
    {
        if ($role->name === 'Super Admin') {
            return back()->with(
                'error',
                __('لا يمكن حذف دور Super Admin')
            );
        }

        if ($role->users()->exists()) {
            return back()->with(
                'error',
                __('لا يمكن حذف هذا الدور لأنه مرتبط بمستخدمين')
            );
        }

        $role->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('roles.index')
            ->with('success', __('تم حذف الدور بنجاح'));
    }
}
