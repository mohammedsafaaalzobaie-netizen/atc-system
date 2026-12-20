@extends('layouts.app')

@section('title', __('إضافة مستخدم'))

@section('content')
<main class="page page--narrow">
    <header class="page-head">
        <p class="eyebrow">{{ __('إدارة المستخدمين') }}</p>
        <h1 class="page-title">{{ __('إضافة مستخدم') }}</h1>
        <p class="page-lead">{{ __('أنشئ الحساب ثم أعطِ الموظف بريده وكلمة المرور، ويستطيع تغيير كلمة المرور من ملفه الشخصي.') }}</p>
    </header>

    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form class="form card" method="POST" action="{{ route('users.store') }}">
        @csrf

        <div class="form-grid form-grid--2">
            <div class="field">
                <label for="name">{{ __('الاسم الكامل') }}</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" maxlength="255" autocomplete="off" required autofocus>
            </div>

            <div class="field">
                <label for="email">{{ __('البريد الإلكتروني') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="255" dir="ltr" autocomplete="off" required>
            </div>

            <div class="field">
                <label for="password">{{ __('كلمة المرور') }}</label>
                <input id="password" type="password" name="password" dir="ltr" autocomplete="new-password" required>
                <span class="hint">{{ __('8 أحرف على الأقل') }}</span>
            </div>

            <div class="field">
                <label for="password_confirmation">{{ __('تأكيد كلمة المرور') }}</label>
                <input id="password_confirmation" type="password" name="password_confirmation" dir="ltr" autocomplete="new-password" required>
            </div>

            <div class="field wide">
                <label for="role">{{ __('الدور') }}</label>
                <select id="role" name="role">
                    <option value="">{{ __('بدون دور') }}</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->name }}" @selected(old('role') === $role->name)>{{ $role->name }}</option>
                    @endforeach
                </select>
                <span class="hint">{{ __('تستطيع تعديل الأدوار والصلاحيات لاحقًا من «تعديل الصلاحيات».') }}</span>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn--secondary" href="{{ route('users.index') }}">{{ __('رجوع') }}</a>
            <button class="btn" type="submit">{{ __('إنشاء الحساب') }}</button>
        </div>
    </form>
</main>
@endsection
