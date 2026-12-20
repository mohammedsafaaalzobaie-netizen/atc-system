@extends('layouts.app')

@section('title', __('الملف الشخصي'))

@section('content')
<main class="page">
    <header class="page-head">
        <p class="eyebrow">{{ __('حسابي') }}</p>
        <h1 class="page-title">{{ __('الملف الشخصي') }}</h1>
        <p class="page-lead">{{ __('عدّل اسمك وبريدك وصورتك الشخصية وكلمة المرور.') }}</p>
    </header>

    @if (session('success'))
        <div class="alert" role="status">{{ session('success') }}</div>
    @endif

    <div class="profile-layout">
        {{-- Photo card --}}
        <aside class="card profile-card">
            <div class="avatar-preview">
                <span class="avatar avatar--xl" id="avatarPreview" aria-hidden="true">
                    @if ($user->avatar_url)
                        <img src="{{ $user->avatar_url }}" alt="">
                    @else
                        <span>{{ $user->initials }}</span>
                    @endif
                </span>
            </div>
            <h2>{{ $user->name }}</h2>
            <p class="muted">{{ $user->email }}</p>
            @if ($user->roles->isNotEmpty())
                <div class="tags">
                    @foreach ($user->roles as $role)
                        <span class="tag">{{ $role->name }}</span>
                    @endforeach
                </div>
            @endif

            <div class="avatar-upload">
                <div class="avatar-upload__actions">
                    <label class="btn btn--sm" for="avatar">{{ $user->avatar_path ? __('تغيير الصورة') : __('رفع صورة') }}</label>
                    @if ($user->avatar_path)
                        <form method="POST" action="{{ route('profile.avatar.destroy') }}" onsubmit="return confirm('{{ __('هل تريد حذف الصورة الشخصية؟') }}')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn--danger btn--sm" type="submit">{{ __('حذف الصورة') }}</button>
                        </form>
                    @endif
                </div>
                <span class="hint" id="avatarHint">{{ __('JPG أو PNG أو WEBP — الحد الأقصى 4MB.') }}</span>
                @error('avatar') <span class="error-text">{{ $message }}</span> @enderror
            </div>
        </aside>

        <div class="profile-stack">
            {{-- Account details (the photo input belongs to this form) --}}
            <form class="card form" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <h2 class="card-title">{{ __('بيانات الحساب') }}</h2>
                <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" hidden>

                <div class="form-grid form-grid--2">
                    <div class="field">
                        <label for="name">{{ __('الاسم') }}</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required autocomplete="name">
                        @error('name') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="email">{{ __('البريد الإلكتروني') }}</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="email" dir="ltr">
                        @error('email') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <p class="hint" id="avatarPending" hidden>{{ __('اخترت صورة جديدة. اضغط "حفظ التغييرات" لرفعها.') }}</p>

                <div class="form-actions">
                    <button class="btn" type="submit">{{ __('حفظ التغييرات') }}</button>
                </div>
            </form>

            {{-- Password --}}
            <form class="card form" method="POST" action="{{ route('profile.password') }}">
                @csrf
                @method('PUT')
                <h2 class="card-title">{{ __('تغيير كلمة المرور') }}</h2>

                <div class="form-grid">
                    <div class="field">
                        <label for="current_password">{{ __('كلمة المرور الحالية') }}</label>
                        <input id="current_password" type="password" name="current_password" required autocomplete="current-password">
                        @error('current_password', 'password') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="password">{{ __('كلمة المرور الجديدة') }}</label>
                        <input id="password" type="password" name="password" required autocomplete="new-password" minlength="8">
                        @error('password', 'password') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="password_confirmation">{{ __('تأكيد كلمة المرور') }}</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                    </div>
                </div>

                <div class="form-actions">
                    <button class="btn" type="submit">{{ __('تغيير كلمة المرور') }}</button>
                </div>
            </form>
        </div>
    </div>
</main>
<dialog class="cropper" data-avatar-cropper data-for="avatar" data-error-text="{{ __('تعذّر قراءة الصورة. جرّب صورة أخرى.') }}" aria-labelledby="cropperTitle">
    <div class="cropper__panel">
        <h2 class="cropper__title" id="cropperTitle">{{ __('ضبط الصورة') }}</h2>
        <p class="hint">{{ __('اسحب الصورة لتحريكها، وكبّرها بإصبعين أو بالشريط.') }}</p>
        <div class="cropper__stage" data-crop-stage tabindex="0" aria-label="{{ __('ضبط الصورة') }}">
            <canvas></canvas>
        </div>
        <div class="cropper__tools">
            <label class="cropper__zoom">
                <span>{{ __('تكبير') }}</span>
                <input type="range" min="1" max="5" step="0.01" value="1" data-crop-zoom>
            </label>
            <div class="cropper__tool-btns">
                <button class="btn btn--secondary btn--sm" type="button" data-crop-rotate>{{ __('تدوير') }}</button>
                <button class="btn btn--ghost btn--sm" type="button" data-crop-reset>{{ __('إعادة ضبط') }}</button>
            </div>
        </div>
        <div class="cropper__actions">
            <button class="btn btn--secondary" type="button" data-crop-cancel>{{ __('إلغاء') }}</button>
            <button class="btn" type="button" data-crop-save>{{ __('حفظ الصورة') }}</button>
        </div>
    </div>
</dialog>
@endsection

@push('scripts')
<script src="{{ asset('js/avatar-cropper.js') }}?v={{ @filemtime(public_path('js/avatar-cropper.js')) }}"></script>
@endpush
