@extends('layouts.app')

@section('title', $company->name)

@section('content')
@php
    $canEdit = auth()->user()->can('companies.edit');
    $canDelete = auth()->user()->can('companies.delete');
@endphp
<main class="page page--wide">
    @include('wifi._tabs')

    @if (session('success'))
        <div class="alert" role="status">{{ session('success') }}</div>
    @endif

    <header class="page-head">
        <p class="eyebrow">{{ __('الشركات') }}</p>
        <h1 class="page-title">{{ $company->name }}</h1>
        <p class="page-lead">{{ $company->description ?: __('راوترات الشركة: اسم الشبكة وكلمة المرور.') }}</p>
        <div class="page-actions">
            @can('companies.create')
                <a class="btn" href="{{ route('company-wifis.create', ['company_id' => $company->id]) }}">＋ {{ __('إضافة راوتر') }}</a>
            @endcan
            @if ($company->phone)
                <a class="btn btn--secondary" href="tel:{{ preg_replace('/[^0-9+]/', '', $company->phone) }}"><bdi dir="ltr">{{ $company->phone }}</bdi></a>
            @endif
            @can('companies.edit')
                <a class="btn btn--secondary" href="{{ route('companies.edit', $company) }}">{{ __('تعديل الشركة') }}</a>
            @endcan
        </div>
    </header>

    @include('wifi._router_table', [
        'wifis' => $wifis,
        'editRoute' => $canEdit ? 'company-wifis.edit' : null,
        'deleteRoute' => $canDelete ? 'company-wifis.destroy' : null,
        'emptyText' => __('لا توجد راوترات لهذه الشركة بعد.'),
    ])

    @if ($linked->isNotEmpty())
        <section class="section">
            <div class="section-head">
                <h2 class="section-title">{{ __('راوترات في البلوكات مرتبطة بالشركة') }}</h2>
                <span class="muted">{{ __('رُبطت سابقاً كمزود إنترنت، وتُدار من صفحة البلوك.') }}</span>
            </div>
            <div class="card card--flush">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('اسم الشبكة') }}</th>
                                <th>{{ __('المكان') }}</th>
                                <th>{{ __('كلمة المرور') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($linked as $wifi)
                                <tr>
                                    <td class="name"><bdi dir="ltr">{{ $wifi->name }}</bdi></td>
                                    <td>
                                        @if ($wifi->isExternal())
                                            {{ __('خارجي · للكمب كله') }}
                                        @elseif ($wifi->block)
                                            <a class="link" href="{{ route('blocks.show', $wifi->block) }}#wifi-{{ $wifi->id }}">{{ $wifi->block->name }}</a>
                                            @if ($wifi->room) · {{ __('غرفة') }} {{ $wifi->room->room_number }} @endif
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="num"><bdi dir="ltr">{{ $wifi->password }}</bdi></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif

    <a class="back-link" href="{{ route('companies.index') }}">‹ {{ __('رجوع إلى الشركات') }}</a>
</main>
@endsection
