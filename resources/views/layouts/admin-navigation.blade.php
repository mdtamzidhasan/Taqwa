@php
    $user = auth()->user();

    // Applications still waiting for a decision (pending or under review).
    $waitingApplications = $user->can('member-application.view') ? \App\Models\MemberApplication::query()->reviewable()->count() : 0;

    // [icon, label, route, pattern(s) that keep it active, ability or null, badge count (optional)]
    $groups = [
        __('admin.nav.overview') => [
            ['dashboard', __('nav.dashboard'), 'admin.dashboard', ['admin.dashboard'], null],
        ],
        __('admin.nav.donations') => [
            ['heart', __('nav.donate'), 'admin.donate', ['admin.donate'], null],
            ['credit-card', __('admin.manual_payment.title'), 'admin.manual-payments.create', ['admin.manual-payments.*'], 'payment.record'],
            ['history', __('Donation History'), 'admin.donations.index', ['admin.donations.*'], 'donation.view'],
        ],
        __('admin.nav.members') => [
            ['applications', __('Membership Applications'), 'admin.member-applications.index', ['admin.member-applications.*'], 'member-application.view', $waitingApplications],
            ['users', __('Users'), 'admin.users.index', ['admin.users.*'], 'user.view'],
            ['key', __('Reset Member Password'), 'admin.users.reset-password.create', ['admin.users.reset-password.*'], 'user.update'],
        ],
        __('admin.nav.content') => [
            ['programs', __('nav.programs'), 'admin.programs.index', ['admin.programs.*'], 'program.view'],
            ['tag', __('programs.categories'), 'admin.program-categories.index', ['admin.program-categories.*'], 'category.manage'],
            ['news', __('nav.news'), 'admin.news.index', ['admin.news.*'], 'news.view'],
            ['envelope', __('Contact Messages'), 'admin.contact-messages.index', ['admin.contact-messages.*'], 'contact-message.view'],
        ],
        __('admin.nav.access') => [
            ['shield', __('Roles'), 'admin.roles.index', ['admin.roles.*'], 'role.manage'],
            ['lock', __('Permissions'), 'admin.permissions.index', ['admin.permissions.*'], 'permission.manage'],
        ],
        __('admin.nav.system') => [
            ['settings', __('Settings'), 'admin.settings.edit', ['admin.settings.*'], 'settings.manage'],
            ['audit', __('Audit Log'), 'admin.audit-logs.index', ['admin.audit-logs.*'], 'audit-log.view'],
        ],
    ];

    // Reset Member Password lives under admin.users.* but is its own page.
    $isActive = fn (string $route, array $patterns) => request()->routeIs(...$patterns)
        && ! ($route === 'admin.users.index' && request()->routeIs('admin.users.reset-password.*'));

    $groups = array_map(fn (array $items) => array_map(
        fn (array $item) => [$item[0], $item[1], route($item[2]), $isActive($item[2], $item[3]), $item[5] ?? 0],
        array_filter($items, fn (array $item) => $item[4] === null || $user->can($item[4])),
    ), $groups);
@endphp

<x-admin.sidebar :home="route('admin.dashboard')" :groups="$groups" />
