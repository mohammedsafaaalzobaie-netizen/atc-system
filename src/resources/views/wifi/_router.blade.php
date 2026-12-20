{{--
    One router (Wi-Fi network) as a small card: name, password (plain text, with a copy button) and notes.
    Needs $wifi. Optional: $editUrl, $deleteUrl, $place (a line such as "بلوك A · غرفة 101").
--}}
@php
    $wifiIcon = '<path d="M2.5 9a14 14 0 0 1 19 0M5.5 12.5a9.5 9.5 0 0 1 13 0M8.5 16a5 5 0 0 1 7 0M12 19.5h.01"/>';
@endphp
<div class="router">
    <div class="router__head">
        <span class="router__icon" aria-hidden="true"><svg viewBox="0 0 24 24">{!! $wifiIcon !!}</svg></span>
        <div class="router__title">
            <span class="router__label">{{ __('اسم الشبكة') }}</span>
            <bdi class="router__name" dir="ltr">{{ $wifi->name }}</bdi>
        </div>
        <button type="button" class="copy-btn" data-copy="{{ $wifi->name }}" data-done="{{ __('تم النسخ') }}" aria-label="{{ __('نسخ اسم الشبكة') }}">{{ __('نسخ') }}</button>
    </div>

    <div class="router__pw">
        <div class="router__title">
            <span class="router__label">{{ __('كلمة المرور') }}</span>
            <bdi class="router__secret" dir="ltr">{{ $wifi->password }}</bdi>
        </div>
        <button type="button" class="copy-btn" data-copy="{{ $wifi->password }}" data-done="{{ __('تم النسخ') }}" aria-label="{{ __('نسخ كلمة المرور') }}">{{ __('نسخ') }}</button>
    </div>

    <div class="router__qr" data-wifi-qr data-ssid="{{ $wifi->name }}" data-password="{{ $wifi->password }}"
         role="button" tabindex="0" title="{{ __('اضغط للتكبير') }}" aria-label="{{ __('رمز QR للاتصال بالشبكة') }}" hidden>
        <div class="router__qr-code"></div>
        <span class="router__qr-hint">{{ __('امسح الرمز بكاميرا الجوال للاتصال') }}</span>
    </div>
    <a class="btn btn--tint btn--sm qr-download qr-download--block" href="{{ route('wifi.card', $wifi) }}" download aria-label="{{ __('تنزيل بطاقة الواي فاي') }}">{{ __('تنزيل PDF') }}</a>

    @if (! empty($place) || $wifi->company)
        <div class="tags router__tags">
            @if (! empty($place)) <span class="tag tag--plain">{{ $place }}</span> @endif
            @if ($wifi->company) <span class="tag">{{ $wifi->company->name }}</span> @endif
        </div>
    @endif

    @if ($wifi->description)
        <p class="router__notes">{{ $wifi->description }}</p>
    @endif

    @if (! empty($editUrl) || ! empty($deleteUrl))
        <div class="router__actions">
            @if (! empty($editUrl))
                <a class="btn btn--tint btn--sm" href="{{ $editUrl }}">{{ __('تعديل') }}</a>
            @endif
            @if (! empty($deleteUrl))
                <form method="POST" action="{{ $deleteUrl }}" onsubmit="return confirm('{{ __('هل تريد حذف شبكة الواي فاي؟') }}')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn--danger btn--sm" type="submit">{{ __('حذف') }}</button>
                </form>
            @endif
        </div>
    @endif
</div>

@once
    @push('scripts')
        <script src="{{ asset('js/vendor/qrcode.js') }}?v={{ @filemtime(public_path('js/vendor/qrcode.js')) }}"></script>
        <script src="{{ asset('js/wifi-qr.js') }}?v={{ @filemtime(public_path('js/wifi-qr.js')) }}"></script>
    @endpush
@endonce
