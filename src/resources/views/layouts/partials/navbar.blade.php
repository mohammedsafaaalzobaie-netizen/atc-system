@php
    $links = [
        ['label' => __('الرئيسية'), 'url' => url('/'), 'active' => request()->is('/', 'home'), 'show' => true],
        ['label' => __('البرامج'), 'route' => 'softwares.index', 'match' => 'softwares.*', 'show' => true],
    ];

    if (auth()->check()) {
        $user = auth()->user();
        $wifiHome = match (true) {
            $user->can('wifi.view') => 'wifi.index',
            $user->can('blocks.view') => 'blocks.index',
            $user->can('companies.view') => 'companies.index',
            default => null,
        };
        $links = array_merge($links, [
            ['label' => __('لوحة التحكم'), 'route' => 'dashboard', 'match' => 'dashboard', 'show' => $user->can('dashboard.view')],
            ['label' => __('الأجهزة'), 'route' => 'devices.index', 'match' => 'devices.*', 'show' => $user->can('devices.view')],
            ['label' => __('التقارير اليومية'), 'route' => 'reports.index', 'match' => 'reports.*', 'show' => $user->can('reports.view')],
            // One entry for the whole Wi-Fi area; its pages have tabs (wifi/_tabs).
            ['label' => __('الواي فاي'), 'route' => $wifiHome, 'match' => ['wifi.*', 'blocks.*', 'rooms.*', 'wifis.*', 'external-wifis.*', 'companies.*', 'company-wifis.*'], 'show' => $wifiHome !== null],
            ['label' => __('المستخدمون'), 'route' => 'users.index', 'match' => 'users.*', 'show' => $user->can('users.view')],
            ['label' => __('الأدوار'), 'route' => 'roles.index', 'match' => 'roles.*', 'show' => $user->can('roles.view')],
            ['label' => __('إدارة البرامج'), 'route' => 'admin.softwares.index', 'match' => 'admin.softwares.*', 'show' => $user->can('softwares.view')],
        ]);
    }
@endphp

<header class="site-header" id="site-header">
    <span id="top"></span>
    <nav class="site-nav" aria-label="{{ __('القائمة الرئيسية') }}">
        <a class="site-brand" href="{{ url('/') }}" aria-label="{{ $appName }}">
            <span @class(['brand-mark', 'brand-mark--img' => $appLogo]) aria-hidden="true">
                @if ($appLogo)
                    <img src="{{ $appLogo }}" alt="">
                @else
                <svg viewBox="0 0 24 24"><path d="M12 3 3 8v8l9 5 9-5V8l-9-5Zm0 2.3 6.6 3.7L12 12.7 5.4 9 12 5.3ZM5 10.7l6 3.4v6.2l-6-3.4v-6.2Zm8 9.6v-6.2l6-3.4v6.2l-6 3.4Z"/></svg>
                @endif
            </span>
            <span class="site-brand__text">{{ $appName }}</span>
        </a>

        <div class="primary-nav" id="primary-nav">
            @foreach ($links as $link)
                @continue(! $link['show'])
                @if (isset($link['route']))
                    @continue(! Route::has($link['route']))
                    <a @class(['nav-link', 'active' => request()->routeIs(...(array) $link['match'])])
                       href="{{ route($link['route']) }}">{{ $link['label'] }}</a>
                @else
                    <a @class(['nav-link', 'active' => $link['active']]) href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                @endif
            @endforeach
        </div>

        <div class="nav-actions">
            @yield('bar_actions')

            @php $otherLocale = app()->getLocale() === 'ar' ? 'en' : 'ar'; @endphp
            <a class="pill-btn lang-toggle" href="{{ route('locale.switch', $otherLocale) }}" hreflang="{{ $otherLocale }}" lang="{{ $otherLocale }}"
               title="{{ __('تغيير اللغة') }}" aria-label="{{ __('تغيير اللغة') }}: {{ $otherLocale === 'en' ? 'English' : 'العربية' }}">
                <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 0a8 8 0 1 0 0 16A8 8 0 0 0 8 0Zm5.9 7.5h-2.92a12.3 12.3 0 0 0-1.03-5.2A6.52 6.52 0 0 1 13.9 7.5ZM8 14.9c-.66-.76-1.47-2.63-1.6-5.9h3.2c-.13 3.27-.94 5.14-1.6 5.9ZM6.4 7.5c.13-3.27.94-5.14 1.6-5.9.66.76 1.47 2.63 1.6 5.9H6.4Zm-.35-5.2a12.3 12.3 0 0 0-1.03 5.2H2.1a6.52 6.52 0 0 1 3.95-5.2ZM2.1 9h2.92c.07 2.07.43 3.8 1.03 5.2A6.52 6.52 0 0 1 2.1 9Zm7.85 5.2c.6-1.4.96-3.13 1.03-5.2h2.92a6.52 6.52 0 0 1-3.95 5.2Z"/></svg>
                <span class="pill-btn__text">{{ $otherLocale === 'en' ? 'EN' : 'ع' }}</span>
            </a>

            <button class="icon-btn theme-toggle" type="button" aria-label="{{ __('تبديل المظهر') }}" title="{{ __('تبديل المظهر') }}">
                <svg class="icon-moon" viewBox="0 0 16 16" aria-hidden="true"><path d="M6 .28a.77.77 0 0 1 .08.86 7.2 7.2 0 0 0-.88 3.46c0 4.02 3.28 7.28 7.32 7.28.53 0 1.04-.06 1.53-.16a.79.79 0 0 1 .81.32.73.73 0 0 1-.03.89A8.35 8.35 0 0 1 8.34 16C3.73 16 0 12.29 0 7.71 0 4.27 2.11 1.31 5.12.06A.75.75 0 0 1 6 .28Z"/></svg>
                <svg class="icon-sun" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM8 0a.5.5 0 0 1 .5.5v2a.5.5 0 0 1-1 0v-2A.5.5 0 0 1 8 0Zm0 13a.5.5 0 0 1 .5.5v2a.5.5 0 0 1-1 0v-2A.5.5 0 0 1 8 13Zm8-5a.5.5 0 0 1-.5.5h-2a.5.5 0 0 1 0-1h2a.5.5 0 0 1 .5.5ZM3 8a.5.5 0 0 1-.5.5h-2a.5.5 0 0 1 0-1h2A.5.5 0 0 1 3 8Zm10.66-5.66a.5.5 0 0 1 0 .71l-1.42 1.41a.5.5 0 1 1-.7-.7l1.41-1.42a.5.5 0 0 1 .7 0ZM4.46 11.54a.5.5 0 0 1 0 .7l-1.41 1.42a.5.5 0 0 1-.71-.71l1.41-1.41a.5.5 0 0 1 .71 0Zm9.2 2.12a.5.5 0 0 1-.7 0l-1.42-1.42a.5.5 0 0 1 .71-.7l1.41 1.41a.5.5 0 0 1 0 .71ZM4.46 4.46a.5.5 0 0 1-.7 0L2.33 3.05a.5.5 0 1 1 .71-.71l1.41 1.41a.5.5 0 0 1 0 .71Z"/></svg>
            </button>

            @auth
                @php $me = auth()->user(); @endphp
                <details class="user-menu">
                    <summary aria-label="{{ __('حسابي') }}">
                        @include('layouts.partials.avatar', ['user' => $me, 'class' => 'avatar--sm'])
                        <span class="user-menu__name nav-name">{{ $me->name }}</span>
                    </summary>
                    <div class="user-menu__panel">
                        <div class="user-menu__who">
                            @include('layouts.partials.avatar', ['user' => $me, 'class' => 'avatar--md'])
                            <div>
                                <strong>{{ $me->name }}</strong>
                                <small>{{ $me->email }}</small>
                            </div>
                        </div>
                        @if (Route::has('profile.edit'))
                            <a class="user-menu__item" href="{{ route('profile.edit') }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4.2-6 8-6s7 2 8 6"/></svg>
                                {{ __('الملف الشخصي') }}
                            </a>
                        @endif
                        @if ($me->hasRole('Super Admin') && Route::has('settings.edit'))
                            <a class="user-menu__item" href="{{ route('settings.edit') }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/></svg>
                                {{ __('الإعدادات') }}
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="user-menu__item user-menu__item--danger" type="submit">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/></svg>
                                {{ __('تسجيل الخروج') }}
                            </button>
                        </form>
                    </div>
                </details>
            @else
                @if (Route::has('login') && ! request()->routeIs('login'))
                    <a class="btn btn--secondary btn--sm" href="{{ route('login') }}">{{ __('تسجيل الدخول') }}</a>
                @endif
                @if (Route::has('register') && ! request()->routeIs('register') && \App\Support\Registration::isOpen())
                    <a class="btn btn--sm" href="{{ route('register') }}">{{ __('إنشاء حساب') }}</a>
                @endif
            @endauth

            <button class="icon-btn nav-toggle" type="button" aria-controls="primary-nav" aria-expanded="false" aria-label="{{ __('فتح القائمة') }}"
                    data-label-open="{{ __('فتح القائمة') }}" data-label-close="{{ __('إغلاق القائمة') }}">
                <span></span><span></span>
            </button>
        </div>
    </nav>
</header>
