@extends('layouts.app')

@section('title', __('إدارة البلوكات'))

@section('content')
<main class="page">
    @include('wifi._tabs')

    @if (session('success'))
        <div class="alert" role="status">{{ session('success') }}</div>
    @endif

    <header class="page-head">
        <h1 class="page-title">{{ __('البلوكات') }}</h1>
        <p class="page-lead">{{ __('اختر البلوك لترى غرفه وراوتر كل غرفة.') }}</p>
        @can('blocks.create')
            <div class="page-actions">
                <a class="btn btn--lg" href="{{ route('blocks.create') }}">＋ {{ __('إضافة بلوك') }}</a>
            </div>
        @endcan
    </header>

    <div class="grid grid--4">
        @forelse ($blocks as $block)
            <article class="tile">
                <span class="icon-badge icon-badge--stroke tint-indigo">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V5l8-3 8 3v16M9 21v-4h6v4M8 8h.01M12 8h.01M16 8h.01M8 12h.01M12 12h.01M16 12h.01"/></svg>
                </span>
                <a class="tile__title" href="{{ route('blocks.show', $block) }}">{{ $block->name }}</a>
                <span class="tile__meta">{{ $block->rooms_count }} {{ __('غرفة') }} · {{ $block->wifis_count }} {{ __('راوتر') }}</span>
                @if ($block->description)
                    <span class="tile__text">{{ $block->description }}</span>
                @endif
                <div class="tile__actions">
                    <a class="btn btn--sm" href="{{ route('blocks.show', $block) }}">{{ __('عرض') }}</a>
                    @can('blocks.edit')
                        <a class="btn btn--secondary btn--sm" href="{{ route('blocks.edit', $block) }}">{{ __('تعديل') }}</a>
                    @endcan
                    @can('blocks.delete')
                        <form method="POST" action="{{ route('blocks.destroy', $block) }}" onsubmit="return confirm('{{ __('هل تريد حذف البلوك؟ ستُحذف غرفه وشبكاته أيضاً.') }}')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn--danger btn--sm" type="submit">{{ __('حذف') }}</button>
                        </form>
                    @endcan
                </div>
            </article>
        @empty
            <p class="empty-state">{{ __('لا توجد بلوكات حالياً.') }}</p>
        @endforelse
    </div>

    {{ $blocks->links() }}
</main>
@endsection
