@php
    $item = fn (string $icon, string $label, string $route, string ...$patterns) => [$icon, $label, route($route), request()->routeIs($route, ...$patterns)];

    $groups = [
        __('admin.nav.overview') => [
            $item('dashboard', __('nav.dashboard'), 'dashboard'),
            $item('programs', __('nav.programs'), 'dashboard.programs.index', 'dashboard.programs.*'),
        ],
        __('admin.nav.donations') => [
            $item('heart', __('nav.donate'), 'dashboard.donate'),
            $item('history', __('Donation History'), 'dashboard.donations', 'dashboard.donations.show'),
            $item('document', __('Yearly statement'), 'dashboard.donations.statement'),
        ],
        __('member-area.nav.account') => [
            $item('profile', __('nav.profile'), 'profile.edit', 'profile.*'),
        ],
        __('member-area.nav.more') => array_filter([
            $item('home', __('nav.home'), 'home'),
            auth()->user()->can('dashboard.view') ? $item('shield', __('nav.admin'), 'admin.dashboard') : null,
        ]),
    ];
@endphp

<x-admin.sidebar :home="route('dashboard')" :groups="$groups" />
