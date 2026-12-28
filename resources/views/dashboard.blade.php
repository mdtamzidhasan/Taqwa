<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-black leading-tight">
            {{ __('nav.dashboard') }}
        </h2>
    </x-slot>

    @php
        $money = fn ($amount) => '৳'.number_format((float) $amount);
    @endphp

    <div class="py-8 px-4 sm:px-6 lg:px-8">
        <div class="max-w-5xl space-y-6">

            @if($recentPrograms->isNotEmpty())
                <section class="rounded-xl border border-gray-200 bg-white p-6">
                    <div class="mb-5 flex items-center justify-between gap-4"><h2 class="text-xl font-bold">{{ __('nav.programs') }}</h2><a href="{{ route('dashboard.programs.index') }}" class="text-sm font-semibold text-orange-700">{{ __('programs.browse') }} &rarr;</a></div>
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3">@foreach($recentPrograms as $program)<x-program-card :program="$program" detail-route="dashboard.programs.show" />@endforeach</div>
                </section>
            @endif

            {{-- Welcome --}}
            <div class="bg-white rounded-xl border border-gray-200 p-6 flex items-center gap-4">
                <div class="h-14 w-14 shrink-0 rounded-full bg-orange-700 text-white flex items-center justify-center text-xl font-bold" aria-hidden="true">
                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <h3 class="text-lg font-bold text-black truncate">{{ __('Assalamu Alaikum, :name', ['name' => $user->name]) }}</h3>
                    <p class="mt-1 text-sm text-black">
                        @if ($user->member_code)
                            {{ __('Member code') }}: <span class="font-semibold">{{ $user->member_code }}</span> &middot;
                        @endif
                        {{ __('Member since') }} {{ \App\Support\LocalizedDate::format($user->approved_at ?? $user->created_at, pattern: 'F Y') }}
                    </p>
                </div>
            </div>

            {{-- Monthly donation reminder (days 1-10 until this month is paid) --}}
            @if ($showDonationReminder)
                {{-- Popup: slides down from the top to the centre after login; the X hides it for this login session --}}
                <div
                    x-data="{
                        key: 'donation-reminder-{{ md5(session()->getId()) }}',
                        open: false,
                        init() {
                            try { if (sessionStorage.getItem(this.key)) return; } catch (e) {}
                            setTimeout(() => this.open = true, 300);
                        },
                        close() {
                            this.open = false;
                            try { sessionStorage.setItem(this.key, '1'); } catch (e) {}
                        },
                    }"
                    x-show="open"
                    x-cloak
                    @keydown.escape.window="close()"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="donation-reminder-title"
                >
                    <div
                        x-show="open"
                        x-transition.opacity.duration.300ms
                        @click="close()"
                        class="absolute inset-0 bg-black/50"
                    ></div>

                    <div
                        x-show="open"
                        x-transition:enter="transition ease-out duration-500"
                        x-transition:enter-start="opacity-0 -translate-y-[60vh] scale-90"
                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                        x-transition:leave-end="opacity-0 -translate-y-10 scale-95"
                        class="relative flex aspect-square w-full max-w-sm flex-col items-center justify-center rounded-2xl bg-white p-8 text-center shadow-2xl"
                    >
                        <div class="mb-4 flex h-16 w-16 animate-bounce items-center justify-center rounded-full bg-amber-100 text-3xl" aria-hidden="true">🔔</div>
                        <h2 id="donation-reminder-title" class="text-xl font-bold text-black">{{ __('nav.donation_reminder_title') }}</h2>
                        <p class="mt-2 text-sm text-gray-700">{{ __('nav.donation_reminder_body', ['month' => now()->translatedFormat('F Y')]) }}</p>
                        <div class="mt-6 flex w-full items-center justify-center gap-3">
                            <a href="{{ route('dashboard.donate') }}" class="inline-flex flex-1 items-center justify-center rounded-lg bg-emerald-700 px-6 py-3 text-sm font-semibold text-white hover:bg-emerald-800">
                                {{ __('nav.donate') }}
                            </a>
                            <button type="button" @click="close()" aria-label="{{ __('Close') }}" title="{{ __('Close') }}"
                                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border-2 border-red-600 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white focus:outline-none focus:ring-2 focus:ring-red-500">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Monthly contribution status (Phase 2). State = icon + word + colour, never colour alone. --}}
            @if ($monthlyStatus)
                @php
                    $states = [
                        'paid' => ['label' => __('Paid'), 'ring' => 'border-green-700', 'badge' => 'bg-green-700', 'icon' => 'M5 13l4 4L19 7'],
                        'due' => ['label' => __('Due'), 'ring' => 'border-orange-500', 'badge' => 'bg-orange-700', 'icon' => 'M12 6v6h4.5'],
                        'missed' => ['label' => __('Missed'), 'ring' => 'border-red-700', 'badge' => 'bg-red-700', 'icon' => 'M6 18L18 6M6 6l12 12'],
                    ];
                    $missedCount = collect($monthlyStatus)->where('state', 'missed')->count();
                @endphp
                <div class="bg-white rounded-xl border border-gray-200">
                    <div class="px-6 py-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-base font-bold text-black">{{ __('Monthly contribution') }}</h3>
                        <p class="text-sm text-black">
                            @if ($missedCount > 0)
                                {{ trans_choice(':count month missed|:count months missed', $missedCount, ['count' => $missedCount]) }}
                            @else
                                {{ __('You are up to date. JazakAllahu khairan!') }}
                            @endif
                        </p>
                    </div>
                    <ul class="p-4 sm:p-6 grid grid-cols-3 sm:grid-cols-6 gap-3">
                        @foreach ($monthlyStatus as $row)
                            @php $state = $states[$row['state']]; @endphp
                            <li class="rounded-lg border-2 {{ $state['ring'] }} p-3 text-center">
                                <div class="text-xs font-semibold text-black">{{ \App\Support\LocalizedDate::format($row['month'], pattern: 'M Y') }}</div>
                                <div class="mx-auto mt-2 h-7 w-7 rounded-full {{ $state['badge'] }} text-white flex items-center justify-center" aria-hidden="true">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $state['icon'] }}" /></svg>
                                </div>
                                <div class="mt-1 text-xs font-semibold text-black">{{ $state['label'] }}</div>
                                @if ($row['state'] !== 'paid')
                                    <a href="{{ route('dashboard.donate', ['month' => $row['key']]) }}"
                                       class="mt-2 inline-block rounded-full bg-orange-700 px-3 py-1 text-xs font-bold text-white hover:bg-orange-800"
                                       aria-label="{{ __('Pay for :month', ['month' => \App\Support\LocalizedDate::format($row['month'], pattern: 'F Y')]) }}">{{ __('Pay') }}</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Giving summary --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-xl border border-gray-200 p-5">
                    <div class="text-sm font-semibold text-black">{{ __('Total donated') }}</div>
                    <div class="mt-2 text-2xl font-bold text-orange-700">{{ $money($giving['lifetime']) }}</div>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 p-5">
                    <div class="text-sm font-semibold text-black">{{ __('Donated in :year', ['year' => \App\Support\LocalizedDate::format(now(), pattern: 'Y')]) }}</div>
                    <div class="mt-2 text-2xl font-bold text-orange-700">{{ $money($giving['this_year']) }}</div>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 p-5">
                    <div class="text-sm font-semibold text-black">{{ __('Successful donations') }}</div>
                    <div class="mt-2 text-2xl font-bold text-orange-700">{{ $giving['count'] }}</div>
                </div>
            </div>

            {{-- Last donation --}}
            <div class="bg-white rounded-xl border border-gray-200">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between gap-4">
                    <h3 class="text-base font-bold text-black">{{ __('Last donation') }}</h3>
                    @if ($lastDonation)
                        <a href="{{ route('dashboard.donations') }}" class="text-sm font-medium text-orange-700 hover:text-orange-800">{{ __('View full history') }} &rarr;</a>
                    @endif
                </div>
                @if ($lastDonation)
                    @include('donations.partials.table', ['donations' => [$lastDonation]])
                @else
                    <div class="p-6 text-center">
                        <p class="text-sm text-black">{{ __('You have not made any donations yet.') }}</p>
                        <a href="{{ route('dashboard.donate') }}" class="mt-4 inline-flex items-center rounded-full bg-orange-700 px-5 py-2 text-sm font-bold text-white hover:bg-orange-800">{{ __('Make your first donation') }}</a>
                    </div>
                @endif
            </div>

            {{-- Quick actions --}}
            <div class="bg-white rounded-xl border border-gray-200 p-6">
                <h3 class="text-base font-bold text-black">{{ __('Quick actions') }}</h3>
                <div class="mt-4 flex flex-wrap gap-3">
                    <a href="{{ route('dashboard.donate') }}" class="inline-flex items-center gap-2 px-5 py-2 rounded-full text-sm font-bold text-white bg-orange-700 hover:bg-orange-800">
                        <x-sidebar-icon name="heart" class="h-4 w-4" /> {{ __('nav.donate') }}
                    </a>
                    @foreach ([['history', __('Donation History'), route('dashboard.donations')], ['audit', __('Yearly statement'), route('dashboard.donations.statement')], ['profile', __('Edit profile'), route('profile.edit')]] as [$icon, $label, $url])
                        <a href="{{ $url }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold text-black bg-white border border-gray-300 hover:border-orange-500 hover:text-orange-700 transition">
                            <x-sidebar-icon :name="$icon" class="h-4 w-4" /> {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Foundation impact (Phase 2) --}}
            @if ($impactStatistics->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-200 p-6">
                    <h3 class="text-base font-bold text-black">{{ __('Your support at work') }}</h3>
                    <dl class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-4 text-center">
                        @foreach ($impactStatistics as $stat)
                            <div class="rounded-lg border border-gray-200 p-4">
                                <dd class="text-2xl font-bold text-orange-700">{{ $stat->value }}</dd>
                                <dt class="mt-1 text-xs text-black">{{ $stat->trans('label') }}</dt>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif

            {{-- Latest news (Phase 2) --}}
            @if ($recentNews->isNotEmpty())
                <div class="bg-white rounded-xl border border-gray-200">
                    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between gap-4">
                        <h3 class="text-base font-bold text-black">{{ __('Latest news') }}</h3>
                        <a href="{{ route('news.index') }}" class="text-sm font-medium text-orange-700 hover:text-orange-800">{{ __('public.home.view_all') }} &rarr;</a>
                    </div>
                    <ul class="divide-y divide-gray-100">
                        @foreach ($recentNews as $post)
                            <li>
                                <a href="{{ route('news.show', $post) }}" class="flex items-center gap-4 px-6 py-3 hover:bg-orange-50 transition">
                                    @if ($post->featured_image)
                                        <img src="{{ asset('storage/'.$post->featured_image) }}" alt="" class="h-12 w-16 shrink-0 rounded object-cover">
                                    @endif
                                    <div class="min-w-0">
                                        <div class="text-sm font-semibold text-black truncate">{{ $post->trans('title') }}</div>
                                        <time class="text-xs text-black" datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at ? \App\Support\LocalizedDate::format($post->published_at) : '' }}</time>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
