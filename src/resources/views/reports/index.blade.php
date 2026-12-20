@extends('layouts.app')

@section('title', __('التقارير اليومية'))

@section('content')
<main class="page page--wide">
    @if (session('success'))
        <div class="alert" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <header class="page-head">
        <h1 class="page-title">{{ __('التقارير اليومية') }}</h1>
        <p class="page-lead">{{ __('الأحداث والمشاكل وحلولها في مكان واحد.') }}</p>
    </header>

    @php
        $activeFilters = array_filter($filters, fn ($v) => $v !== null && $v !== '');
        $returnQuery = http_build_query($activeFilters);
        $now = now();
        $quick = [
            __('اليوم')      => ['year' => $now->year, 'month' => $now->month, 'day' => $now->day],
            __('هذا الشهر')  => ['year' => $now->year, 'month' => $now->month],
            __('هذه السنة')  => ['year' => $now->year],
        ];
        $isQuick = fn (array $q) => $activeFilters == $q;
    @endphp

    <form class="card report-filter" method="GET" action="{{ route('reports.index') }}" data-report-filter>
        <div class="report-filter__head">
            <h2 class="report-filter__title">{{ __('تصفية التقارير') }}</h2>
            <div class="report-filter__quick" role="group" aria-label="{{ __('اختصارات الفترة') }}">
                @foreach ($quick as $label => $params)
                    <a class="chip-link @if ($isQuick($params)) is-active @endif" href="{{ route('reports.index', $params) }}">{{ $label }}</a>
                @endforeach
                <a class="chip-link @if (! $activeFilters) is-active @endif" href="{{ route('reports.index') }}">{{ __('الكل') }}</a>
            </div>
        </div>

        <div class="report-filter__grid">
            <div>
                <label for="f-year">{{ __('السنة') }}</label>
                <select class="input" id="f-year" name="year" data-autosubmit>
                    <option value="">{{ __('كل السنوات') }}</option>
                    @foreach ($years as $year)
                        <option value="{{ $year }}" @selected($filters['year'] === $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-month">{{ __('الشهر') }}</label>
                <select class="input" id="f-month" name="month" data-autosubmit>
                    <option value="">{{ __('كل الأشهر') }}</option>
                    @foreach ($months as $num => $name)
                        <option value="{{ $num }}" @selected($filters['month'] === $num)>{{ $num }} - {{ __($name) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="f-day">{{ __('اليوم') }}</label>
                <select class="input" id="f-day" name="day" data-autosubmit>
                    <option value="">{{ __('كل الأيام') }}</option>
                    @for ($d = 1; $d <= 31; $d++)
                        <option value="{{ $d }}" @selected($filters['day'] === $d)>{{ $d }}</option>
                    @endfor
                </select>
            </div>
            <div>
                <label for="f-type">{{ __('الحدث') }}</label>
                <select class="input" id="f-type" name="type" data-autosubmit>
                    <option value="">{{ __('كل الأحداث') }}</option>
                    @foreach ($types as $key => $type)
                        <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $type['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="report-filter__search">
                <label for="f-q">{{ __('بحث') }}</label>
                <input class="input" id="f-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('اسم الكلاينت، المشكلة، الموظف...') }}" maxlength="100">
            </div>
        </div>

        <div class="report-filter__foot">
            <p class="report-filter__summary">
                {{ __('الفترة:') }} <b>{{ $period }}</b>
                <span class="report-filter__sep" aria-hidden="true">·</span>
                {{ __('عدد التقارير:') }} <b>{{ $reports->total() }}</b>
            </p>
            <div class="form-actions__group">
                <button class="btn btn--sm" type="submit">{{ __('تطبيق') }}</button>
                @if ($activeFilters)
                    <a class="btn btn--secondary btn--sm" href="{{ route('reports.index') }}">{{ __('مسح الفلتر') }}</a>
                @endif
                <a class="btn btn--tint btn--sm" href="{{ route('reports.pdf', $activeFilters) }}" @if (! $reports->total()) aria-disabled="true" tabindex="-1" @endif>
                    <svg class="btn__icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0-4.5-4.5M12 15l4.5-4.5M5 21h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    {{ __('تصدير PDF') }}
                </a>
            </div>
        </div>
    </form>

    @can('reports.create')
        <details class="card form-card" open>
            <summary>{{ __('إضافة تقرير جديد') }}</summary>
            <form class="form" method="POST" action="{{ route('reports.store') }}">
                @csrf
                <input type="hidden" name="return_query" value="{{ $returnQuery }}">
                @include('reports._fields', ['report' => null, 'idp' => 'add'])
                <div class="form-actions form-actions--split">
                    <span class="muted">{{ __('سيُسجَّل التقرير باسم:') }} {{ auth()->user()->name }}</span>
                    <button class="btn" type="submit">{{ __('إضافة') }}</button>
                </div>
            </form>
        </details>
    @endcan

    <div class="card card--flush">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('تاريخ اليوم مع اسم اليوم') }}</th>
                        <th>{{ __('اختيار الحدث') }}</th>
                        <th>{{ __('اسم الكلاينت أو الشركة') }}</th>
                        <th>{{ __('المشكلة') }}</th>
                        <th>{{ __('حل المشكلة') }}</th>
                        <th>{{ __('اسم الموظف') }}</th>
                        <th>{{ __('الملاحظات') }}</th>
                        <th>{{ __('الإجراءات') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reports as $report)
                        @php($meta = $types[$report->type] ?? null)
                        <tr class="is-data">
                            <td class="num muted">{{ $report->id }}</td>
                            <td class="when">
                                <b>{{ $report->weekday_name }}</b>
                                <bdi dir="ltr">{{ $report->report_date->format('Y-m-d') }}</bdi>
                            </td>
                            <td><span class="pill typed c-{{ $meta['color'] ?? 'gray' }}">{{ $meta['label'] ?? $report->type }}</span></td>
                            <td class="cell-wide">{{ $report->client_name ?: '—' }}</td>
                            <td class="text">{{ $report->problem ?: '—' }}</td>
                            <td class="text">{{ $report->solution ?: '—' }}</td>
                            <td class="nowrap">{{ $report->employee_name ?? '—' }}</td>
                            <td class="text">{{ $report->notes ?: '—' }}</td>
                            <td>
                                <div class="row-actions">
                                    @can('reports.edit')
                                        <button class="btn btn--tint btn--sm" type="button" data-toggle="edit-row-{{ $report->id }}">{{ __('تعديل') }}</button>
                                    @endcan
                                    @can('reports.delete')
                                        <form method="POST" action="{{ route('reports.destroy', $report) }}" onsubmit="return confirm('{{ __('هل أنت متأكد من حذف التقرير؟') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="return_query" value="{{ $returnQuery }}">
                                            <button class="btn btn--danger btn--sm" type="submit">{{ __('حذف') }}</button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>

                        @can('reports.edit')
                            <tr class="edit-row" id="edit-row-{{ $report->id }}" hidden>
                                <td colspan="9">
                                    <form class="form" method="POST" action="{{ route('reports.update', $report) }}">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="page" value="{{ $reports->currentPage() }}">
                                        <input type="hidden" name="return_query" value="{{ $returnQuery }}">
                                        @include('reports._fields', ['report' => $report, 'idp' => 'edit-' . $report->id])
                                        <div class="form-actions form-actions--split">
                                            <span class="muted">{{ __('الموظف:') }} {{ $report->employee_name ?? '—' }}</span>
                                            <button class="btn" type="submit">{{ __('حفظ') }}</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endcan
                    @empty
                        <tr>
                            <td colspan="9" class="empty">{{ $activeFilters ? __('لا توجد تقارير مطابقة لهذا الفلتر.') : __('لا توجد تقارير بعد.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($reports->hasPages())
        <nav class="pager" aria-label="{{ __('الصفحات') }}">
            @if (! $reports->onFirstPage())
                <a class="btn btn--secondary" href="{{ $reports->previousPageUrl() }}">{{ __('السابق') }}</a>
            @endif
            <span class="muted">{{ $reports->currentPage() }} {{ __('من') }} {{ $reports->lastPage() }}</span>
            @if ($reports->hasMorePages())
                <a class="btn btn--secondary" href="{{ $reports->nextPageUrl() }}">{{ __('التالي') }}</a>
            @endif
        </nav>
    @endif
</main>
@endsection

@push('scripts')
<script>
    // تاريخ اليوم حسب جهاز المستخدم في الحقول الفارغة
    const today = new Date().toLocaleDateString('en-CA');
    document.querySelectorAll('input[data-today]').forEach((input) => {
        if (!input.value) input.value = today;
    });

    // تلوين القائمة المنسدلة حسب الحدث المختار
    document.querySelectorAll('select[data-typed]').forEach((select) => {
        const paint = () => {
            const color = select.selectedOptions[0]?.dataset.color;
            [...select.classList].filter((c) => c === 'typed' || c.startsWith('c-')).forEach((c) => select.classList.remove(c));
            if (color) select.classList.add('typed', 'c-' + color);
        };
        // حقل المشكلة إلزامي لأحداث Complain و Maintenance
        const form = select.closest('form');
        const problem = form?.querySelector('[data-problem]');
        const mark = form?.querySelector('[data-problem-mark]');
        const syncProblem = () => {
            const needs = select.selectedOptions[0]?.hasAttribute('data-needs-problem') ?? false;
            if (problem) problem.required = needs;
            if (mark) mark.hidden = !needs;
        };
        select.addEventListener('change', () => { paint(); syncProblem(); });
        paint();
        syncProblem();
    });

    // تطبيق الفلتر مباشرة عند تغيير السنة أو الشهر أو اليوم أو الحدث
    document.querySelectorAll('[data-report-filter] [data-autosubmit]').forEach((select) => {
        select.addEventListener('change', () => select.form.requestSubmit());
    });

    // عدم إرسال الحقول الفارغة حتى يبقى الرابط نظيفاً
    document.querySelectorAll('[data-report-filter]').forEach((form) => {
        form.addEventListener('submit', () => {
            form.querySelectorAll('select, input').forEach((field) => {
                if (!field.value) field.disabled = true;
            });
        });
    });

    // إظهار وإخفاء صف التعديل
    document.querySelectorAll('[data-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            document.getElementById(button.dataset.toggle).toggleAttribute('hidden');
        });
    });
</script>
@endpush
