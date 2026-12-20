@extends('layouts.app')

@section('title', $block->name)

@section('content')
@php
    $canEdit = auth()->user()->can('blocks.edit');
    $canDelete = auth()->user()->can('blocks.delete');
@endphp

<main class="page page--wide">
    @include('wifi._tabs')

    @if (session('success'))
        <div class="alert" role="status">{{ session('success') }}</div>
    @endif

    <header class="page-head">
        <p class="eyebrow">{{ __('البلوكات') }}</p>
        <h1 class="page-title">{{ $block->name }}</h1>
        <p class="page-lead">{{ $block->description ?: __('راوترات البلوك: الغرفة واسم الشبكة وكلمة المرور.') }}</p>
        <div class="page-actions">
            @can('blocks.create')
                <a class="btn" href="{{ route('wifis.create', ['block_id' => $block->id]) }}">＋ {{ __('إضافة راوتر') }}</a>
            @endcan
            @can('blocks.edit')
                <a class="btn btn--secondary" href="{{ route('blocks.edit', $block) }}">{{ __('تعديل البلوك') }}</a>
            @endcan
        </div>
    </header>

    @include('wifi._router_table', [
        'wifis' => $wifis,
        'roomColumn' => true,
        'editRoute' => $canEdit ? 'wifis.edit' : null,
        'deleteRoute' => $canDelete ? 'wifis.destroy' : null,
        'emptyText' => __('لا توجد راوترات في هذا البلوك بعد.'),
    ])

    {{-- Device details and status: only for staff with devices.view, never the front desk. --}}
    @if ($devices !== null)
        <section class="section">
        <div class="section-head">
            <h2 class="section-title">{{ __('أجهزة البلوك') }}</h2>
            <span class="muted">{{ $devices->count() }} {{ __('جهاز') }}</span>
        </div>
        <div class="card card--flush">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('الغرفة') }}</th>
                            <th>{{ __('الجهاز') }}</th>
                            <th>{{ __('الحالة') }}</th>
                            <th>{{ __('عنوان IP') }}</th>
                            <th>{{ __('آخر فحص') }}</th>
                            @can('devices.edit')
                                <th>{{ __('الإجراءات') }}</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($devices as $device)
                            <tr>
                                <td class="name"><bdi>{{ $device->room?->room_number ?? '—' }}</bdi></td>
                                <td>{{ $device->name }} <span class="muted">· {{ $device->category_label }}</span></td>
                                <td><span class="pill s-{{ $device->status_color }}">{{ $device->status_label }}</span></td>
                                <td class="num"><bdi dir="ltr">{{ $device->ip_address }}</bdi></td>
                                <td class="num">{{ $device->last_polled_at?->diffForHumans() ?? '—' }}</td>
                                @can('devices.edit')
                                    <td><a class="btn btn--tint btn--sm" href="{{ route('devices.edit', $device) }}">{{ __('تعديل') }}</a></td>
                                @endcan
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty">{{ __('لا توجد أجهزة مرتبطة بهذا البلوك.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        </section>
    @endif

    <a class="back-link" href="{{ route('blocks.index') }}">‹ {{ __('رجوع إلى البلوكات') }}</a>
</main>
@endsection
