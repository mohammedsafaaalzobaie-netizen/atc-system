{{--
    قالب ملف PDF للتقارير اليومية (يُحوَّل عبر mPDF).
    هذا مستند مستقل وليس صفحة من صفحات الموقع، لذلك أنماطه داخله:
    mPDF لا يقرأ app.css ويحتاج أنماطاً بسيطة خاصة بالطباعة.
--}}
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('التقارير اليومية') }} — {{ $period }}</title>
    <style>
        @page { margin: 12mm 10mm 14mm; }
        body { font-family: dejavusans, "IBM Plex Sans Arabic", Tahoma, sans-serif; font-size: 9pt; color: #1d1d1f; direction: {{ $rtl ? 'rtl' : 'ltr' }}; }
        .head { width: 100%; border-bottom: 2px solid #0071e3; margin-bottom: 8px; }
        .head td { vertical-align: bottom; padding: 0 0 6px; }
        .title { font-size: 17pt; font-weight: bold; }
        .app { color: #6e6e73; font-size: 9pt; font-weight: normal; }
        .logo { padding-{{ $rtl ? 'left' : 'right' }}: 3mm !important; }
        @if ($printMode) .logo img { height: 34px !important; } @endif
        .meta { color: #6e6e73; font-size: 8.5pt; text-align: {{ $rtl ? 'left' : 'right' }}; }
        .filters { margin: 0 0 8px; color: #424245; font-size: 9pt; }
        .filters b { color: #1d1d1f; }
        table.reports { width: 100%; border-collapse: collapse; }
        table.reports th { background: #f2f2f7; color: #424245; font-weight: bold; font-size: 8.5pt; padding: 5px 4px; border: 1px solid #d2d2d7; text-align: {{ $rtl ? 'right' : 'left' }}; }
        table.reports td { padding: 4px; border: 1px solid #d2d2d7; vertical-align: top; text-align: {{ $rtl ? 'right' : 'left' }}; }
        table.reports tr.alt td { background: #fafafa; }
        .num { color: #86868b; text-align: center; width: 4%; }
        .day { white-space: nowrap; width: 9%; }
        .day small { color: #6e6e73; }
        .type { width: 11%; font-weight: bold; font-size: 8pt; text-align: center; }
        .client { width: 12%; }
        .emp { width: 9%; }
        .empty { text-align: center; color: #86868b; padding: 18px; }
        .note { margin-top: 8px; color: #b42318; font-size: 8.5pt; }
        @if ($printMode)
            body { margin: 0; padding: 16px; }
            .print-bar { margin-bottom: 14px; }
            .print-bar button { font: inherit; padding: 8px 18px; border: 0; border-radius: 980px; background: #0071e3; color: #fff; cursor: pointer; }
            .print-bar span { color: #6e6e73; margin-inline-start: 10px; }
            table.reports th, table.reports td, .type { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            @media print { .print-bar { display: none; } @page { size: A4 landscape; } }
        @endif
    </style>
</head>
<body>
    @if ($printMode)
        <div class="print-bar">
            <button type="button" id="print-btn">{{ __('حفظ كـ PDF / طباعة') }}</button>
            <span>{{ __('اختر "حفظ كـ PDF" من نافذة الطباعة.') }}</span>
        </div>
    @endif

    <table class="head">
        <tr>
            @if ($logoPath && is_file($logoPath))
                @php
                    $lsz = is_file($logoPath) ? (getimagesize($logoPath) ?: [1, 1]) : [1, 1];
                    $logoW = round(9 * $lsz[0] / max(1, $lsz[1]), 1);
                @endphp
                <td class="logo" style="width: {{ $logoW + 3 }}mm;"><img src="{{ ($printMode ?? false) ? \App\Support\Settings::logoUrl() : $logoPath }}" style="height: 9mm; width: {{ $logoW }}mm;"></td>
            @endif
            <td class="title">
                <div class="app">{{ $appName }}</div>
                {{ __('التقارير اليومية') }}
            </td>
            <td class="meta">
                {{ __('أُنشئ بواسطة:') }} {{ $generatedBy }}<br>
                <bdo dir="ltr">{{ $generatedAt->format('Y-m-d H:i') }}</bdo>
            </td>
        </tr>
    </table>

    <p class="filters">
        {{ __('الفترة:') }} <b>{{ $period }}</b>
        @if ($typeLabel) &nbsp;·&nbsp; {{ __('الحدث:') }} <b>{{ $typeLabel }}</b> @endif
        @if ($search !== '') &nbsp;·&nbsp; {{ __('بحث:') }} <b>{{ $search }}</b> @endif
        &nbsp;·&nbsp; {{ __('عدد التقارير:') }} <b>{{ $total }}</b>
    </p>

    <table class="reports">
        <thead>
            <tr>
                <th class="num">#</th>
                <th>{{ __('التاريخ') }}</th>
                <th>{{ __('الحدث') }}</th>
                <th>{{ __('اسم الكلاينت أو الشركة') }}</th>
                <th>{{ __('المشكلة') }}</th>
                <th>{{ __('حل المشكلة') }}</th>
                <th>{{ __('اسم الموظف') }}</th>
                <th>{{ __('الملاحظات') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($reports as $i => $report)
                @php
                    $meta = $types[$report->type] ?? null;
                    [$bg, $fg] = $colors[$meta['color'] ?? 'gray'] ?? $colors['gray'];
                @endphp
                <tr @class(['alt' => $i % 2 === 1])>
                    <td class="num">{{ $i + 1 }}</td>
                    <td class="day">{{ $report->weekday_name }}<br><small><bdo dir="ltr">{{ $report->report_date->format('Y-m-d') }}</bdo></small></td>
                    <td class="type" style="background-color: {{ $bg }}; color: {{ $fg }};"><bdo dir="ltr">{{ $meta['label'] ?? $report->type }}</bdo></td>
                    <td class="client">{{ $report->client_name ?: '—' }}</td>
                    <td>{!! nl2br(e($report->problem ?: '—')) !!}</td>
                    <td>{!! nl2br(e($report->solution ?: '—')) !!}</td>
                    <td class="emp">{{ $report->employee_name ?? '—' }}</td>
                    <td>{!! nl2br(e($report->notes ?: '—')) !!}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">{{ __('لا توجد تقارير مطابقة لهذا الفلتر.') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($total > $limit)
        <p class="note">{{ __('تم تصدير أول :count تقرير فقط. ضيّق الفلتر لتصدير الباقي.', ['count' => $limit]) }}</p>
    @endif

    @if ($printMode)
        <script>
            document.getElementById('print-btn').addEventListener('click', () => window.print());
            window.addEventListener('load', () => window.print());
        </script>
    @endif
</body>
</html>
