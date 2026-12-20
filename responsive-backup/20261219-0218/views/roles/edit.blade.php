@extends('layouts.app')

@section('title', __('تعديل الدور والصلاحيات'))

@section('content')
<main class="page">
    <header class="page-head">
        <p class="eyebrow">{{ __('إدارة النظام') }}</p>
        <h1 class="page-title">{{ __('تعديل الدور') }}</h1>
        <p class="page-lead">{{ __('تغيير اسم الدور أو الصلاحيات المرتبطة به.') }}</p>
    </header>

    @if ($errors->any())
        <div class="alert alert--error" role="alert">{{ $errors->first() }}</div>
    @endif

    @php($assigned = old('permissions', $role->permissions->pluck('name')->all()))
    <form class="form card" method="POST" action="{{ route('roles.update', $role) }}">
        @csrf
        @method('PUT')

        <div class="field">
            <label for="name">{{ __('اسم الدور (بالإنجليزية)') }}</label>
            <input id="name" name="name" value="{{ old('name', $role->name) }}" dir="ltr" maxlength="255" required @disabled($role->name === 'Super Admin')>
            @if ($role->name === 'Super Admin')<span class="hint">{{ __('لا يمكن تغيير اسم دور Super Admin.') }}</span>@endif
        </div>

        <div class="section">
            <h2 class="card-title">{{ __('الصلاحيات') }}</h2>
            <p class="muted">{{ __('اختر الصلاحيات التي تريد إسنادها لهذا الدور.') }}</p>
            <div class="permission-grid">
                @forelse ($permissions as $permission)
                    <label class="permission-option">
                        <input type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked(in_array($permission->name, $assigned))>
                        <span>
                            <strong>{{ $permission->name }}</strong>
                            @if ($hint = \App\Support\AppPermissions::describe($permission->name))<small>{{ $hint }}</small>@endif
                        </span>
                    </label>
                @empty
                    <p class="empty-state">{{ __('لا توجد صلاحيات مسجلة في قاعدة البيانات.') }}</p>
                @endforelse
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn--secondary" href="{{ route('roles.index') }}">{{ __('إلغاء') }}</a>
            <button class="btn" type="submit">{{ __('حفظ التعديلات') }}</button>
        </div>
    </form>
</main>
@endsection
