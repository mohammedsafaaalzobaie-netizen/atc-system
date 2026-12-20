@extends('layouts.app')

@section('title', __('إضافة شركة'))

@section('content')
<main class="page page--narrow">
    <header class="page-head">
        <h1 class="page-title">{{ __('إضافة شركة') }}</h1>
        <p class="page-lead">{{ __('بعد الحفظ تستطيع إضافة راوترات الشركة من صفحتها.') }}</p>
    </header>

    @include('companies._form', ['action' => route('companies.store'), 'submitLabel' => __('حفظ الشركة')])
</main>
@endsection
