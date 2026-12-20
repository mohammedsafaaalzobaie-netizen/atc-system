@extends('layouts.app')

@section('title', __('تعديل واي فاي خارجي'))

@section('content')
<main class="page page--narrow">
    <header class="page-head">
        <p class="eyebrow">{{ __('الواي فاي الخارجي') }}</p>
        <h1 class="page-title"><bdi>{{ $wifi->name }}</bdi></h1>
    </header>

    @include('external-wifis._form', ['action' => route('external-wifis.update', $wifi), 'submitLabel' => __('حفظ التعديلات')])
</main>
@endsection
