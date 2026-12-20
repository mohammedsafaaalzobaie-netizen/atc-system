@extends('layouts.app')

@section('title', __('شبكات البلوك :name', ['name' => $block->name]))

@section('content')
<main class="page">
    <header class="page-head">
        <p class="eyebrow">{{ __('معلومات Wi-Fi') }}</p>
        <h1 class="page-title">{{ $block->name }}</h1>
        <p class="page-lead">{{ __('شبكات الواي فاي المسجلة لكل غرفة في هذا البلوك.') }}</p>
    </header>

    <div class="section-head">
        <h2 class="section-title">{{ __('شبكات الواي فاي') }}</h2>
        <span class="muted">{{ $wifis->count() }} {{ __('شبكة') }}</span>
    </div>

    <div class="grid grid--2">
        @forelse ($wifis as $wifi)
            @include('wifi._network_card', ['context' => 'block'])
        @empty
            <p class="empty-state">{{ __('لا توجد شبكات واي فاي مسجلة هنا بعد.') }}</p>
        @endforelse
    </div>

    <a class="back-link" href="{{ route('wifi.index') }}">‹ {{ __('العودة إلى صفحة Wi-Fi') }}</a>
</main>
@endsection
