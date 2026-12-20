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

    <a class="back-link" href="{{ route('blocks.index') }}">‹ {{ __('رجوع إلى البلوكات') }}</a>
</main>
@endsection
