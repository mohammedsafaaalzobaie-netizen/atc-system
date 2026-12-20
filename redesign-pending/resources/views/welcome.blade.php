@extends('layouts.app')

@section('title', __('نظام الإدارة'))

@section('content')
@php
    /*
     | قائمة البرامج: عدّل هنا فقط.
     | ضع ملف كل برنامج في public/downloads بنفس الاسم المكتوب في file.
     */
    $icons = [
        'globe'  => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
        'camera' => '<path d="M4 8h4l2-3h4l2 3h4v11H4z"/><circle cx="12" cy="13" r="3"/>',
        'music'  => '<path d="M9 18V5l10-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="16" cy="16" r="3"/>',
        'note'   => '<path d="M5 4h14v11l-5 5H5zM14 20v-5h5M8 9h8M8 12h5"/>',
        'calc'   => '<rect x="5" y="3" width="14" height="18" rx="3"/><path d="M8 7h8M8 12h.01M12 12h.01M16 12h.01M8 16h.01M12 16h.01M16 16h.01"/>',
        'tools'  => '<path d="M14 6a4 4 0 0 0 5 5l-8 8a2.8 2.8 0 0 1-4-4l8-8M14 6l3-3"/>',
        'zip'    => '<path d="M4 7h16v12H4zM3 4h18v3H3zM10 11h4"/>',
        'play'   => '<circle cx="12" cy="12" r="9"/><path d="M10 8l6 4-6 4z"/>',
        'doc'    => '<path d="M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6zM9 12l2 2 4-4"/>',
    ];

    $programs = [
        __('برامج الحاسبة') => [
            ['name' => __('أدوات الصيانة'), 'text' => __('فحص الحاسبة وتنظيفها وتسريعها.'), 'file' => 'maintenance.zip', 'os' => 'Windows', 'icon' => 'tools', 'colors' => ['#5ac8fa', '#0071e3']],
            ['name' => __('ضغط الملفات'), 'text' => __('ضغط الملفات وفك ضغطها بسهولة.'), 'file' => 'archiver.exe', 'os' => 'Windows', 'icon' => 'zip', 'colors' => ['#ffcc00', '#ff9500']],
            ['name' => __('الحماية'), 'text' => __('حماية جهازك وملفاتك المهمة.'), 'file' => 'security.exe', 'os' => 'Windows', 'icon' => 'shield', 'colors' => ['#63e68b', '#248a3d']],
            ['name' => __('التعريفات'), 'text' => __('تثبيت تعريفات الأجهزة.'), 'file' => 'drivers.exe', 'os' => 'Windows', 'icon' => 'tools', 'colors' => ['#64d2ff', '#5856d6']],
            ['name' => __('النسخ الاحتياطي'), 'text' => __('حفظ نسخة من ملفاتك.'), 'file' => 'backup.exe', 'os' => 'Windows', 'icon' => 'doc', 'colors' => ['#34c759', '#007d8a']],
            ['name' => __('متصفح الإنترنت'), 'text' => __('تصفح سريع وبسيط.'), 'file' => 'browser.exe', 'os' => 'Windows', 'icon' => 'globe', 'colors' => ['#32ade6', '#0040dd']],
        ],
        __('برامج أخرى') => [
            ['name' => __('الآلة الحاسبة'), 'text' => __('حسابات يومية وعلمية.'), 'file' => 'calculator.exe', 'os' => 'Windows', 'icon' => 'calc', 'colors' => ['#8e8e93', '#1d1d1f']],
            ['name' => __('مشغل الوسائط'), 'text' => __('تشغيل الفيديو والصوت.'), 'file' => 'player.exe', 'os' => 'Windows', 'icon' => 'play', 'colors' => ['#ff6482', '#af52de']],
            ['name' => __('قارئ المستندات'), 'text' => __('قراءة ملفات PDF والمستندات.'), 'file' => 'reader.exe', 'os' => 'Windows', 'icon' => 'doc', 'colors' => ['#ff8a65', '#d70015']],
            ['name' => __('محرر الصور'), 'text' => __('تعديل الصور وقصّها.'), 'file' => 'photos.exe', 'os' => 'Windows', 'icon' => 'camera', 'colors' => ['#ff9f0a', '#ff375f']],
            ['name' => __('الموسيقى'), 'text' => __('تنظيم الأغاني وتشغيلها.'), 'file' => 'music.exe', 'os' => 'Windows', 'icon' => 'music', 'colors' => ['#ff2d55', '#bf5af2']],
            ['name' => __('الملاحظات'), 'text' => __('تدوين أفكارك بسرعة.'), 'file' => 'notes.exe', 'os' => 'Windows', 'icon' => 'note', 'colors' => ['#ffd60a', '#ff9500']],
        ],
    ];
@endphp
<main class="page">
    <header class="page-head page-head--hero">
        <h1 class="page-title">{{ __('برامجك في مكان واحد.') }}</h1>
        <p class="page-lead">{{ __('نزّل برامج الحاسبة وغيرها من منصة واحدة، بنقرة واحدة.') }}</p>
        @include('layouts.partials.hero-search', ['filter' => 'downloads-empty', 'placeholder' => __('ابحث عن برنامج...')])
        <div class="page-actions">
            @if (Route::has('softwares.index'))
                <a class="btn btn--ghost" href="{{ route('softwares.index') }}">{{ __('كل البرامج') }} ›</a>
            @endif
        </div>
    </header>

    <div id="downloads">
        @foreach ($programs as $category => $items)
            <section class="section" data-filter-group>
                <div class="section-head">
                    <h2 class="section-title">{{ $category }}</h2>
                    <span class="muted">{{ count($items) }} {{ __('برامج') }}</span>
                </div>
                <div class="app-grid">
                    @foreach ($items as $app)
                        @php
                            $path = public_path('downloads/' . $app['file']);
                            $image = 'images/programs/' . pathinfo($app['file'], PATHINFO_FILENAME) . '.png';
                        @endphp
                        <article class="app-card" data-filter-item="{{ $app['name'] }} {{ $app['text'] }}">
                            <div class="app-card__shot">
                                @if (is_file(public_path($image)))
                                    <img src="{{ asset($image) }}" alt="{{ $app['name'] }}" loading="lazy">
                                @else
                                    <span class="icon-badge icon-badge--stroke" style="--ta: {{ $app['colors'][0] }}; --tb: {{ $app['colors'][1] }}">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">{!! $icons[$app['icon']] !!}</svg>
                                    </span>
                                @endif
                            </div>
                            <h3>{{ $app['name'] }}</h3>
                            <p>{{ $app['text'] }}</p>
                            @if (is_file($path))
                                <small>{{ $app['os'] }}{{ __('،') }} {{ \Illuminate\Support\Number::fileSize(filesize($path), precision: 1) }}</small>
                                <a class="btn btn--sm" href="{{ asset('downloads/' . $app['file']) }}" download>{{ __('تنزيل') }}</a>
                            @else
                                <small>{{ $app['os'] }}</small>
                                <span class="btn btn--sm btn--muted" aria-disabled="true">{{ __('قريبًا') }}</span>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
        <p class="empty-state filter-empty" id="downloads-empty" hidden>{{ __('لا توجد نتائج مطابقة.') }}</p>
    </div>
</main>
@endsection
