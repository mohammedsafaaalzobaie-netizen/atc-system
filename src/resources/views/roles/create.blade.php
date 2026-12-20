@extends('layouts.app')

@section('title', __('إنشاء دور جديد'))

@section('content')
<main class="page">
    <header class="page-head">
        <p class="eyebrow">{{ __('إدارة النظام') }}</p>
        <h1 class="page-title">{{ __('إنشاء دور جديد') }}</h1>
        <p class="page-lead">{{ __('حدد اسم الدور والصلاحيات التي سيحصل عليها.') }}</p>
    </header>

    @if ($errors->any())
        <div class="alert alert--error" role="alert">{{ $errors->first() }}</div>
    @endif

    @php($assigned = old('permissions', []))
    <form class="form card" method="POST" action="{{ route('roles.store') }}">
        @csrf

        <div class="field">
            <label for="name">{{ __('اسم الدور (بالإنجليزية)') }}</label>
            <input id="name" name="name" value="{{ old('name') }}" dir="ltr" maxlength="255" required placeholder="{{ __('مثال: Support-Team') }}">
            <span class="hint">{{ __('يسمح بالأحرف الإنجليزية والأرقام والشرطة والشرطة السفلية.') }}</span>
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
            <button class="btn" type="submit">{{ __('حفظ الدور') }}</button>
        </div>
    </form>
</main>
@endsection
