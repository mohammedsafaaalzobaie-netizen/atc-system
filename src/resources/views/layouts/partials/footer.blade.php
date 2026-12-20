<footer class="site-footer">
    <div class="wrap footer-inner">
        <div class="footer-brand">
            @if ($appLogo)
                <img class="footer-brand__logo" src="{{ $appLogo }}" alt="{{ $appName }}">
            @endif
            <div class="footer-brand__text">
                @if ($appTagline)
                    <span class="footer-brand__tagline" dir="auto">{{ $appTagline }}</span>
                @endif
                <span>© {{ date('Y') }} {{ $appName }}. {{ __('جميع الحقوق محفوظة.') }}</span>
            </div>
        </div>
        <a href="#top">{{ __('العودة إلى الأعلى ↑') }}</a>
    </div>
</footer>
