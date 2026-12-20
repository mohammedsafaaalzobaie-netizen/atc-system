{{-- تقرير الأجهزة PDF (يُحوَّل عبر mPDF، لذلك أنماطه داخله). --}}
@php
    $al = $rtl ? 'right' : 'left';
    $pct = fn ($v) => rtrim(rtrim(number_format($v, 2), '0'), '.') . '%';
    $colors = ['green' => '#1e9e48', 'red' => '#d92d20', 'orange' => '#c46a00', 'gray' => '#6e6e73'];
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('تقرير الأجهزة') }}</title>
    <style>
        body { font-family: dejavusans, sans-serif; font-size: 9pt; color: #1d1d1f; direction: {{ $rtl ? 'rtl' : 'ltr' }}; }
        .head { width: 100%; border-bottom: 2px solid #a24fdc; margin-bottom: 10px; }
        .head td { vertical-align: middle; padding: 0 0 8px; }
        .logo { padding-{{ $rtl ? 'left' : 'right' }}: 3mm !important; }
        .app { color: #6e6e73; font-size: 9pt; }
        .title { font-size: 16pt; font-weight: bold; }
        .meta { color: #6e6e73; font-size: 8.5pt; text-align: {{ $rtl ? 'left' : 'right' }}; }
        .cards { width: 100%; border-collapse: separate; border-spacing: 5px 0; margin: 0 -5px 12px; }
        .cards td { border: 1px solid #e5e5ea; padding: 7px 8px; text-align: center; }
        .cards b { display: block; font-size: 15pt; }
        .cards span { color: #6e6e73; font-size: 8pt; }
        h2 { font-size: 11.5pt; margin: 14px 0 6px; }
        table.t { width: 100%; border-collapse: collapse; }
        table.t th { background: #f2f2f7; color: #424245; font-size: 8.5pt; padding: 5px; border: 1px solid #d2d2d7; text-align: {{ $al }}; }
        table.t td { padding: 4px 5px; border: 1px solid #d2d2d7; text-align: {{ $al }}; vertical-align: top; }
        table.t tr.alt td { background: #fafafa; }
        .c { text-align: center !important; }
        .muted { color: #86868b; }
        .ltr { direction: ltr; }
        .empty { text-align: center; color: #86868b; padding: 14px; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            @if ($logoPath && is_file($logoPath))
                @php
                    $lsz = is_file($logoPath) ? (getimagesize($logoPath) ?: [1, 1]) : [1, 1];
                    $logoW = round(9 * $lsz[0] / max(1, $lsz[1]), 1);
                @endphp
                <td class="logo" style="width: {{ $logoW + 3 }}mm;"><img src="{{ ($printMode ?? false) ? \App\Support\Settings::logoUrl() : $logoPath }}" style="height: 9mm; width: {{ $logoW }}mm;"></td>
            @endif
            <td>
                <div class="app">{{ $appName }}</div>
                <div class="title">{{ __('تقرير الأجهزة') }}</div>
            </td>
            <td class="meta">
                {{ __('الفترة:') }} {{ $periodLabel }}<br>
                {{ __('من تاريخ') }} <span class="ltr">{{ $from->timezone($tz)->format('Y-m-d H:i') }}</span> {{ __('إلى تاريخ') }} <span class="ltr">{{ $to->timezone($tz)->format('Y-m-d H:i') }}</span><br>
                {{ __('أُنشئ بواسطة:') }} {{ $generatedBy }}
            </td>
        </tr>
    </table>

    <table class="cards">
        <tr>
            <td><b style="color:#1e9e48">{{ $counts->get('online', 0) }}</b><br><span>{{ __('متصل') }}</span></td>
            <td><b style="color:#d92d20">{{ $counts->get('offline', 0) }}</b><br><span>{{ __('منقطع') }}</span></td>
            <td><b style="color:#c46a00">{{ $counts->get('warning', 0) }}</b><br><span>{{ __('تحذير') }}</span></td>
            <td><b style="color:#6e6e73">{{ $counts->get('maintenance', 0) }}</b><br><span>{{ __('صيانة') }}</span></td>
            <td><b>{{ $avgUptime !== null ? $pct($avgUptime) : '—' }}</b><br><span>{{ __('متوسط نسبة التشغيل') }}</span></td>
            <td><b>{{ $outages->count() }}</b><br><span>{{ __('مرات الانقطاع') }}</span></td>
        </tr>
    </table>

    <h2>{{ __('نسبة التشغيل لكل جهاز') }}</h2>
    <table class="t">
        <thead>
            <tr>
                <th class="c" width="4%">#</th>
                <th>{{ __('الجهاز') }}</th>
                <th>{{ __('عنوان IP') }}</th>
                <th>{{ __('المكان') }}</th>
                <th>{{ __('الحالة الآن') }}</th>
                <th class="c">{{ __('نسبة التشغيل') }}</th>
                <th class="c">{{ __('مرات الانقطاع') }}</th>
                <th>{{ __('مدة التوقف') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($devices as $i => $device)
                @php($st = $stats[$device->id])
                <tr @class(['alt' => $i % 2])>
                    <td class="c muted">{{ $i + 1 }}</td>
                    <td><b>{{ $device->name }}</b></td>
                    <td class="ltr">{{ $device->ip_address }}</td>
                    <td>{{ $device->place_label ?? ($device->location ?: '—') }}</td>
                    <td style="color: {{ $colors[$device->status_color] ?? '#1d1d1f' }}; font-weight: bold;">{{ $device->status_label }}</td>
                    <td class="c">{!! $st['percent'] !== null ? '<b>' . e($pct($st['percent'])) . '</b>' : '<span class="muted">' . e(__('المراقبة متوقفة')) . '</span>' !!}</td>
                    <td class="c">{{ $st['count'] }}</td>
                    <td>{{ $st['down'] ? \App\Models\DeviceOutage::humanDuration($st['down']) : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">{{ __('لم تُضف أجهزة بعد.') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>{{ __('فترات الانقطاع') }}</h2>
    <table class="t">
        <thead>
            <tr>
                <th class="c" width="4%">#</th>
                <th>{{ __('الجهاز') }}</th>
                <th>{{ __('انقطع') }}</th>
                <th>{{ __('رجع') }}</th>
                <th>{{ __('المدة') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($outages as $i => $outage)
                <tr @class(['alt' => $i % 2])>
                    <td class="c muted">{{ $i + 1 }}</td>
                    <td><b>{{ $outage->device?->name ?? '—' }}</b></td>
                    <td class="ltr">{{ $outage->started_at->timezone($tz)->format('Y-m-d H:i') }}</td>
                    <td class="ltr">{!! $outage->ended_at ? e($outage->ended_at->timezone($tz)->format('Y-m-d H:i')) : '<span style="color:#d92d20">' . e(__('ما زال منقطعاً')) . '</span>' !!}</td>
                    <td>{{ $outage->duration_human }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">{{ __('لا يوجد انقطاع في هذه الفترة.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
