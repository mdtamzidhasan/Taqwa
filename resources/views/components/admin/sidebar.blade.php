@props(['home', 'groups'])

{{-- groups: [heading => list of [icon, label, url, active, waiting count (optional)]]; empty groups are skipped. --}}
<div class="adm-sidebar-brand flex h-16 shrink-0 items-center gap-2 border-b border-stone-200 px-4">
    <a href="{{ $home }}" class="flex min-w-0 flex-1 items-center gap-3 rounded lg:flex-initial" data-tip="{{ __('nav.app_name') }}" data-tip-rail>
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded bg-orange-50 text-orange-700" aria-hidden="true">
            <svg class="h-6 w-6" viewBox="0 0 32 32" fill="none">
                <path d="M16 3 27 7v8c0 6.3-4.6 10.9-11 14C9.6 25.9 5 21.3 5 15V7l11-4Z" stroke="currentColor" stroke-width="1.5" />
                <path d="M16 22s-7-4.2-7-8.6a3.8 3.8 0 0 1 7-1.9 3.8 3.8 0 0 1 7 1.9c0 4.4-7 8.6-7 8.6Z" fill="currentColor" />
            </svg>
        </span>
        <span class="adm-rail-hide min-w-0 text-sm font-bold leading-tight text-stone-900">{{ __('nav.app_name') }}</span>
    </a>
    <button type="button" x-ref="closeDrawer" @click="closeDrawer()" aria-label="{{ __('admin.close_menu') }}" data-tip="{{ __('admin.close_menu') }}"
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded text-stone-600 hover:bg-stone-100 lg:hidden"><x-icon name="close" /></button>
</div>

<nav class="min-h-0 flex-1 overflow-y-auto px-3 py-4" aria-label="{{ __('nav.menu') }}">
    @foreach ($groups as $heading => $items)
        @continue(! $items)
        <div class="adm-nav-group {{ $loop->first ? '' : 'mt-5' }}">
            <h2 class="adm-rail-hide px-3 pb-1.5 text-xs font-semibold text-stone-500" id="nav-group-{{ $loop->index }}">{{ $heading }}</h2>
            <ul class="space-y-0.5" aria-labelledby="nav-group-{{ $loop->index }}">
                @foreach ($items as $item)
                    @php
                        [$icon, $label, $url, $active] = $item;
                        $waiting = $item[4] ?? 0;
                        $waitingText = $waiting > 99 ? '99+' : (string) $waiting;
                        $waitingText = app()->getLocale() === 'bn' ? \App\Support\BanglaNumerals::convert($waitingText) : $waitingText;
                    @endphp
                    <li>
                        <a href="{{ $url }}" class="adm-nav-link" data-tip="{{ $label }}" data-tip-rail @if ($active) aria-current="page" @endif>
                            <x-icon :name="$icon" /><span class="adm-rail-hide">{{ $label }}</span>
                            @if ($waiting > 0)<span class="adm-nav-badge"><span aria-hidden="true">{{ $waitingText }}</span><span class="sr-only">{{ __('admin.nav.waiting', ['count' => $waitingText]) }}</span></span>@endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>
