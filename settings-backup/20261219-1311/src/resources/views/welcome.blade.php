@extends('layouts.app')

@section('title', __('نظام الإدارة'))

@section('content')
@php
    /** @var \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, \App\Models\Software>> $groups */

    // أيقونة ولون لكل تصنيف (التصنيفات الجديدة تأخذ الشكل الافتراضي)
    $icons = [
        'pc'      => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
        'globe'   => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
        'shield'  => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6zM9 12l2 2 4-4"/>',
        'tools'   => '<path d="M14 6a4 4 0 0 0 5 5l-8 8a2.8 2.8 0 0 1-4-4l8-8M14 6l3-3"/>',
        'zip'     => '<path d="M4 7h16v12H4zM3 4h18v3H3zM10 11h4"/>',
        'chip'    => '<rect x="7" y="7" width="10" height="10" rx="2"/><path d="M10 3v4M14 3v4M10 17v4M14 17v4M3 10h4M3 14h4M17 10h4M17 14h4"/>',
        'backup'  => '<path d="M4 12a8 8 0 1 0 2.3-5.6M4 4v4h4M12 8v4l3 2"/>',
        'play'    => '<circle cx="12" cy="12" r="9"/><path d="M10 8l6 4-6 4z"/>',
        'pen'     => '<path d="M4 20l4-1 11-11-3-3L5 16zM14 7l3 3"/>',
        'box'     => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9zM4 7.5l8 4.5 8-4.5M12 12v9"/>',
    ];
    $styles = [
        'برامج الحاسبة'   => ['icon' => 'pc',     'tint' => 'blue'],
        'برامج الإنترنت'  => ['icon' => 'globe',  'tint' => 'indigo'],
        'الحماية'         => ['icon' => 'shield', 'tint' => 'green'],
        'أدوات الصيانة'   => ['icon' => 'tools',  'tint' => 'teal'],
        'ضغط الملفات'     => ['icon' => 'zip',    'tint' => 'orange'],
        'التعريفات'       => ['icon' => 'chip',   'tint' => 'purple'],
        'النسخ الاحتياطي' => ['icon' => 'backup', 'tint' => 'teal'],
        'الوسائط'         => ['icon' => 'play',   'tint' => 'pink'],
        'برامج التصميم'   => ['icon' => 'pen',    'tint' => 'purple'],
    ];
    $default = ['icon' => 'box', 'tint' => 'gray'];
@endphp
<main class="page">
    <header class="page-head page-head--hero">
        <h1 class="page-title">{{ __('برامجك في مكان واحد.') }}</h1>
        <p class="page-lead">{{ __('نزّل برامج الحاسبة وغيرها من منصة واحدة، بنقرة واحدة.') }}</p>
        @include('layouts.partials.hero-search', ['filter' => 'downloads-empty', 'placeholder' => __('ابحث عن برنامج...')])

        @if ($groups->count() > 1)
            <nav class="subnav" aria-label="{{ __('التصنيفات') }}">
                @foreach ($groups as $category => $items)
                    <a class="subnav__link" href="#cat-{{ $loop->iteration }}">{{ __($category) }} <span class="muted">{{ $items->count() }}</span></a>
                @endforeach
            </nav>
        @endif
    </header>

    <div id="downloads">
        @forelse ($groups as $category => $items)
            @php $style = $styles[$category] ?? $default; @endphp
            <section class="section" id="cat-{{ $loop->iteration }}" data-filter-group>
                <div class="section-head">
                    <div class="section-head__title">
                        <span class="icon-badge icon-badge--stroke icon-badge--sm tint-{{ $style['tint'] }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true">{!! $icons[$style['icon']] !!}</svg>
                        </span>
                        <h2 class="section-title">{{ __($category) }}</h2>
                    </div>
                    <span class="muted">{{ $items->count() }} {{ __('برامج') }}</span>
                </div>
                <div class="app-grid">
                    @foreach ($items as $software)
                        <article class="app-card" data-filter-item="{{ $software->name }} {{ $software->short_description }} {{ __($category) }} {{ $software->platform }}">
                            <a class="app-card__link" href="{{ route('softwares.show', $software->slug) }}">
                                <div class="app-card__shot">
                                    @if ($software->icon)
                                        <img src="{{ asset('storage/' . $software->icon) }}" alt="{{ $software->name }}" loading="lazy">
                                    @else
                                        <span class="icon-badge icon-badge--stroke tint-{{ $style['tint'] }}">
                                            <svg viewBox="0 0 24 24" aria-hidden="true">{!! $icons[$style['icon']] !!}</svg>
                                        </span>
                                    @endif
                                </div>
                                <h3>{{ $software->name }}</h3>
                                <p>{{ $software->short_description }}</p>
                            </a>
                            <small>{{ __($software->platform) }}@if ($software->size){{ __('،') }} {{ $software->size }}@endif</small>
                            @if ($software->file_path || $software->download_url)
                                <a class="btn btn--sm" href="{{ route('softwares.download', $software) }}">{{ __('تنزيل') }}</a>
                            @else
                                <span class="btn btn--sm btn--muted" aria-disabled="true">{{ __('قريبًا') }}</span>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <p class="empty-state">{{ __('لا توجد برامج مضافة حالياً.') }}</p>
        @endforelse
        <p class="empty-state filter-empty" id="downloads-empty" hidden>{{ __('لا توجد نتائج مطابقة.') }}</p>
    </div>
</main>
@endsection
