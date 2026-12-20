@extends('layouts.app')

@section('title', __('إضافة جهاز'))

@section('content')
<main class="page page--narrow">
    <header class="page-head">
        <h1 class="page-title">{{ __('إضافة جهاز') }}</h1>
        <p class="page-lead">{{ __('اختر البروتوكول لتظهر الإعدادات المناسبة له.') }}</p>
    </header>

    @include('devices._form', ['action' => route('devices.store'), 'submitLabel' => __('إضافة الجهاز')])
</main>
@endsection
