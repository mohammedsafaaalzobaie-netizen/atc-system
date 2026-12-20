@extends('layouts.app')

@section('title', __('تعديل الغرفة'))

@section('content')
<main class="page page--narrow">
    <header class="page-head">
        <p class="eyebrow">{{ $room->block?->name }}</p>
        <h1 class="page-title">{{ __('تعديل الغرفة') }}</h1>
        <p class="page-lead">{{ __('غيّر رقم الغرفة أو البلوك الذي تتبعه.') }}</p>
    </header>

    <form class="form card" method="POST" action="{{ route('rooms.update', $room) }}">
        @csrf
        @method('PUT')
        @include('rooms._form')

        <div class="form-actions form-actions--split">
            @can('blocks.delete')
                <button class="btn btn--danger" type="submit" form="delete-room"
                        onclick="return confirm('{{ __('هل تريد حذف الغرفة؟ ستبقى شبكاتها في البلوك بدون غرفة.') }}')">{{ __('حذف الغرفة') }}</button>
            @endcan
            <div class="form-actions__group">
                <a class="btn btn--secondary" href="{{ route('blocks.show', $room->block_id) }}">{{ __('رجوع') }}</a>
                <button class="btn" type="submit">{{ __('حفظ التعديلات') }}</button>
            </div>
        </div>
    </form>

    @can('blocks.delete')
        <form id="delete-room" method="POST" action="{{ route('rooms.destroy', $room) }}" hidden>
            @csrf
            @method('DELETE')
        </form>
    @endcan
</main>
@endsection
