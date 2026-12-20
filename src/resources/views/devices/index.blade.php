@extends('layouts.app')

@section('title', __('الأجهزة'))

@section('content')
<main class="page page--wide">
    @if (session('success'))
        <div class="alert" role="status">{{ session('success') }}</div>
    @endif

    <header class="page-head">
        <h1 class="page-title">{{ __('الأجهزة') }}</h1>
        <p class="page-lead">{{ __('إدارة أجهزة الشبكة المراقَبة وإعداداتها.') }}</p>
    </header>

    <div class="toolbar">
        <form class="toolbar__search" method="GET" action="{{ route('devices.index') }}">
            <input class="input input--pill" type="search" name="q" value="{{ $term }}" placeholder="{{ __('ابحث بالاسم أو IP أو الموقع') }}" aria-label="{{ __('بحث') }}">
            <button class="btn btn--secondary" type="submit">{{ __('بحث') }}</button>
        </form>
        <div class="toolbar__actions">
            <a class="btn btn--secondary" href="{{ route('devices.outages') }}">{{ __('سجل التوقف') }}</a>
            @can('devices.create')
                <a class="btn" href="{{ route('devices.create') }}">＋ {{ __('إضافة جهاز') }}</a>
            @endcan
        </div>
    </div>

    @php
        $tz = config('monitoring.display_timezone', 'Asia/Baghdad');
        $cpuLimit = config('monitoring.thresholds.cpu', 90);
        $memLimit = config('monitoring.thresholds.memory', 90);
    @endphp

    <div class="card card--flush">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('الجهاز') }}</th>
                        <th>{{ __('الحالة') }}</th>
                        <th>{{ __('النوع / البروتوكول') }}</th>
                        <th>{{ __('عنوان IP') }}</th>
                        <th>{{ __('الموقع') }}</th>
                        <th>Ping</th>
                        <th>CPU</th>
                        <th>{{ __('الذاكرة') }}</th>
                        <th>{{ __('تنزيل / رفع') }}</th>
                        <th>{{ __('مدة التشغيل') }}</th>
                        <th>{{ __('آخر فحص') }}</th>
                        <th>{{ __('الإجراءات') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($devices as $device)
                        <tr>
                            <td class="cell-wide">
                                <span class="name">{{ $device->name }}</span>
                                @unless ($device->is_monitoring_enabled)
                                    <div class="muted">{{ __('المراقبة متوقفة') }}</div>
                                @endunless
                            </td>
                            <td><span class="pill s-{{ $device->status_color }}">{{ $device->status_label }}</span></td>
                            <td>
                                <div class="cell-stack">
                                    <span class="tag tag--plain">{{ $device->category_label }}</span>
                                    <span class="tag">{{ $device->protocol_label }}</span>
                                </div>
                            </td>
                            <td class="num"><bdi dir="ltr">{{ $device->ip_address }}</bdi></td>
                            <td class="cell-wide">
                                @if ($device->place_label)
                                    <span class="tag tag--plain">{{ $device->place_label }}</span>
                                @endif
                                @if ($device->location)
                                    <div class="muted">{{ $device->location }}</div>
                                @elseif (! $device->place_label)
                                    —
                                @endif
                            </td>
                            <td class="num"><bdi dir="ltr">{{ $device->last_ping_ms !== null ? $device->last_ping_ms . ' ms' : '—' }}</bdi></td>
                            <td @class(['num', 'hot' => $device->cpu_usage !== null && $device->cpu_usage >= $cpuLimit])>{{ $device->cpu_usage !== null ? $device->cpu_usage . '%' : '—' }}</td>
                            <td @class(['num', 'hot' => $device->memory_usage !== null && $device->memory_usage >= $memLimit])>{{ $device->memory_usage !== null ? $device->memory_usage . '%' : '—' }}</td>
                            <td class="num">
                                <div class="cell-stack">
                                    <bdi dir="ltr">↓ {{ $device->rx_formatted }}</bdi>
                                    <bdi dir="ltr" class="muted">↑ {{ $device->tx_formatted }}</bdi>
                                </div>
                            </td>
                            <td class="cell-mid">{{ $device->uptime_human }}</td>
                            <td class="num">
                                @if ($device->last_polled_at)
                                    @php($polled = $device->last_polled_at->timezone($tz))
                                    <div class="cell-stack">
                                        <bdi dir="ltr">{{ $polled->format('Y-m-d') }}</bdi>
                                        <bdi dir="ltr" class="muted">{{ $polled->format('H:i') }}</bdi>
                                    </div>
                                @else
                                    <span class="muted">{{ __('لم يُفحص بعد') }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="row-actions">
                                    @can('devices.edit')
                                        <a class="btn btn--tint btn--sm" href="{{ route('devices.edit', $device) }}">{{ __('تعديل') }}</a>
                                    @endcan
                                    @can('devices.delete')
                                        <form method="POST" action="{{ route('devices.destroy', $device) }}" onsubmit="return confirm('{{ __('هل أنت متأكد من حذف هذا الجهاز؟') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn--danger btn--sm" type="submit">{{ __('حذف') }}</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="empty">{{ $term !== '' ? __('لا توجد نتائج مطابقة.') : __('لم تُضف أجهزة بعد.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($devices->hasPages())
        <nav class="pager" aria-label="{{ __('الصفحات') }}">
            @if (! $devices->onFirstPage())
                <a class="btn btn--secondary" href="{{ $devices->previousPageUrl() }}">{{ __('السابق') }}</a>
            @endif
            <span class="muted">{{ $devices->currentPage() }} {{ __('من') }} {{ $devices->lastPage() }}</span>
            @if ($devices->hasMorePages())
                <a class="btn btn--secondary" href="{{ $devices->nextPageUrl() }}">{{ __('التالي') }}</a>
            @endif
        </nav>
    @endif
</main>
@endsection
