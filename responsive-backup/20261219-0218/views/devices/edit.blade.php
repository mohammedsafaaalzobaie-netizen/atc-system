@extends('layouts.app')

@section('title', __('تعديل جهاز: :name', ['name' => $device->name]))

@section('content')
<main class="page page--narrow">
    <header class="page-head">
        <h1 class="page-title">{{ $device->name }}</h1>
        <p class="page-lead">{{ __('تعديل إعدادات الجهاز.') }}</p>
    </header>

    @include('devices._form', ['action' => route('devices.update', $device), 'submitLabel' => __('حفظ التعديلات')])
</main>
@endsection
