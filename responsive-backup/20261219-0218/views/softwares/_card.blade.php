<article class="app-card" data-search="{{ mb_strtolower($software->name . ' ' . $software->category . ' ' . $software->platform) }}">
    <a class="app-card__link" href="{{ route('softwares.show', $software->slug) }}">
        <div class="app-card__shot">
            @if ($software->icon)
                <img src="{{ asset('storage/' . $software->icon) }}" alt="{{ $software->name }}" loading="lazy">
            @else
                <span class="icon-badge">✦</span>
            @endif
        </div>
        <h3>{{ $software->name }}</h3>
        <p>{{ $software->short_description }}</p>
    </a>
    <small>{{ __($software->platform) }}</small>
    <a class="btn btn--sm btn--secondary" href="{{ route('softwares.show', $software->slug) }}">{{ __('عرض التفاصيل') }}</a>
</article>
