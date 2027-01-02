{{-- Phones and tablets: a floating bar with the main pages, and Donate as its own round button. The sidebar takes over from lg up. --}}
@php
    $tabs = [
        ['dashboard', __('nav.dashboard'), 'dashboard', ['dashboard']],
        ['programs', __('nav.programs'), 'dashboard.programs.index', ['dashboard.programs.*']],
        ['history', __('member-area.nav.history'), 'dashboard.donations', ['dashboard.donations', 'dashboard.donations.*']],
    ];
@endphp

<nav class="adm-tabbar" aria-label="{{ __('member-area.nav.quick') }}">
    <div class="adm-tabs">
        @foreach ($tabs as [$icon, $label, $route, $patterns])
            <a href="{{ route($route) }}" class="adm-tab" @if (request()->routeIs(...$patterns)) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a>
        @endforeach
    </div>
    <a href="{{ route('dashboard.donate') }}" class="adm-tab-donate" aria-label="{{ __('nav.donate') }}" @if (request()->routeIs('dashboard.donate')) aria-current="page" @endif><x-icon name="heart" class="h-7 w-7" /></a>
</nav>
