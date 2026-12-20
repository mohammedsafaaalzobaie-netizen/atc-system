@extends('layouts.app')

@section('title', __('إضافة راوتر'))

@section('content')
<main class="page page--narrow">
    <header class="page-head">
        <p class="eyebrow">{{ $block->name }}</p>
        <h1 class="page-title">{{ __('إضافة راوتر') }}</h1>
        <p class="page-lead">{{ __('الغرفة واسم الشبكة وكلمة المرور.') }}</p>
    </header>

    @include('wifis._form', ['action' => route('wifis.store'), 'submitLabel' => __('حفظ')])
</main>
@endsection
