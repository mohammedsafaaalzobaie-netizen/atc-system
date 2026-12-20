@extends('layouts.app')

@section('title', __('تعديل الشركة'))

@section('content')
<main class="page page--narrow">
    <header class="page-head">
        <p class="eyebrow">{{ __('الشركات') }}</p>
        <h1 class="page-title">{{ $company->name }}</h1>
        <p class="page-lead">{{ __('تعديل بيانات الشركة.') }}</p>
    </header>

    @include('companies._form', ['action' => route('companies.update', $company), 'submitLabel' => __('حفظ التعديلات')])
</main>
@endsection
