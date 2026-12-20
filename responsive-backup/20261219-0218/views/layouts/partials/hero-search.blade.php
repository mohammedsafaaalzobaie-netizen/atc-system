{{--
    Pill search box under a page title.
    Live filter (no server round-trip): pass $filter = id of the "no results" element.
    Server search: pass $action (URL) and $name (query parameter), optional $value.
--}}
@php
    $placeholder ??= __('بحث');
    $filter ??= null;
@endphp
@if ($filter)
    <div class="hero-search" role="search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input type="search" data-filter="{{ $filter }}" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}" autocomplete="off">
    </div>
@else
    <form class="hero-search" method="GET" action="{{ $action }}" role="search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input type="search" name="{{ $name ?? 'q' }}" value="{{ $value ?? '' }}" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}" autocomplete="off">
    </form>
@endif
