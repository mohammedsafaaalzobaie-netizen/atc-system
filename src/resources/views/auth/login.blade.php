@extends('layouts.app')

@section('title', __('تسجيل الدخول'))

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
        <h1 class="page-title">{{ __('تسجيل الدخول') }}</h1>
        <p class="page-lead">{{ __('أهلًا بعودتك.') }}</p>
    </header>

    @if (session('status'))
        <div class="alert" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form class="form" method="POST" action="{{ route('login') }}">
        @csrf
        <input class="input" type="email" name="email" value="{{ old('email') }}" placeholder="{{ __('البريد الإلكتروني') }}" aria-label="{{ __('البريد الإلكتروني') }}" autocomplete="email" required autofocus>
        <input class="input" type="password" name="password" placeholder="{{ __('كلمة المرور') }}" aria-label="{{ __('كلمة المرور') }}" autocomplete="current-password" required>
        <label class="row">
            <span>{{ __('تذكرني') }}</span>
            <input class="switch" type="checkbox" name="remember" value="1">
        </label>
        <button class="btn btn--lg btn--block" type="submit">{{ __('دخول') }}</button>
    </form>

    @if (Route::has('register') && \App\Support\Registration::isOpen())
        <p class="switch-line">{{ __('ليس لديك حساب؟') }} <a href="{{ route('register') }}">{{ __('إنشاء حساب جديد') }}</a></p>
    @endif
</main>
@endsection
