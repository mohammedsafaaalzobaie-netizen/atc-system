@extends('layouts.app')

@section('title', __('تعديل راوتر'))

@section('content')
<main class="page page--narrow">
    <header class="page-head">
        <p class="eyebrow">{{ $company->name }}</p>
        <h1 class="page-title"><bdi>{{ $wifi->name }}</bdi></h1>
    </header>

    @include('company-wifis._form', ['action' => route('company-wifis.update', $wifi), 'submitLabel' => __('حفظ التعديلات')])
</main>
@endsection
