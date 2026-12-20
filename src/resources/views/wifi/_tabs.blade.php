{{-- Tabs shared by the Wi-Fi area: search, blocks, camp-wide external Wi-Fi, companies. --}}
@php
    $user = auth()->user();
    $tabs = [
        ['label' => __('بحث سريع'), 'route' => 'wifi.index', 'match' => 'wifi.*', 'show' => $user?->can('wifi.view')],
        ['label' => __('البلوكات والغرف'), 'route' => 'blocks.index', 'match' => ['blocks.*', 'rooms.*', 'wifis.*'], 'show' => $user?->can('blocks.view')],
        ['label' => __('الواي فاي الخارجي'), 'route' => 'external-wifis.index', 'match' => 'external-wifis.*', 'show' => $user?->can('wifi.view')],
        ['label' => __('الشركات'), 'route' => 'companies.index', 'match' => ['companies.*', 'company-wifis.*'], 'show' => $user?->can('companies.view')],
    ];
@endphp
<nav class="subnav" aria-label="{{ __('أقسام الواي فاي') }}">
    @foreach ($tabs as $tab)
        @continue(! $tab['show'])
        <a @class(['subnav__link', 'is-active' => request()->routeIs($tab['match'])]) href="{{ route($tab['route']) }}"
           @if (request()->routeIs($tab['match'])) aria-current="page" @endif>{{ $tab['label'] }}</a>
    @endforeach
</nav>
