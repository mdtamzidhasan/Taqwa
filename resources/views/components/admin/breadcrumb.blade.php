@props(['home', 'items' => []])

{{-- items: list of [label, url|null]; the last one is the current page. --}}
<nav aria-label="{{ __('admin.breadcrumb') }}" {{ $attributes->merge(['class' => 'min-w-0']) }}>
    <ol class="flex min-w-0 items-center gap-1.5 text-sm">
        <li class="shrink-0">
            <a href="{{ $home }}" aria-label="{{ __('nav.dashboard') }}" data-tip="{{ __('nav.dashboard') }}" class="flex h-8 w-8 items-center justify-center rounded text-stone-600 hover:bg-stone-100 hover:text-stone-900"><x-icon name="home" class="h-4 w-4" /></a>
        </li>
        @foreach ($items as [$label, $url])
            <li class="flex items-center gap-1.5 {{ ($loop->last && $loop->count < 3) || $loop->iteration === 2 ? 'min-w-0' : 'shrink-0' }}">
                <x-icon name="chevron-right" class="h-3.5 w-3.5 shrink-0 text-stone-400" />
                @if ($url && ! $loop->last)
                    <a href="{{ $url }}" title="{{ $label }}" class="truncate rounded text-stone-600 hover:text-orange-800 hover:underline">{{ $label }}</a>
                @else
                    <span title="{{ $label }}" class="truncate font-medium text-stone-900" @if ($loop->last) aria-current="page" @endif>{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
