@php
    // Dark sidebar => white text; the current page is highlighted orange.
    $item = fn (bool $on = false) => 'flex items-center gap-3 px-3 py-2 rounded-lg '.($on ? 'bg-orange-700 text-white font-semibold' : 'text-white hover:bg-white/10 hover:text-orange-400');
@endphp

<div class="px-6 py-5 border-b border-white/15">
    <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-2 font-semibold text-white">
        <svg class="h-5 w-5 text-orange-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" />
        </svg>
        {{ __('nav.admin') }}
    </a>
</div>

<nav class="px-3 py-4 space-y-1 text-sm">
    <a href="{{ route('admin.dashboard') }}" class="{{ $item(request()->routeIs('admin.dashboard')) }}"><x-sidebar-icon name="dashboard" /><span>{{ __('nav.dashboard') }}</span></a>
    <a href="{{ route('admin.donate') }}" class="{{ $item(request()->routeIs('admin.donate')) }}"><x-sidebar-icon name="heart" /><span>{{ __('nav.donate') }}</span></a>

    @can('member-application.view')
        <a href="{{ route('admin.member-applications.index') }}" class="{{ $item(request()->routeIs('admin.member-applications.*')) }}"><x-sidebar-icon name="applications" /><span>{{ __('Membership Applications') }}</span></a>
    @endcan



    @can('program.view')
        <a href="{{ route('admin.programs.index') }}" class="{{ $item(request()->routeIs('admin.programs.*')) }}"><x-sidebar-icon name="programs" /><span>{{ __('nav.programs') }}</span></a>
    @endcan
    @can('category.manage')
        <a href="{{ route('admin.program-categories.index') }}" class="{{ $item(request()->routeIs('admin.program-categories.*')) }}"><x-sidebar-icon name="programs" /><span>{{ __('programs.categories') }}</span></a>
    @endcan

    @can('news.view')
        <a href="{{ route('admin.news.index') }}" class="{{ $item(request()->routeIs('admin.news.*')) }}"><x-sidebar-icon name="news" /><span>{{ __('nav.news') }}</span></a>
    @endcan

    @can('donation.view')
        <a href="{{ route('admin.donations.index') }}" class="{{ $item(request()->routeIs('admin.donations.*')) }}"><x-sidebar-icon name="history" /><span>{{ __('Donation History') }}</span></a>
    @endcan

    @can('user.view')
        <a href="{{ route('admin.users.index') }}" class="{{ $item(request()->routeIs('admin.users.index')) }}"><x-sidebar-icon name="users" /><span>{{ __('Users') }}</span></a>
    @endcan

    @can('user.update')
        <a href="{{ route('admin.users.reset-password.create') }}" class="{{ $item(request()->routeIs('admin.users.reset-password.*')) }}"><x-sidebar-icon name="key" /><span>{{ __('Reset Member Password') }}</span></a>
    @endcan

    @can('role.manage')
        <a href="{{ route('admin.roles.index') }}" class="{{ $item(request()->routeIs('admin.roles.*')) }}"><x-sidebar-icon name="shield" /><span>{{ __('Roles') }}</span></a>
    @endcan

    @can('permission.manage')
        <a href="{{ route('admin.permissions.index') }}" class="{{ $item(request()->routeIs('admin.permissions.*')) }}"><x-sidebar-icon name="lock" /><span>{{ __('Permissions') }}</span></a>
    @endcan

    @can('contact-message.view')
        <a href="{{ route('admin.contact-messages.index') }}" class="{{ $item() }}"><x-sidebar-icon name="envelope" /><span>{{ __('Contact Messages') }}</span></a>
    @endcan

    @can('settings.manage')
        <a href="{{ route('admin.settings.edit') }}" class="{{ $item() }}"><x-sidebar-icon name="settings" /><span>{{ __('Settings') }}</span></a>
    @endcan

    @can('audit-log.view')
        <a href="{{ route('admin.audit-logs.index') }}" class="{{ $item() }}"><x-sidebar-icon name="audit" /><span>{{ __('Audit Log') }}</span></a>
    @endcan
</nav>
