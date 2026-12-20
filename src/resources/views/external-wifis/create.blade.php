@extends('layouts.app')

@section('title', __('إضافة واي فاي خارجي'))

@section('content')
<main class="page page--narrow">
    <header class="page-head">
        <p class="eyebrow">{{ __('الواي فاي الخارجي') }}</p>
        <h1 class="page-title">{{ __('إضافة شبكة خارجية') }}</h1>
        <p class="page-lead">{{ __('شبكة تغطي الكمب كله، ولا تتبع بلوكاً أو غرفة.') }}</p>
    </header>

    @include('external-wifis._form', ['action' => route('external-wifis.store'), 'submitLabel' => __('حفظ')])
</main>
@endsection
