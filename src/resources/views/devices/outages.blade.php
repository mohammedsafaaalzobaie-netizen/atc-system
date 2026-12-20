@extends('layouts.app')

@section('title', __('سجل التوقف'))

@section('content')
@php
    $tz = config('monitoring.display_timezone', 'Asia/Baghdad');
    $pct = fn ($v) => rtrim(rtrim(number_format($v, 2), '0'), '.') . '%';
@endphp
<main class="page page--wide">
    <header class="page-head">
        <h1 class="page-title">{{ __('سجل التوقف') }}</h1>
        <p class="page-lead">{{ __('متى انقطع كل جهاز وكم بقي منقطعاً، ونسبة التشغيل.') }}</p>
    </header>

    <div class="toolbar">
        <nav class="subnav subnav--start" aria-label="{{ __('الفترة') }}">
            @foreach ($periods as $key => $p)
                <a @class(['subnav__link', 'is-active' => $period === $key]) href="{{ route('devices.outages', ['period' => $key]) }}"
                   @if ($period === $key) aria-current="page" @endif>{{ __($p['label']) }}</a>
            @endforeach
        </nav>
        <div class="toolbar__actions">
            <a class="btn btn--secondary" href="{{ route('devices.index') }}">{{ __('الأجهزة') }}</a>
            <a class="btn" href="{{ route('devices.outages.pdf', ['period' => $period]) }}">{{ __('تصدير PDF') }}</a>
        </div>
    </div>

    <section class="section">
        <div class="section-head">
            <h2 class="section-title">{{ __('نسبة التشغيل') }}</h2>
        </div>
        <div class="card card--flush">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('الجهاز') }}</th>
                            <th>{{ __('الحالة الآن') }}</th>
                            <th>{{ __('نسبة التشغيل') }}</th>
                            <th>{{ __('مرات الانقطاع') }}</th>
                            <th>{{ __('مدة التوقف') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($devices as $device)
                            @php($s = $stats[$device->id])
                            <tr>
                                <td class="cell-wide">
                                    <span class="status-dot dot-{{ $device->status_color }}" aria-hidden="true"></span>
                                    <span class="name">{{ $device->name }}</span>
                                    @if ($device->place_label)
                                        <div class="muted">{{ $device->place_label }}</div>
                                    @endif
                                </td>
                                <td><span class="pill s-{{ $device->status_color }}">{{ $device->status_label }}</span></td>
                                <td class="num">
                                    @if ($s['percent'] !== null)
                                        <div class="uptime">
                                            <span class="uptime__bar"><span @class(['uptime__fill', 'is-low' => $s['percent'] < 99, 'is-bad' => $s['percent'] < 95]) style="width: {{ $s['percent'] }}%"></span></span>
                                            <bdi dir="ltr">{{ $pct($s['percent']) }}</bdi>
                                        </div>
                                    @else
                                        <span class="muted">{{ __('المراقبة متوقفة') }}</span>
                                    @endif
                                </td>
                                <td class="num">{{ number_format($s['count']) }}</td>
                                <td class="num">{{ $s['down'] ? \App\Models\DeviceOutage::humanDuration($s['down']) : '—' }}</td>
                                <td class="actions">
                                    @if ($s['count'])
                                        <a class="btn btn--tint btn--sm" href="{{ route('devices.outages', ['period' => $period, 'device' => $device->id]) }}#log">{{ __('التفاصيل') }}</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">{{ __('لم تُضف أجهزة بعد.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="section" id="log">
        <div class="section-head">
            <h2 class="section-title">{{ __('فترات الانقطاع') }}</h2>
            @if ($deviceId)
                <a class="link-more" href="{{ route('devices.outages', ['period' => $period]) }}#log">{{ __('كل الأجهزة') }}</a>
            @endif
        </div>
        <div class="card card--flush">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('الجهاز') }}</th>
                            <th>{{ __('انقطع') }}</th>
                            <th>{{ __('رجع') }}</th>
                            <th>{{ __('المدة') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($outages as $outage)
                            @php($start = $outage->started_at->timezone($tz))
                            <tr>
                                <td class="cell-wide"><span class="name">{{ $outage->device?->name ?? '—' }}</span></td>
                                <td class="when"><b><bdi dir="ltr">{{ $start->format('Y-m-d') }}</bdi></b><bdi dir="ltr" class="muted">{{ $start->format('H:i') }}</bdi></td>
                                <td class="when">
                                    @if ($outage->ended_at)
                                        @php($end = $outage->ended_at->timezone($tz))
                                        <b><bdi dir="ltr">{{ $end->format('Y-m-d') }}</bdi></b><bdi dir="ltr" class="muted">{{ $end->format('H:i') }}</bdi>
                                    @else
                                        <span class="pill s-red">{{ __('ما زال منقطعاً') }}</span>
                                    @endif
                                </td>
                                <td class="num">{{ $outage->duration_human }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty">{{ __('لا يوجد انقطاع في هذه الفترة.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($outages->hasPages())
            <nav class="pager" aria-label="{{ __('الصفحات') }}">
                @if (! $outages->onFirstPage())
                    <a class="btn btn--secondary" href="{{ $outages->previousPageUrl() }}#log">{{ __('السابق') }}</a>
                @endif
                <span class="muted">{{ $outages->currentPage() }} {{ __('من') }} {{ $outages->lastPage() }}</span>
                @if ($outages->hasMorePages())
                    <a class="btn btn--secondary" href="{{ $outages->nextPageUrl() }}#log">{{ __('التالي') }}</a>
                @endif
            </nav>
        @endif
    </section>
</main>
@endsection
