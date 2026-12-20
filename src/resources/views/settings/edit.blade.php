@extends('layouts.app')

@section('title', __('الإعدادات'))

@section('content')
<main class="page">
    <header class="page-head">
        <p class="eyebrow">{{ __('الإدارة') }}</p>
        <h1 class="page-title">{{ __('الإعدادات') }}</h1>
        <p class="page-lead">{{ __('اسم التطبيق واللوكو، وتنبيهات الأجهزة، وإعداد إرسال البريد.') }}</p>
    </header>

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

    <form class="form" method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        {{-- الهوية --}}
        <section class="card form-card">
            <h3>{{ __('اسم التطبيق واللوكو') }}</h3>
            <div class="form-grid">
                <div>
                    <label for="app_name">{{ __('اسم التطبيق') }}</label>
                    <input class="input" id="app_name" type="text" name="app_name" value="{{ old('app_name', $s['app_name']) }}" maxlength="60" placeholder="{{ __('نظام الإدارة') }}">
                    <span class="hint">{{ __('يظهر في أعلى الصفحات وعنوان المتصفح وملفات PDF والإيميلات. اتركه فارغاً للاسم الافتراضي.') }}</span>
                </div>
                <div>
                    <label for="tagline">{{ __('العبارة التعريفية') }}</label>
                    <input class="input" id="tagline" type="text" name="tagline" value="{{ old('tagline', $s['tagline']) }}" maxlength="120" placeholder="Advanced Technology for Communications">
                    <span class="hint">{{ __('تظهر تحت اللوكو في صفحة الدخول وفي أسفل كل صفحة.') }}</span>
                </div>
                <div>
                    <label for="logo">{{ __('اللوكو') }}</label>
                    <div class="logo-field">
                        <span class="logo-preview" aria-hidden="true">
                            @if ($s['logo_url'])
                                <img src="{{ $s['logo_url'] }}" alt="">
                            @else
                                <svg viewBox="0 0 24 24"><path d="M12 3 3 8v8l9 5 9-5V8l-9-5Zm0 2.3 6.6 3.7L12 12.7 5.4 9 12 5.3ZM5 10.7l6 3.4v6.2l-6-3.4v-6.2Zm8 9.6v-6.2l6-3.4v6.2l-6 3.4Z"/></svg>
                            @endif
                        </span>
                        <input class="input" id="logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp">
                    </div>
                    <span class="hint">{{ __('PNG أو JPG أو WEBP، مربّع يفضَّل، الحد الأقصى 2MB.') }}</span>
                    @if ($s['logo_url'])
                        <label class="check"><input type="checkbox" name="remove_logo" value="1"> {{ __('حذف اللوكو والرجوع للشكل الافتراضي') }}</label>
                    @endif
                </div>
            </div>
        </section>

        {{-- التنبيهات --}}
        <section class="card form-card">
            <h3>{{ __('تنبيهات الأجهزة') }}</h3>
            <label class="row">
                <span>{{ __('إرسال تنبيه عند انقطاع جهاز أو رجوعه') }}</span>
                <input class="switch" type="checkbox" name="alerts_enabled" value="1" @checked(old('alerts_enabled', $s['alerts_enabled']))>
            </label>
            <div class="form-grid">
                <div class="form-grid__full">
                    <label for="alert_emails">{{ __('إيميلات التنبيهات') }}</label>
                    <textarea class="input" id="alert_emails" name="alert_emails" rows="3" dir="ltr" placeholder="noc@example.com">{{ old('alert_emails', $s['alert_emails']) }}</textarea>
                    <span class="hint">{{ __('إيميل في كل سطر، أو افصل بينها بفاصلة.') }}</span>
                </div>
            </div>

            <details class="sub-details">
                <summary>{{ __('Telegram (اختياري)') }}</summary>
                <div class="form-grid">
                    <div>
                        <label for="telegram_bot_token">{{ __('توكن البوت') }}</label>
                        <input class="input" id="telegram_bot_token" type="password" name="telegram_bot_token" dir="ltr" autocomplete="off"
                               placeholder="{{ $s['has_telegram_token'] ? __('محفوظ — اتركه فارغاً لإبقائه') : '123456:ABC...' }}">
                        @if ($s['has_telegram_token'])
                            <label class="check"><input type="checkbox" name="clear_telegram_bot_token" value="1"> {{ __('حذف التوكن المحفوظ') }}</label>
                        @endif
                    </div>
                    <div>
                        <label for="telegram_chat_id">Chat ID</label>
                        <input class="input" id="telegram_chat_id" type="text" name="telegram_chat_id" dir="ltr" value="{{ old('telegram_chat_id', $s['telegram_chat_id']) }}" placeholder="-1001234567890">
                    </div>
                </div>
            </details>
        </section>

        {{-- البريد الصادر --}}
        <section class="card form-card">
            <h3>{{ __('إرسال البريد (SMTP)') }}</h3>
            <p class="hint">{{ __('حساب البريد الذي تُرسل منه التنبيهات. لـ Gmail استخدم smtp.gmail.com والمنفذ 587 و«كلمة مرور التطبيقات» بدل كلمة المرور العادية.') }}</p>
            <div class="form-grid">
                <div>
                    <label for="mail_host">{{ __('سيرفر SMTP') }}</label>
                    <input class="input" id="mail_host" type="text" name="mail_host" dir="ltr" value="{{ old('mail_host', $s['mail_host']) }}" placeholder="smtp.gmail.com">
                </div>
                <div>
                    <label for="mail_port">{{ __('المنفذ') }}</label>
                    <input class="input" id="mail_port" type="number" name="mail_port" dir="ltr" value="{{ old('mail_port', $s['mail_port']) }}" min="1" max="65535">
                </div>
                <div>
                    <label for="mail_encryption">{{ __('التشفير') }}</label>
                    <select class="input" id="mail_encryption" name="mail_encryption">
                        @foreach (['tls' => 'TLS (587)', 'ssl' => 'SSL (465)', 'none' => __('بدون')] as $key => $label)
                            <option value="{{ $key }}" @selected(old('mail_encryption', $s['mail_encryption']) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="mail_username">{{ __('اسم المستخدم') }}</label>
                    <input class="input" id="mail_username" type="text" name="mail_username" dir="ltr" autocomplete="off" value="{{ old('mail_username', $s['mail_username']) }}">
                </div>
                <div>
                    <label for="mail_password">{{ __('كلمة المرور') }}</label>
                    <input class="input" id="mail_password" type="password" name="mail_password" dir="ltr" autocomplete="new-password"
                           placeholder="{{ $s['has_mail_password'] ? __('محفوظة — اتركها فارغة لإبقائها') : '' }}">
                    @if ($s['has_mail_password'])
                        <label class="check"><input type="checkbox" name="clear_mail_password" value="1"> {{ __('حذف كلمة المرور المحفوظة') }}</label>
                    @endif
                </div>
                <div>
                    <label for="mail_from_address">{{ __('إيميل المرسِل') }}</label>
                    <input class="input" id="mail_from_address" type="email" name="mail_from_address" dir="ltr" value="{{ old('mail_from_address', $s['mail_from_address']) }}">
                    <span class="hint">{{ __('اتركه فارغاً لاستخدام اسم المستخدم.') }}</span>
                </div>
            </div>
        </section>

        <div class="form-actions">
            <button class="btn" type="submit">{{ __('حفظ الإعدادات') }}</button>
        </div>
    </form>

    <form class="test-alert" method="POST" action="{{ route('settings.test-alert') }}">
        @csrf
        <button class="btn btn--secondary" type="submit">{{ __('إرسال تنبيه تجريبي') }}</button>
        <span class="hint">{{ __('احفظ الإعدادات أولاً، ثم جرّب الإرسال.') }}</span>
    </form>
</main>
@endsection
