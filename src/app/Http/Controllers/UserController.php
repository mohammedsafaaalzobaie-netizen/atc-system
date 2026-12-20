<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AppPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class UserController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | عرض جميع المستخدمين
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $search = $request->input('search', '');

        $users = User::with(['roles', 'permissions'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('users.index', compact('users', 'search'));
    }


    /*
    |--------------------------------------------------------------------------
    | إضافة مستخدم (Super Admin فقط، لأن التسجيل العام مغلق)
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $roles = Role::where('guard_name', 'web')->orderBy('name')->get();

        return view('users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
            'role' => ['nullable', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ], [
            'role.exists' => __('أحد الأدوار المختارة غير موجود.'),
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => mb_strtolower($validated['email']),
            'password' => Hash::make($validated['password']),
        ]);

        if (! empty($validated['role'])) {
            $user->assignRole($validated['role']);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return redirect()
            ->route('users.index')
            ->with('success', __('تمت إضافة المستخدم :name. أعطه بريده وكلمة المرور، ويستطيع تغييرها من ملفه الشخصي.', ['name' => $user->name]));
    }


    /*
    |--------------------------------------------------------------------------
    | تعديل معلومات المستخدم وكلمة المرور (Super Admin فقط)
    |--------------------------------------------------------------------------
    */

    public function editInfo(User $user)
    {
        return view('users.edit-info', compact('user'));
    }

    public function updateInfo(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            // Blank = keep the current password.
            'password' => ['nullable', 'string', Password::default(), 'confirmed'],
        ]);

        $user->forceFill([
            'name' => $validated['name'],
            'email' => mb_strtolower($validated['email']),
        ]);

        if (! empty($validated['password'])) {
            $user->forceFill([
                'password' => Hash::make($validated['password']),
                // Sign out "remember me" on other devices.
                'remember_token' => Str::random(60),
            ]);
        }

        $user->save();

        return redirect()
            ->route('users.index')
            ->with('success', ! empty($validated['password'])
                ? __('تم تحديث معلومات :name وتغيير كلمة المرور.', ['name' => $user->name])
                : __('تم تحديث معلومات :name.', ['name' => $user->name]));
    }


    /*
    |--------------------------------------------------------------------------
    | صفحة تعديل صلاحيات المستخدم
    |--------------------------------------------------------------------------
    */

    public function edit(User $user)
    {
        $user->load(['roles', 'permissions']);

        $roles = Role::where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        $permissions = Permission::where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        return view('users.edit', compact(
            'user',
            'roles',
            'permissions'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | حفظ صلاحيات المستخدم
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'roles' => ['nullable', 'array'],
            'roles.*' => [
                'string',
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [
                'string',
                Rule::exists('permissions', 'name')->where('guard_name', 'web'),
            ],
        ], [
            'roles.*.exists' => __('أحد الأدوار المختارة غير موجود.'),
            'permissions.*.exists' => __('إحدى الصلاحيات المختارة غير موجودة.'),
        ]);

        $roleNames = $validated['roles'] ?? [];
        $superAdmin = AppPermissions::SUPER_ADMIN;

        // Never lock everyone out: you cannot take Super Admin away from
        // yourself, and the last Super Admin always keeps it.
        if ($user->hasRole($superAdmin) && ! in_array($superAdmin, $roleNames, true)) {
            if ($user->is($request->user())) {
                return back()->withInput()->with('error', __('لا يمكنك إزالة دور Super Admin من حسابك.'));
            }

            if (User::role($superAdmin)->count() <= 1) {
                return back()->withInput()->with('error', __('يجب أن يبقى مستخدم واحد على الأقل بدور Super Admin.'));
            }
        }

        $user->syncRoles($roleNames);
        $user->syncPermissions($validated['permissions'] ?? []);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('users.permissions.edit', $user)
            ->with('success', __('تم تحديث صلاحيات المستخدم بنجاح'));
    }


    /*
    |--------------------------------------------------------------------------
    | حذف المستخدم
    |--------------------------------------------------------------------------
    */

    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return redirect()
                ->route('users.index')
                ->with('error', __('لا يمكنك حذف حسابك الحالي'));
        }

        if ($user->hasRole(AppPermissions::SUPER_ADMIN) && User::role(AppPermissions::SUPER_ADMIN)->count() <= 1) {
            return redirect()
                ->route('users.index')
                ->with('error', __('يجب أن يبقى مستخدم واحد على الأقل بدور Super Admin.'));
        }

        $user->delete();

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        return redirect()
            ->route('users.index')
            ->with('success', __('تم حذف المستخدم بنجاح'));
    }
}
