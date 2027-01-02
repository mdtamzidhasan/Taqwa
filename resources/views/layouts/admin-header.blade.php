@php
    $user = auth()->user();
    $subtitle = $member ? $user->member_code : $user->getRoleNames()->join(', ');
    $locale = app()->getLocale();

    // Only create pages that exist and that this user may open.
    $quickCreate = $member ? [] : array_filter([
        $user->can('program.create') ? ['programs', __('programs.program'), route('admin.programs.create')] : null,
        $user->can('create', \App\Models\NewsPost::class) ? ['news', __('admin.quick.story'), route('admin.news.create')] : null,
        $user->can('create', \Spatie\Permission\Models\Role::class) ? ['shield', __('admin.quick.role'), route('admin.roles.create')] : null,
        $user->can('create', \Spatie\Permission\Models\Permission::class) ? ['lock', __('admin.quick.permission'), route('admin.permissions.create')] : null,
    ]);
    $languages = ['bn' => __('nav.bangla'), 'en' => __('nav.english')];
@endphp

{{-- Below lg: a floating card with menu, language and account. From lg up: a full-width bar. --}}
<header class="sticky top-3 z-30 mx-3 mt-3 flex h-16 items-center justify-between gap-3 rounded-2xl border border-stone-200 bg-white px-4 shadow-md lg:top-0 lg:mx-0 lg:mt-0 lg:gap-4 lg:rounded-none lg:border-0 lg:border-b lg:px-6 lg:shadow-none print:hidden">
    <div class="flex min-w-0 items-center gap-2">
        <button type="button" x-ref="menuButton" @click="openDrawer()" aria-controls="admin-sidebar" :aria-expanded="drawer.toString()"
                aria-label="{{ __('admin.open_menu') }}" data-tip="{{ __('admin.open_menu') }}"
                class="-ml-2 flex h-11 w-11 shrink-0 items-center justify-center rounded text-stone-600 hover:bg-stone-100 hover:text-stone-900 lg:hidden"><x-icon name="menu" /></button>
        <button type="button" @click="toggleRail()" aria-controls="admin-sidebar" :aria-expanded="(! rail).toString()"
                aria-label="{{ __('admin.toggle_sidebar') }}" data-tip="{{ __('admin.toggle_sidebar') }}"
                class="-ml-2 hidden h-10 w-10 shrink-0 items-center justify-center rounded text-stone-600 hover:bg-stone-100 hover:text-stone-900 lg:flex"><x-icon name="menu" /></button>

        <x-admin.breadcrumb :home="route($member ? 'dashboard' : 'admin.dashboard')" :items="$breadcrumbs" class="hidden md:block" />
    </div>

    <div class="flex shrink-0 items-center gap-2">
        @if ($quickCreate)
            <div class="hidden md:block">
                <x-admin.dropdown>
                    <x-slot name="trigger">
                        <x-admin.button size="sm" icon="plus" data-tip="{{ __('admin.quick_create') }}" x-bind:aria-expanded="open.toString()"><span class="sr-only xl:not-sr-only">{{ __('admin.quick_create') }}</span></x-admin.button>
                    </x-slot>
                    @foreach ($quickCreate as [$icon, $label, $url])
                        <x-admin.dropdown-item :icon="$icon" :href="$url">{{ $label }}</x-admin.dropdown-item>
                    @endforeach
                </x-admin.dropdown>
            </div>
        @endif

        <a href="{{ route('home') }}" aria-label="{{ __('admin.view_website') }}" data-tip="{{ __('admin.view_website') }}"
           class="hidden h-9 items-center gap-2 rounded px-2.5 text-sm font-medium text-stone-600 hover:bg-stone-100 hover:text-stone-900 md:inline-flex">
            <x-icon name="external" class="h-4 w-4" /><span class="hidden 2xl:inline">{{ __('admin.view_website') }}</span>
        </a>

        <div class="hidden h-9 items-center gap-1 rounded border border-stone-300 pl-2 pr-1 md:flex" role="group" aria-label="{{ __('nav.language') }}">
            <x-icon name="globe" class="h-4 w-4 text-stone-500" />
            @foreach ($languages as $code => $label)
                <a href="{{ route('locale.update', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}" @if ($locale === $code) aria-current="true" @endif
                   class="rounded-md px-2 py-1 text-xs font-semibold {{ $locale === $code ? 'bg-stone-100 text-stone-900' : 'text-stone-600 hover:text-stone-900' }}">{{ $label }}</a>
            @endforeach
        </div>

        <div class="flex items-center rounded-full border border-stone-200 bg-stone-50 p-0.5 md:hidden" role="group" aria-label="{{ __('nav.language') }}">
            @foreach (['bn' => 'বাংলা', 'en' => 'EN'] as $code => $label)
                <a href="{{ route('locale.update', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}" aria-label="{{ $languages[$code] }}" @if ($locale === $code) aria-current="true" @endif
                   class="flex h-10 min-w-[48px] items-center justify-center rounded-full px-3 text-sm font-semibold {{ $locale === $code ? 'bg-primary-900 text-white' : 'text-stone-700' }}">{{ $label }}</a>
            @endforeach
        </div>

        <x-admin.dropdown width="w-64">
            <x-slot name="trigger">
                <button type="button" x-bind:aria-expanded="open.toString()" aria-label="{{ __('admin.user_menu', ['name' => $user->name]) }}"
                        class="flex items-center gap-2 rounded p-1 text-left hover:bg-stone-100">
                    <x-admin.avatar :name="$user->name" class="max-lg:ring-2 max-lg:ring-orange-400 max-lg:ring-offset-2" />
                    <span class="hidden max-w-[200px] xl:block">
                        <span class="block truncate text-sm font-semibold leading-tight text-stone-900">{{ $user->name }}</span>
                        @if ($subtitle)<span class="block truncate text-xs leading-tight text-stone-600">{{ $subtitle }}</span>@endif
                    </span>
                    <x-icon name="chevron-down" class="hidden h-4 w-4 text-stone-500 xl:block" />
                </button>
            </x-slot>

            <div class="border-b border-stone-200 px-3 pb-2.5 pt-1.5 xl:hidden">
                <div class="break-words text-sm font-semibold text-stone-900">{{ $user->name }}</div>
                @if ($subtitle)<div class="break-words text-xs text-stone-600">{{ $subtitle }}</div>@endif
            </div>

            <x-admin.dropdown-item icon="profile" :href="route('profile.edit')">{{ __('nav.profile') }}</x-admin.dropdown-item>

            <div class="border-t border-stone-200 pt-1.5 md:hidden">
                @if ($quickCreate)
                    <p class="px-3 pb-1 pt-1.5 text-xs font-semibold text-stone-500">{{ __('admin.quick_create') }}</p>
                    @foreach ($quickCreate as [$icon, $label, $url])
                        <x-admin.dropdown-item :icon="$icon" :href="$url">{{ $label }}</x-admin.dropdown-item>
                    @endforeach
                @endif
                <x-admin.dropdown-item icon="external" :href="route('home')" class="border-t border-stone-200">{{ __('admin.view_website') }}</x-admin.dropdown-item>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="border-t border-stone-200 pt-1.5">
                @csrf
                <x-admin.dropdown-item icon="logout">{{ __('nav.logout') }}</x-admin.dropdown-item>
            </form>
        </x-admin.dropdown>
    </div>
</header>
