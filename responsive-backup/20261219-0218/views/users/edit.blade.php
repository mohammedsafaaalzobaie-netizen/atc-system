@extends('layouts.app')

@section('title', __('صلاحيات :name', ['name' => $user->name]))

@section('bar_actions')
<button class="btn btn--sm" type="submit" form="permissions-form">{{ __('حفظ') }}</button>
@endsection

@section('content')
@php
    $groupNames = [
        'dashboard' => __('لوحة التحكم'), 'devices' => __('الأجهزة'), 'reports' => __('التقارير اليومية'),
        'wifi' => __('معلومات Wi-Fi'), 'blocks' => __('البلوكات والغرف'), 'companies' => __('الشركات'), 'softwares' => __('البرامج'),
        'users' => __('المستخدمون'), 'roles' => __('الأدوار'), 'permissions' => __('الصلاحيات'), 'settings' => __('الإعدادات'),
    ];
    $checkedRoles = old('_token') ? old('roles', []) : $user->roles->pluck('name')->all();
    $checked = old('_token') ? old('permissions', []) : $user->permissions->pluck('name')->all();
@endphp

<main class="page">
    @if (session('success'))
        <div class="alert" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert--error" role="alert">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <header class="page-head">
        <p class="eyebrow">{{ __('تعديل الصلاحيات') }}</p>
        <h1 class="page-title">{{ $user->name }}</h1>
        <p class="page-lead">{{ $user->email }}</p>
    </header>

    <form id="permissions-form" method="POST" action="{{ route('users.permissions.update', $user) }}">
        @csrf
        @method('PUT')

        <section class="section">
        <div class="section-head"><h2 class="section-title">{{ __('الأدوار') }}</h2></div>
        <div class="card">
            @forelse ($roles as $role)
                <label class="row">
                    <span>{{ $role->name }}</span>
                    <input class="switch" type="checkbox" name="roles[]" value="{{ $role->name }}" @checked(in_array($role->name, $checkedRoles))>
                </label>
            @empty
                <p class="row">{{ __('لا توجد أدوار مسجلة.') }}</p>
            @endforelse
        </div>

        </section>

        <section class="section">
        <div class="section-head">
            <h2 class="section-title">{{ __('الصلاحيات المباشرة') }}</h2>
            <label class="row">
                <strong>{{ __('تحديد الكل (:count)', ['count' => $permissions->count()]) }}</strong>
                <input class="switch" type="checkbox" id="selectAll">
            </label>
        </div>
        <div class="grid">
            @forelse ($permissions->groupBy(fn ($p) => explode('.', $p->name)[0]) as $group => $items)
                <section class="card">
                    <h3 class="card-title">{{ $groupNames[$group] ?? $group }}</h3>
                    @foreach ($items as $permission)
                        <label class="row">
                            <span class="perm-name">
                                <span dir="ltr">{{ $permission->name }}</span>
                                @if ($hint = \App\Support\AppPermissions::describe($permission->name))<small class="muted">{{ $hint }}</small>@endif
                            </span>
                            <input class="switch permission" type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked(in_array($permission->name, $checked))>
                        </label>
                    @endforeach
                </section>
            @empty
                <p>{{ __('لا توجد صلاحيات مسجلة.') }}</p>
            @endforelse
        </div>
        </section>

        <div class="form-actions">
            <a class="btn btn--secondary" href="{{ route('users.index') }}">{{ __('إلغاء') }}</a>
            <button class="btn" type="submit">{{ __('حفظ التغييرات') }}</button>
        </div>
    </form>
</main>
@endsection

@push('scripts')
<script>
    const all = document.getElementById('selectAll');
    const boxes = [...document.querySelectorAll('.permission')];
    const sync = () => (all.checked = boxes.length > 0 && boxes.every((box) => box.checked));

    all.addEventListener('change', () => boxes.forEach((box) => (box.checked = all.checked)));
    boxes.forEach((box) => box.addEventListener('change', sync));
    sync();
</script>
@endpush
