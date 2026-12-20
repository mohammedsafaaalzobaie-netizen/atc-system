@extends('layouts.app')

@section('title', __('البرامج والتطبيقات'))

@section('content')
<main class="page">
    <header class="page-head page-head--hero">
        <h1 class="page-title">{{ __('برامجك في مكان واحد.') }}</h1>
        <p class="page-lead">{{ __('نزّل برامج الحاسبة والتطبيقات وغيرها من منصة واحدة، بنقرة واحدة.') }}</p>
        <div class="page-actions">
            <a class="btn btn--lg" href="#programs">{{ __('تصفّح البرامج') }}</a>
        </div>
    </header>

    <div class="toolbar toolbar--center">
        <label class="toolbar__search">
            <span class="visually-hidden">{{ __('بحث') }}</span>
            <input class="input input--pill" type="search" id="softwareSearch" placeholder="{{ __('ابحث عن برنامج أو تطبيق...') }}">
        </label>
    </div>

    @if ($featured->count())
        <section class="section">
            <div class="section-head">
                <h2 class="section-title">{{ __('البرامج المميزة') }}</h2>
            </div>
            <div class="app-grid">
                @foreach ($featured as $software)
                    @include('softwares._card', ['software' => $software])
                @endforeach
            </div>
        </section>
    @endif

    <section class="section" id="programs">
        <div class="section-head">
            <h2 class="section-title">{{ __('جميع البرامج') }}</h2>
            <span class="muted">{{ $softwares->total() }} {{ __('برنامج') }}</span>
        </div>
        <div class="app-grid" id="softwareGrid">
            @forelse ($softwares as $software)
                @include('softwares._card', ['software' => $software])
            @empty
                <p class="empty-state">{{ __('لا توجد برامج مضافة حالياً.') }}</p>
            @endforelse
            <p class="empty-state" id="noResults" hidden>{{ __('لا توجد نتائج مطابقة.') }}</p>
        </div>

        {{ $softwares->links() }}
    </section>
</main>
@endsection

@push('scripts')
<script>
    (() => {
        const input = document.getElementById('softwareSearch');
        const cards = [...document.querySelectorAll('#softwareGrid .app-card')];
        const none = document.getElementById('noResults');
        input?.addEventListener('input', () => {
            const value = input.value.toLowerCase().trim();
            let shown = 0;
            cards.forEach((card) => {
                const match = (card.dataset.search || '').includes(value);
                card.hidden = !match;
                if (match) shown++;
            });
            if (none) none.hidden = shown > 0 || cards.length === 0;
        });
    })();
</script>
@endpush
