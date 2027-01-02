{{-- Phones and tablets: the member's main pages, always one tap away. The sidebar takes over from lg up. --}}
@php
    $tabs = [
        ['dashboard', __('nav.dashboard'), 'dashboard', ['dashboard']],
        ['heart', __('nav.donate'), 'dashboard.donate', ['dashboard.donate']],
        ['history', __('member-area.nav.history'), 'dashboard.donations', ['dashboard.donations', 'dashboard.donations.*']],
        ['profile', __('nav.profile'), 'profile.edit', ['profile.*']],
    ];
@endphp

<nav class="adm-tabbar" aria-label="{{ __('member-area.nav.quick') }}">
    @foreach ($tabs as [$icon, $label, $route, $patterns])
        <a href="{{ route($route) }}" class="adm-tab" @if (request()->routeIs(...$patterns)) aria-current="page" @endif>
            <span class="adm-tab-icon"><x-icon :name="$icon" /></span>{{ $label }}
        </a>
    @endforeach
</nav>
