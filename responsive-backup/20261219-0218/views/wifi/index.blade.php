@extends('layouts.app')

@section('title', __('الواي فاي'))

@section('content')
@php
    $blockIcon = '<path d="M4 21V5l8-3 8 3v16M9 21v-4h6v4M8 8h.01M12 8h.01M16 8h.01M8 12h.01M12 12h.01M16 12h.01"/>';
    $companyIcon = '<path d="M3 21h18M5 21V7l7-4 7 4v14M9 10h6M9 14h6M9 18h6"/>';
    $placeOf = fn ($w) => $w->isExternal()
        ? __('خارجي · للكمب كله')
        : ($w->isCompany() ? __('شركة') . ' ' . $w->company?->name : trim(($w->block?->name ?? '') . ($w->room ? ' · ' . __('غرفة') . ' ' . $w->room->room_number : ' · ' . __('بدون غرفة')), ' ·'));
@endphp

<main class="page">
    @include('wifi._tabs')

    <header class="page-head page-head--hero">
        <h1 class="page-title">{{ __('الواي فاي') }}</h1>
        <p class="page-lead">{{ __('ابحث باسم الشبكة أو رقم الغرفة أو اسم البلوك أو الشركة.') }}</p>
        @include('layouts.partials.hero-search', ['action' => route('wifi.index'), 'name' => 'q', 'value' => $search, 'placeholder' => __('مثال: 101 أو بلوك A')])
        @if ($search !== '')
            <div class="page-actions">
                <a class="btn btn--secondary btn--sm" href="{{ route('wifi.index') }}">{{ __('مسح البحث') }}</a>
            </div>
        @endif
    </header>

    @if ($search !== '')
        <section class="section">
            <div class="section-head">
                <h2 class="section-title">{{ __('النتائج') }}</h2>
                <span class="muted">{{ $results->count() }} {{ __('شبكة') }}</span>
            </div>
            <div class="room-grid">
                @forelse ($results as $wifi)
                    <article class="room-card">
                        <div class="room-card__body">
                            @include('wifi._router', ['wifi' => $wifi, 'place' => $placeOf($wifi)])
                        </div>
                    </article>
                @empty
                    <p class="empty-state">{{ __('لا توجد نتائج.') }}</p>
                @endforelse
            </div>
        </section>
    @endif

    <section class="section">
        <div class="section-head">
            <h2 class="section-title">{{ __('البلوكات') }}</h2>
            <span class="muted">{{ $blocks->count() }} {{ __('بلوك') }}</span>
        </div>
        <div class="grid grid--tiles">
            @forelse ($blocks as $item)
                <a class="tile" href="{{ auth()->user()->can('blocks.view') ? route('blocks.show', $item) : route('wifi.block', $item) }}">
                    <span class="icon-badge icon-badge--stroke tint-indigo"><svg viewBox="0 0 24 24" aria-hidden="true">{!! $blockIcon !!}</svg></span>
                    <span class="tile__title">{{ $item->name }}</span>
                    <span class="tile__text">{{ $item->rooms_count }} {{ __('غرفة') }} · {{ $item->wifis_count }} {{ __('راوتر') }}</span>
                </a>
            @empty
                <p class="empty-state">{{ __('لا توجد بلوكات بعد.') }}</p>
            @endforelse
        </div>
    </section>

    <section class="section">
        <div class="section-head">
            <h2 class="section-title">{{ __('الشركات') }}</h2>
            <span class="muted">{{ $companies->count() }} {{ __('شركة') }}</span>
        </div>
        <div class="grid grid--tiles">
            @forelse ($companies as $item)
                <a class="tile" href="{{ auth()->user()->can('companies.view') ? route('companies.show', $item) : route('wifi.company', $item) }}">
                    <span class="icon-badge icon-badge--stroke tint-pink"><svg viewBox="0 0 24 24" aria-hidden="true">{!! $companyIcon !!}</svg></span>
                    <span class="tile__title">{{ $item->name }}</span>
                    <span class="tile__text">{{ $item->routers_count }} {{ __('راوتر') }}</span>
                </a>
            @empty
                <p class="empty-state">{{ __('لا توجد شركات بعد.') }}</p>
            @endforelse
        </div>
    </section>

    <section class="section">
        <div class="section-head">
            <h2 class="section-title">{{ __('الواي فاي الخارجي') }}</h2>
            <a class="link" href="{{ route('external-wifis.index') }}">{{ __('عرض الكل') }} ›</a>
        </div>
        <div class="room-grid">
            @forelse ($outdoor as $wifi)
                <article class="room-card">
                    <div class="room-card__body">
                        @include('wifi._router', ['wifi' => $wifi])
                    </div>
                </article>
            @empty
                <p class="empty-state">{{ __('لا توجد شبكات خارجية مسجلة بعد.') }}</p>
            @endforelse
        </div>
    </section>
</main>
@endsection
