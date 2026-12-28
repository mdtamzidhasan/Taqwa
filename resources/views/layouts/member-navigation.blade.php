@php
    // Same look as the admin sidebar: black background, white text, current page highlighted orange.
    $item = fn (bool $on = false) => 'flex items-center gap-3 px-3 py-2 rounded-lg '.($on ? 'bg-orange-700 text-white font-semibold' : 'text-white hover:bg-white/10 hover:text-orange-400');
@endphp

<div class="px-6 py-5 border-b border-white/15">
    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 font-semibold text-white">
        <svg class="h-5 w-5 text-orange-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" />
        </svg>
        {{ __('nav.app_name') }}
    </a>
</div>

<nav class="px-3 py-4 space-y-1 text-sm">
    <a href="{{ route('dashboard') }}" class="{{ $item(request()->routeIs('dashboard')) }}"><x-sidebar-icon name="dashboard" /><span>{{ __('nav.dashboard') }}</span></a>
    <a href="{{ route('dashboard.programs.index') }}" class="{{ $item(request()->routeIs('dashboard.programs.*')) }}"><x-sidebar-icon name="programs" /><span>{{ __('nav.programs') }}</span></a>
    <a href="{{ route('profile.edit') }}" class="{{ $item(request()->routeIs('profile.*')) }}"><x-sidebar-icon name="profile" /><span>{{ __('nav.profile') }}</span></a>
    <a href="{{ route('dashboard.donate') }}" class="{{ $item(request()->routeIs('dashboard.donate')) }}"><x-sidebar-icon name="heart" /><span>{{ __('nav.donate') }}</span></a>
    <a href="{{ route('dashboard.donations') }}" class="{{ $item(request()->routeIs('dashboard.donations')) }}"><x-sidebar-icon name="history" /><span>{{ __('Donation History') }}</span></a>
    <a href="{{ route('home') }}" class="{{ $item() }}"><x-sidebar-icon name="home" /><span>{{ __('nav.home') }}</span></a>

    @can('dashboard.view')
        <div class="pt-3 mt-3 border-t border-white/15">
            <a href="{{ route('admin.dashboard') }}" class="{{ $item() }}"><x-sidebar-icon name="shield" /><span>{{ __('nav.admin') }}</span></a>
        </div>
    @endcan
</nav>
