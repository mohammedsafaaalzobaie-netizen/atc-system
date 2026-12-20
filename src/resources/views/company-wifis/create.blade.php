@extends('layouts.app')

@section('title', __('إضافة راوتر'))

@section('content')
<main class="page page--narrow">
    <header class="page-head">
        <p class="eyebrow">{{ $company->name }}</p>
        <h1 class="page-title">{{ __('إضافة راوتر') }}</h1>
        <p class="page-lead">{{ __('اسم الشبكة وكلمة المرور.') }}</p>
    </header>

    @include('company-wifis._form', ['action' => route('company-wifis.store'), 'submitLabel' => __('حفظ')])
</main>
@endsection
