@extends('layouts.app')

@section('title', $software->name)

@section('content')
<main class="page page--narrow">
    <div class="spacer"></div>
    <section class="card">
        <div class="detail-heading">
            @if ($software->icon)
                <img class="detail-icon" src="{{ asset('storage/' . $software->icon) }}" alt="{{ $software->name }}">
            @else
                <span class="icon-badge icon-badge--lg">✦</span>
            @endif
            <div>
                <h1>{{ $software->name }}</h1>
                <p>{{ $software->short_description }}</p>
                <div class="detail-tags">
                    <span class="tag tag--plain">{{ __($software->category) }}</span>
                    <span class="tag tag--plain">{{ __($software->platform) }}</span>
                    @if ($software->version)<span class="tag tag--plain">{{ __('الإصدار') }} {{ $software->version }}</span>@endif
                    @if ($software->size)<span class="tag tag--plain">{{ $software->size }}</span>@endif
                </div>
            </div>
        </div>

        @if ($software->description)
            <div class="detail-description">{!! nl2br(e($software->description)) !!}</div>
        @endif

        <div class="form-actions">
            <a class="btn btn--lg" href="{{ route('softwares.download', $software) }}">{{ __('تحميل البرنامج') }}</a>
        </div>
    </section>

    <a class="back-link" href="{{ route('softwares.index') }}">‹ {{ __('العودة إلى البرامج') }}</a>
</main>
@endsection
