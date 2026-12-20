@extends('layouts.app')

@section('title', __('الواي فاي الخارجي'))

@section('content')
@php
    $canEdit = auth()->user()->can('blocks.edit');
    $canDelete = auth()->user()->can('blocks.delete');
@endphp
<main class="page">
    @include('wifi._tabs')

    @if (session('success'))
        <div class="alert" role="status">{{ session('success') }}</div>
    @endif

    <header class="page-head">
        <h1 class="page-title">{{ __('الواي فاي الخارجي') }}</h1>
        <p class="page-lead">{{ __('شبكات تغطي الكمب كله، ولا تتبع بلوكاً أو غرفة.') }}</p>
        @can('blocks.create')
            <div class="page-actions">
                <a class="btn" href="{{ route('external-wifis.create') }}">＋ {{ __('إضافة شبكة خارجية') }}</a>
            </div>
        @endcan
    </header>

    <div class="room-grid">
        @forelse ($wifis as $wifi)
            <article class="room-card">
                <div class="room-card__body">
                    @include('wifi._router', [
                        'wifi' => $wifi,
                        'editUrl' => $canEdit ? route('external-wifis.edit', $wifi) : null,
                        'deleteUrl' => $canDelete ? route('external-wifis.destroy', $wifi) : null,
                    ])
                </div>
            </article>
        @empty
            <p class="empty-state">{{ __('لا توجد شبكات خارجية مسجلة بعد.') }}</p>
        @endforelse
    </div>
</main>
@endsection
