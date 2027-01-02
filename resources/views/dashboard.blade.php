<x-app-layout :title="__('nav.dashboard')" :breadcrumbs="[[__('nav.dashboard')]]">
    @php
        $money = fn ($amount) => '৳'.number_format((float) $amount);
        $date = fn ($value, string $pattern) => \App\Support\LocalizedDate::format($value, pattern: $pattern);
    @endphp

    <x-admin.page-header :title="__('Assalamu Alaikum, :name', ['name' => $user->name])">
        <x-slot name="media"><x-admin.avatar size="lg" :name="$user->name" class="hidden sm:inline-flex" /></x-slot>
        <x-slot name="meta">
            @if ($user->member_code)<x-admin.badge :icon="$user->isMonthlyDonor() ? 'calendar' : 'heart'">{{ $user->member_type->label() }}</x-admin.badge>@endif
            @if ($user->member_code)<x-admin.contact-line icon="identification">{{ __('Member code') }}: {{ $user->member_code }}</x-admin.contact-line>@endif
            <x-admin.contact-line icon="calendar">{{ __('Member since') }} {{ $date($user->approved_at ?? $user->created_at, 'F Y') }}</x-admin.contact-line>
        </x-slot>
        <x-slot name="actions">
            <x-admin.button icon="heart" :href="route('dashboard.donate')">{{ __('nav.donate') }}</x-admin.button>
        </x-slot>
    </x-admin.page-header>

    {{-- Monthly donation reminder (days 1-10 until this month is paid); closing it hides it for this login session --}}
    @if ($showDonationReminder)
        <dialog class="adm-dialog" aria-labelledby="donation-reminder-title"
                x-data="{
                    key: 'donation-reminder-{{ md5(session()->getId()) }}',
                    init() {
                        try { if (sessionStorage.getItem(this.key)) return; } catch (e) {}
                        setTimeout(() => this.$el.showModal(), 300);
                    },
                    dismissed() { try { sessionStorage.setItem(this.key, '1'); } catch (e) {} },
                }"
                @close="dismissed()" @click.self="$el.close()">
            <div class="p-6 text-center">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-800"><x-icon name="bell" class="h-6 w-6" /></span>
                <h2 id="donation-reminder-title" class="mt-4 text-base font-semibold">{{ __('nav.donation_reminder_title') }}</h2>
                <p class="mt-1 text-sm text-stone-600">{{ __('nav.donation_reminder_body', ['month' => now()->translatedFormat('F Y')]) }}</p>
                <div class="mt-5 flex flex-wrap justify-center gap-2">
                    <x-admin.button variant="secondary" @click="$root.close()">{{ __('Close') }}</x-admin.button>
                    <x-admin.button icon="heart" :href="route('dashboard.donate')">{{ __('nav.donate') }}</x-admin.button>
                </div>
            </div>
        </dialog>
    @endif

    {{-- Monthly contribution status. State = icon + word + colour, never colour alone. --}}
    @if ($monthlyStatus)
        @php
            $states = [
                'paid' => ['green', 'check-circle', __('Paid')],
                'due' => ['amber', 'clock', __('Due')],
                'missed' => ['red', 'x-circle', __('Missed')],
            ];
            $missedCount = collect($monthlyStatus)->where('state', 'missed')->count();
        @endphp
        <x-admin.card :title="__('Monthly contribution')" icon="calendar"
                      :description="$missedCount > 0 ? trans_choice(':count month missed|:count months missed', $missedCount, ['count' => $missedCount]) : __('You are up to date. JazakAllahu khairan!')">
            <ul class="-my-2 max-sm:divide-y max-sm:divide-stone-200 sm:my-0 sm:grid sm:grid-cols-3 sm:gap-3 xl:grid-cols-6">
                @foreach ($monthlyStatus as $row)
                    @php [$tone, $icon, $label] = $states[$row['state']]; @endphp
                    <li class="flex min-h-[60px] items-center gap-3 py-2 sm:min-h-[116px] sm:flex-col sm:gap-0 sm:rounded sm:border sm:border-stone-200 sm:p-3 sm:text-center">
                        <span class="min-w-0 flex-1 text-sm font-semibold sm:flex-none">{{ $date($row['month'], 'M Y') }}</span>
                        <x-admin.badge :tone="$tone" :icon="$icon" class="sm:mt-1.5">{{ $label }}</x-admin.badge>
                        @if ($row['state'] !== 'paid')
                            <x-admin.button size="sm" :variant="$row['state'] === 'due' ? 'primary' : 'secondary'" class="sm:mt-2 sm:w-full" :href="route('dashboard.donate', ['month' => $row['key']])"
                                            aria-label="{{ __('Pay for :month', ['month' => $date($row['month'], 'F Y')]) }}">{{ __('Pay') }}</x-admin.button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-admin.card>
    @endif

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 [&>*:first-child]:max-sm:col-span-2">
        <x-admin.stat-card icon="donations" :label="__('Total donated')" :value="$money($giving['lifetime'])" />
        <x-admin.stat-card icon="calendar" :label="__('Donated in :year', ['year' => $date(now(), 'Y')])" :value="$money($giving['this_year'])" />
        <x-admin.stat-card icon="check-circle" :label="__('Successful donations')" :value="$giving['count']" />
    </div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <x-admin.card :title="__('Last donation')" icon="history" flush class="xl:col-span-2">
            @if ($lastDonation)
                <x-slot name="actions">
                    <a href="{{ route('dashboard.donations') }}" class="inline-flex items-center gap-1 rounded text-sm font-semibold text-orange-700 hover:text-orange-800 hover:underline">{{ __('View full history') }}<x-icon name="arrow-right" class="h-4 w-4" /></a>
                </x-slot>
                @include('admin.donations._table', ['donations' => [$lastDonation], 'showDonor' => false, 'detailRoute' => 'dashboard.donations.show'])
            @else
                <x-admin.empty-state compact icon="heart" :title="__('You have not made any donations yet.')">
                    <x-slot name="action"><x-admin.button icon="heart" :href="route('dashboard.donate')">{{ __('Make your first donation') }}</x-admin.button></x-slot>
                </x-admin.empty-state>
            @endif
        </x-admin.card>

        <x-admin.card :title="__('Quick actions')" icon="bolt" flush class="max-lg:hidden">
            <ul class="p-2">
                @foreach ([
                    ['heart', __('nav.donate'), route('dashboard.donate')],
                    ['history', __('Donation History'), route('dashboard.donations')],
                    ['document', __('Yearly statement'), route('dashboard.donations.statement')],
                    ['profile', __('Edit profile'), route('profile.edit')],
                ] as [$icon, $label, $url])
                    <li>
                        <a href="{{ $url }}" class="flex min-h-[44px] items-center gap-3 rounded px-3 py-2 font-medium hover:bg-stone-50">
                            <x-icon :name="$icon" class="h-5 w-5 text-stone-500" /><span class="min-w-0 flex-1">{{ $label }}</span><x-icon name="chevron-right" class="h-4 w-4 text-stone-400" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-admin.card>
    </div>

    @if ($recentPrograms->isNotEmpty())
        <section>
            <div class="mb-3 flex items-center justify-between gap-4">
                <h2 class="text-base font-semibold">{{ __('nav.programs') }}</h2>
                <a href="{{ route('dashboard.programs.index') }}" class="inline-flex items-center gap-1 rounded text-sm font-semibold text-orange-700 hover:text-orange-800 hover:underline">{{ __('programs.browse') }}<x-icon name="arrow-right" class="h-4 w-4" /></a>
            </div>
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($recentPrograms as $program)
                    <x-admin.program-card :program="$program" :href="route('dashboard.programs.show', $program)" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($impactStatistics->isNotEmpty())
        <x-admin.card :title="__('Your support at work')" icon="chart">
            <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach ($impactStatistics as $stat)
                    <div class="flex min-w-0 flex-col-reverse justify-end rounded border border-stone-200 p-4">
                        <dt class="mt-0.5 text-xs text-stone-600">{{ $stat->trans('label') }}</dt>
                        <dd class="break-words text-2xl font-bold tabular-nums">{{ $stat->value }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-admin.card>
    @endif

    @if ($recentNews->isNotEmpty())
        <x-admin.card :title="__('Latest news')" icon="news" flush>
            <x-slot name="actions">
                <a href="{{ route('news.index') }}" class="inline-flex items-center gap-1 rounded text-sm font-semibold text-orange-700 hover:text-orange-800 hover:underline">{{ __('public.home.view_all') }}<x-icon name="arrow-right" class="h-4 w-4" /></a>
            </x-slot>
            <ul class="divide-y divide-stone-200">
                @foreach ($recentNews as $post)
                    <li>
                        <a href="{{ route('news.show', $post) }}" class="flex items-center gap-4 px-5 py-3 hover:bg-stone-50">
                            @if ($post->featured_image)
                                <img src="{{ asset('storage/'.$post->featured_image) }}" alt="" class="h-12 w-16 shrink-0 rounded object-cover">
                            @else
                                <span class="flex h-12 w-16 shrink-0 items-center justify-center rounded bg-stone-100 text-stone-500"><x-icon name="news" /></span>
                            @endif
                            <span class="min-w-0">
                                <span class="line-clamp-2 font-semibold">{{ $post->trans('title') }}</span>
                                <time class="text-xs text-stone-600" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at ? \App\Support\LocalizedDate::format($post->published_at) : '' }}</time>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-admin.card>
    @endif
</x-app-layout>
