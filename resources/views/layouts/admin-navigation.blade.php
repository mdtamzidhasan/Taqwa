@php
    // Dark sidebar => white text; the current page is highlighted orange.
    $item = fn (bool $on = false) => 'block px-3 py-2 rounded-lg '.($on ? 'bg-orange-700 text-white font-semibold' : 'text-white hover:bg-white/10 hover:text-orange-400');
@endphp

<aside class="w-64 shrink-0 bg-gray-900 text-white min-h-screen hidden lg:block">
    <div class="px-6 py-5 border-b border-white/15">
        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-2 font-semibold text-white">
            <svg class="h-5 w-5 text-orange-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" />
            </svg>
            {{ __('nav.admin') }}
        </a>
    </div>

    <nav class="px-3 py-4 space-y-1 text-sm">
        <a href="{{ route('admin.dashboard') }}" class="{{ $item(request()->routeIs('admin.dashboard')) }}">
            {{ __('nav.dashboard') }}
        </a>

        @can('member-application.view')
            <a href="{{ route('admin.member-applications.index') }}" class="{{ $item(request()->routeIs('admin.member-applications.*')) }}">{{ __('Membership Applications') }}</a>
        @endcan

        @can('program.view')
            <a href="#" class="{{ $item() }}">{{ __('nav.programs') }}</a>
        @endcan

        @can('news.view')
            <a href="{{ route('admin.news.index') }}" class="{{ $item(request()->routeIs('admin.news.*')) }}">{{ __('nav.news') }}</a>
        @endcan

        @can('donation.view')
            <a href="#" class="{{ $item() }}">{{ __('Donations') }}</a>
        @endcan

        @can('user.view')
            <a href="{{ route('admin.users.index') }}" class="{{ $item(request()->routeIs('admin.users.index')) }}">{{ __('Users') }}</a>
        @endcan

        @can('user.update')
            <a href="{{ route('admin.users.reset-password.create') }}" class="{{ $item(request()->routeIs('admin.users.reset-password.*')) }}">{{ __('Reset Member Password') }}</a>
        @endcan

        @can('role.manage')
            <a href="{{ route('admin.roles.index') }}" class="{{ $item(request()->routeIs('admin.roles.*')) }}">{{ __('Roles') }}</a>
        @endcan

        @can('permission.manage')
            <a href="{{ route('admin.permissions.index') }}" class="{{ $item(request()->routeIs('admin.permissions.*')) }}">{{ __('Permissions') }}</a>
        @endcan

        @can('contact-message.view')
            <a href="#" class="{{ $item() }}">{{ __('Contact Messages') }}</a>
        @endcan

        @can('settings.manage')
            <a href="#" class="{{ $item() }}">{{ __('Settings') }}</a>
        @endcan

        @can('audit-log.view')
            <a href="#" class="{{ $item() }}">{{ __('Audit Log') }}</a>
        @endcan
    </nav>
</aside>
