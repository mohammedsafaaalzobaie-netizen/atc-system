@extends('layouts.app')

@section('title', __('إضافة غرفة'))

@section('content')
@php $backUrl = $room->block_id ? route('blocks.show', $room->block_id) : route('blocks.index'); @endphp
<main class="page page--narrow">
    <header class="page-head">
        <h1 class="page-title">{{ __('إضافة غرفة جديدة') }}</h1>
        <p class="page-lead">{{ __('اختر البلوك وأدخل رقم الغرفة.') }}</p>
    </header>

    @if ($blocks->isEmpty())
        <div class="card empty-state">
            <p>{{ __('أضف بلوكاً أولاً، ثم أضف غرفه.') }}</p>
            @can('blocks.create')
                <a class="btn" href="{{ route('blocks.create') }}">＋ {{ __('إضافة بلوك') }}</a>
            @endcan
        </div>
    @else
        <form class="form card" method="POST" action="{{ route('rooms.store') }}">
            @csrf
            @include('rooms._form')

            {{-- The room's router, saved together with the room (optional). --}}
            <fieldset class="router-fieldset">
                <legend>{{ __('راوتر الغرفة') }} <span class="muted">({{ __('اختياري') }})</span></legend>
                <div class="form-grid form-grid--2">
                    <div class="field">
                        <label for="wifi_name">{{ __('اسم الشبكة (SSID)') }}</label>
                        <input id="wifi_name" type="text" name="wifi_name" value="{{ old('wifi_name') }}" dir="ltr" maxlength="255">
                        @error('wifi_name') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="wifi_password">{{ __('كلمة المرور') }}</label>
                        <input id="wifi_password" type="text" name="wifi_password" value="{{ old('wifi_password') }}" dir="ltr" autocomplete="off" maxlength="255">
                        @error('wifi_password') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field wide">
                        <label for="wifi_description">{{ __('ملاحظات الراوتر') }}</label>
                        <textarea id="wifi_description" name="wifi_description" rows="2" maxlength="5000">{{ old('wifi_description') }}</textarea>
                    </div>
                </div>
                <p class="hint">{{ __('اتركها فارغة إن لم يكن في الغرفة راوتر. يمكنك إضافة راوتر آخر لاحقاً من صفحة البلوك.') }}</p>
            </fieldset>

            <div class="form-actions">
                <a class="btn btn--secondary" href="{{ $backUrl }}">{{ __('رجوع') }}</a>
                <button class="btn" type="submit">{{ __('حفظ الغرفة') }}</button>
            </div>
        </form>
    @endif
</main>
@endsection
