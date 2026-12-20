@extends('layouts.app')

@section('title', __('لوحة التحكم'))

@section('content')
@php
    $user = auth()->user();
    $tiles = [
        ['can' => $user?->can('devices.view'), 'route' => 'devices.index', 'count' => $counts['devices'] ?? null, 'unit' => __('جهاز'), 'tint' => 'blue', 'title' => __('الأجهزة'), 'text' => __('مراقبة الراوترات وأجهزة الشبكة وحالتها.'), 'action' => __('فتح الأجهزة'),
         'icon' => '<path d="M4 15h16v4H4zM7 17h.01M10 17h.01M8 11a5.7 5.7 0 0 1 8 0M5.5 8.5a9.2 9.2 0 0 1 13 0"/>'],
        ['can' => $user?->can('reports.view'), 'route' => 'reports.index', 'count' => $counts['reports'] ?? null, 'unit' => __('تقرير'), 'tint' => 'orange', 'title' => __('التقارير اليومية'), 'text' => __('سجّل الأحداث والمشاكل وحلولها.'), 'action' => __('فتح التقارير'),
         'icon' => '<path d="M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6"/>'],
        ['can' => $user?->can('wifi.view'), 'route' => 'wifi.index', 'count' => $counts['wifis'] ?? null, 'unit' => __('شبكة'), 'tint' => 'green', 'title' => __('الواي فاي'), 'text' => __('شبكات البلوكات والغرف والشركات.'), 'action' => __('فتح الشبكات'),
         'icon' => '<path d="M2.5 9a14 14 0 0 1 19 0M5.5 12.5a9.5 9.5 0 0 1 13 0M8.5 16a5 5 0 0 1 7 0M12 19.5h.01"/>'],
        ['can' => $user?->can('blocks.view'), 'route' => 'blocks.index', 'count' => $counts['blocks'] ?? null, 'unit' => __('بلوك'), 'tint' => 'teal', 'title' => __('البلوكات'), 'text' => __('إدارة البلوكات والغرف وشبكاتها.'), 'action' => __('فتح البلوكات'),
         'icon' => '<path d="M4 21V5l8-3 8 3v16M9 21v-4h6v4M8 8h.01M12 8h.01M16 8h.01M8 12h.01M12 12h.01M16 12h.01"/>'],
        ['can' => $user?->can('companies.view'), 'route' => 'companies.index', 'count' => $counts['companies'] ?? null, 'unit' => __('شركة'), 'tint' => 'pink', 'title' => __('الشركات'), 'text' => __('الشركات وراوتراتها.'), 'action' => __('فتح الشركات'),
         'icon' => '<path d="M3 21h18M5 21V7l7-4 7 4v14M9 10h6M9 14h6M9 18h6"/>'],
        ['can' => $user?->can('users.view'), 'route' => 'users.index', 'count' => $counts['users'] ?? null, 'unit' => __('مستخدم'), 'tint' => 'indigo', 'title' => __('المستخدمون'), 'text' => __('ابحث عن الحسابات وعدّل صلاحياتها.'), 'action' => __('فتح المستخدمين'),
         'icon' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.6 3.4-5.5 6.5-5.5s5.7 1.9 6.5 5.5M16 4.5a3.5 3.5 0 0 1 0 7M18 14.8c1.9.7 3 2.4 3.5 5.2"/>'],
        ['can' => $user?->can('roles.view'), 'route' => 'roles.index', 'count' => $counts['roles'] ?? null, 'unit' => __('دور'), 'tint' => 'purple', 'title' => __('الأدوار'), 'text' => __('أنشئ الأدوار وحدد صلاحيات كل دور.'), 'action' => __('فتح الأدوار'),
         'icon' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6zM9 12l2 2 4-4"/>'],
        ['can' => $user?->can('softwares.view'), 'route' => 'admin.softwares.index', 'count' => $counts['softwares'] ?? null, 'unit' => __('برنامج'), 'tint' => 'gray', 'title' => __('إدارة البرامج'), 'text' => __('أضف البرامج وملفات التحميل.'), 'action' => __('فتح البرامج'),
         'icon' => '<path d="M12 3v12M7 10l5 5 5-5M4 17v3h16v-3"/>'],
    ];
@endphp

<main class="page">
    <header class="page-head page-head--hero">
        <p class="eyebrow">{{ __('لوحة التحكم') }}</p>
        <h1 class="page-title">{{ __('مرحبًا،') }} {{ $user?->name }}</h1>
        <p class="page-lead">{{ __('اختر ما تريد إدارته.') }}</p>
        @include('layouts.partials.hero-search', ['filter' => 'dashboard-empty', 'placeholder' => __('ابحث عن قسم...')])
    </header>

    @if ($deviceStatus)
        @php($tz = config('monitoring.display_timezone', 'Asia/Baghdad'))
        <section class="section" aria-labelledby="device-status-title">
            <div class="section-head">
                <h2 class="section-title" id="device-status-title">{{ __('حالة الأجهزة') }}</h2>
                <a class="link-more" href="{{ route('devices.outages') }}">{{ __('سجل التوقف') }} ›</a>
            </div>

            <div class="status-summary">
                <div class="status-stat status-stat--green">
                    <span class="status-stat__num">{{ number_format($deviceStatus['online']) }}</span>
                    <span class="status-stat__label">{{ __('متصل') }}</span>
                </div>
                <div class="status-stat status-stat--red">
                    <span class="status-stat__num">{{ number_format($deviceStatus['offline']) }}</span>
                    <span class="status-stat__label">{{ __('منقطع') }}</span>
                </div>
                <div class="status-stat status-stat--orange">
                    <span class="status-stat__num">{{ number_format($deviceStatus['warning']) }}</span>
                    <span class="status-stat__label">{{ __('تحذير') }}</span>
                </div>
                <div class="status-stat status-stat--gray">
                    <span class="status-stat__num">{{ number_format($deviceStatus['maintenance']) }}</span>
                    <span class="status-stat__label">{{ __('صيانة') }}</span>
                </div>
            </div>

            @if ($deviceStatus['total'])
                <ul class="status-list">
                    @foreach ($deviceStatus['devices'] as $device)
                        @php($up = $deviceStatus['uptime'][$device->id]['percent'] ?? null)
                        <li @class(['status-item', 'is-unmonitored' => ! $device->is_monitoring_enabled])>
                            <span class="status-dot dot-{{ $device->status_color }}" aria-hidden="true"></span>
                            <span class="status-item__body">
                                <span class="status-item__name">{{ $device->name }}</span>
                                <span class="status-item__meta">
                                    {{ $device->status_label }}
                                    @if ($device->status === 'offline' && isset($deviceStatus['openSince'][$device->id]))
                                        · {{ __('منذ') }} <bdi dir="ltr">{{ $deviceStatus['openSince'][$device->id]->timezone($tz)->format('m-d H:i') }}</bdi>
                                    @elseif (! $device->is_monitoring_enabled)
                                        · {{ __('المراقبة متوقفة') }}
                                    @elseif ($device->place_label)
                                        · {{ $device->place_label }}
                                    @endif
                                </span>
                            </span>
                            @if ($up !== null)
                                <span class="status-item__uptime" title="{{ __('نسبة التشغيل آخر 24 ساعة') }}"><bdi dir="ltr">{{ rtrim(rtrim(number_format($up, 2), '0'), '.') }}%</bdi></span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="muted">{{ __('لم تُضف أجهزة بعد.') }}</p>
            @endif
        </section>
    @endif

    <section class="section">
        <div class="section-head">
            <h2 class="section-title">{{ __('الأقسام') }}</h2>
        </div>
        <div class="grid grid--tiles">
            @foreach ($tiles as $tile)
                @continue(! $tile['can'] || ! Route::has($tile['route']))
                <a class="tile" href="{{ route($tile['route']) }}" data-filter-item="{{ $tile['title'] }} {{ $tile['text'] }}">
                    <span class="icon-badge icon-badge--stroke tint-{{ $tile['tint'] }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true">{!! $tile['icon'] !!}</svg>
                    </span>
                    <span class="tile__title">{{ $tile['title'] }}</span>
                    @isset($tile['count'])
                        <span class="tile__count">
                            <strong class="tile__count-num">{{ number_format($tile['count']) }}</strong>
                            <span class="tile__count-unit">{{ $tile['unit'] }}</span>
                        </span>
                    @endisset
                    <span class="tile__text">{{ $tile['text'] }}</span>
                </a>
            @endforeach
            <p class="empty-state" id="dashboard-empty" hidden>{{ __('لا توجد نتائج مطابقة.') }}</p>
        </div>
    </section>
</main>
@endsection
