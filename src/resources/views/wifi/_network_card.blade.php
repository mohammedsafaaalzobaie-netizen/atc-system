{{-- One Wi-Fi network as a card. Needs $wifi; $context is 'block' or 'company'. --}}
<section class="card">
    <h3 class="card-title"><bdi>{{ $wifi->name }}</bdi>
        <span @class(['tag', 'tag--plain' => $wifi->type !== 'internal'])>{{ $wifi->type === 'internal' ? __('داخلية') : __('خارجية') }}</span>
    </h3>
    <dl class="kv-grid">
        <div class="kv kv--mono"><dt class="kv__label">{{ __('اسم الشبكة (SSID)') }}</dt><dd class="kv__value">{{ $wifi->name }}</dd></div>
        <div class="kv kv--mono"><dt class="kv__label">{{ __('كلمة المرور') }}</dt><dd class="kv__value">{{ $wifi->password }}</dd></div>
        @if ($context === 'company')
            <div class="kv"><dt class="kv__label">{{ __('البلوك') }}</dt><dd class="kv__value">{{ $wifi->block?->name ?? '—' }}</dd></div>
        @endif
        <div class="kv"><dt class="kv__label">{{ __('الغرفة') }}</dt><dd class="kv__value">{{ $wifi->isExternal() ? __('للكمب كله') : ($wifi->room?->room_number ?? __('بدون غرفة')) }}</dd></div>
        @if ($context === 'block')
            <div class="kv"><dt class="kv__label">{{ __('الشركة') }}</dt><dd class="kv__value">{{ $wifi->company?->name ?? __('غير محددة') }}</dd></div>
        @endif
    </dl>
    @if ($wifi->description)
        <p class="muted card-note">{{ $wifi->description }}</p>
    @endif
</section>
