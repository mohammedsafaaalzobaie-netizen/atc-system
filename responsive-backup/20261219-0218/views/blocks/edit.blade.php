@extends('layouts.app')

@section('title', __('تعديل البلوك'))

@section('content')
<main class="page page--narrow">
    <header class="page-head">
        <h1 class="page-title">{{ __('تعديل البلوك') }}</h1>
        <p class="page-lead">{{ $block->name }}</p>
    </header>

    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form class="form card" method="POST" action="{{ route('blocks.update', $block) }}">
        @csrf
        @method('PUT')

        <div class="field">
            <label for="name">{{ __('اسم البلوك') }}</label>
            <input id="name" type="text" name="name" value="{{ old('name', $block->name) }}" placeholder="{{ __('مثال: بلوك A') }}" maxlength="255" required>
        </div>

        <div class="field">
            <label for="description">{{ __('الوصف') }}</label>
            <textarea id="description" name="description" rows="4" placeholder="{{ __('وصف البلوك') }}">{{ old('description', $block->description) }}</textarea>
        </div>

        <div class="form-actions">
            <a class="btn btn--secondary" href="{{ route('blocks.index') }}">{{ __('رجوع') }}</a>
            <button class="btn" type="submit">{{ __('حفظ التعديلات') }}</button>
        </div>
    </form>
</main>
@endsection
