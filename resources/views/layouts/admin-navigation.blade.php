<aside class="w-64 shrink-0 bg-primary-900 text-primary-50 min-h-screen hidden lg:block">
    <div class="px-6 py-5 border-b border-primary-800">
        <a href="{{ route('admin.dashboard') }}" class="font-semibold text-white">{{ __('nav.admin') }}</a>
    </div>

    <nav class="px-3 py-4 space-y-1 text-sm">
        <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 rounded-lg hover:bg-primary-800 {{ request()->routeIs('admin.dashboard') ? 'bg-primary-800 text-white' : 'text-primary-200' }}">
            {{ __('nav.dashboard') }}
        </a>

        @can('member-application.view')
            <a href="#" class="block px-3 py-2 rounded-lg hover:bg-primary-800 text-primary-200">
                {{ __('Membership Applications') }}
            </a>
        @endcan

        @can('program.view')
            <a href="#" class="block px-3 py-2 rounded-lg hover:bg-primary-800 text-primary-200">
                {{ __('nav.programs') }}
            </a>
        @endcan

        @can('news.view')
            <a href="#" class="block px-3 py-2 rounded-lg hover:bg-primary-800 text-primary-200">
                {{ __('nav.news') }}
            </a>
        @endcan

        @can('donation.view')
            <a href="#" class="block px-3 py-2 rounded-lg hover:bg-primary-800 text-primary-200">
                {{ __('Donations') }}
            </a>
        @endcan

        @can('role.manage')
            <a href="#" class="block px-3 py-2 rounded-lg hover:bg-primary-800 text-primary-200">
                {{ __('Roles & Permissions') }}
            </a>
        @endcan

        @can('contact-message.view')
            <a href="#" class="block px-3 py-2 rounded-lg hover:bg-primary-800 text-primary-200">
                {{ __('Contact Messages') }}
            </a>
        @endcan

        @can('settings.manage')
            <a href="#" class="block px-3 py-2 rounded-lg hover:bg-primary-800 text-primary-200">
                {{ __('Settings') }}
            </a>
        @endcan

        @can('audit-log.view')
            <a href="#" class="block px-3 py-2 rounded-lg hover:bg-primary-800 text-primary-200">
                {{ __('Audit Log') }}
            </a>
        @endcan
    </nav>
</aside>
