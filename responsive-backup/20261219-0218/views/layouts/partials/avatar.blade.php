{{-- Round profile photo, or the user's initials when there is none. Needs $user; optional $class (avatar--sm / --md / --xl). --}}
<span class="avatar {{ $class ?? '' }}" aria-hidden="true">
    @if ($user?->avatar_url)
        <img src="{{ $user->avatar_url }}" alt="" loading="lazy">
    @else
        {{ $user?->initials }}
    @endif
</span>
