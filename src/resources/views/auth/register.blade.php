@extends('layouts.app')

@section('title', __('إنشاء حساب جديد'))

@section('content')
<main class="page page--auth auth-card">
    <header class="page-head">
        @if ($appLogo)
            <img class="auth-logo" src="{{ $appLogo }}" alt="{{ $appName }}">
            @if ($appTagline)
                <p class="eyebrow brand-tagline">{{ $appTagline }}</p>
            @endif
        @else
            <p class="eyebrow">{{ $appName }}</p>
        @endif
        <h1 class="page-title">{{ __('إنشاء حساب') }}</h1>
        <p class="page-lead">{{ __('أدخل بياناتك للبدء.') }}</p>
        <p class="muted">{{ __('هذا أول حساب في النظام وسيكون مدير النظام (Super Admin). بعده يُغلق التسجيل وتُنشأ الحسابات من صفحة المستخدمين.') }}</p>
    </header>

    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form class="form" method="POST" action="{{ route('register') }}">
        @csrf
        <input class="input" type="text" name="name" value="{{ old('name') }}" placeholder="{{ __('الاسم الكامل') }}" aria-label="{{ __('الاسم الكامل') }}" autocomplete="name" required autofocus>
        <input class="input" type="email" name="email" value="{{ old('email') }}" placeholder="{{ __('البريد الإلكتروني') }}" aria-label="{{ __('البريد الإلكتروني') }}" autocomplete="email" required>
        <input class="input" type="password" name="password" placeholder="{{ __('كلمة المرور') }}" aria-label="{{ __('كلمة المرور') }}" autocomplete="new-password" required>
        <input class="input" type="password" name="password_confirmation" placeholder="{{ __('تأكيد كلمة المرور') }}" aria-label="{{ __('تأكيد كلمة المرور') }}" autocomplete="new-password" required>
        <button class="btn btn--lg btn--block" type="submit">{{ __('إنشاء الحساب') }}</button>
    </form>

    <p class="switch-line">{{ __('لديك حساب بالفعل؟') }} <a href="{{ route('login') }}">{{ __('تسجيل الدخول') }}</a></p>
</main>
@endsection
