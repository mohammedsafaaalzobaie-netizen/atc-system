@extends('layouts.app')

@section('title', __('تعديل راوتر'))

@section('content')
<main class="page page--narrow">
    <header class="page-head">
        <p class="eyebrow">{{ $block?->name }}</p>
        <h1 class="page-title"><bdi>{{ $wifi->name }}</bdi></h1>
        <p class="page-lead">{{ __('تعديل بيانات الراوتر.') }}</p>
    </header>

    @include('wifis._form', ['action' => route('wifis.update', $wifi), 'submitLabel' => __('حفظ التعديلات')])
</main>
@endsection
