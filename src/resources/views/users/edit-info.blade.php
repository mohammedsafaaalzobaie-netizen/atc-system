@extends('layouts.app')

@section('title', __('تعديل معلومات المستخدم'))

@section('content')
<main class="page page--narrow">
    <header class="page-head">
        <p class="eyebrow">{{ __('تعديل المعلومات') }}</p>
        <h1 class="page-title">{{ $user->name }}</h1>
        <p class="page-lead"><bdi dir="ltr">{{ $user->email }}</bdi></p>
    </header>

    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form class="form card" method="POST" action="{{ route('users.update', $user) }}">
        @csrf
        @method('PUT')

        <div class="form-grid form-grid--2">
            <div class="field">
                <label for="name">{{ __('الاسم الكامل') }}</label>
                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required>
            </div>

            <div class="field">
                <label for="email">{{ __('البريد الإلكتروني') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="255" dir="ltr" required>
            </div>

            <div class="field">
                <label for="password">{{ __('كلمة مرور جديدة') }}</label>
                <input id="password" type="password" name="password" dir="ltr" autocomplete="new-password">
                <span class="hint">{{ __('اتركها فارغة إذا لا تريد تغيير كلمة المرور.') }}</span>
            </div>

            <div class="field">
                <label for="password_confirmation">{{ __('تأكيد كلمة المرور الجديدة') }}</label>
                <input id="password_confirmation" type="password" name="password_confirmation" dir="ltr" autocomplete="new-password">
            </div>
        </div>

        <div class="form-actions">
            <a class="btn btn--secondary" href="{{ route('users.index') }}">{{ __('رجوع') }}</a>
            <button class="btn" type="submit">{{ __('حفظ التغييرات') }}</button>
        </div>
    </form>
</main>
@endsection
