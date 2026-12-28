@php
    $link = 'inline-flex h-9 min-w-[36px] items-center justify-center rounded border px-2 text-sm font-medium';
    $idle = 'border-stone-300 bg-white text-stone-700 hover:border-stone-400 hover:bg-stone-50 hover:text-stone-900';
    $off = 'cursor-not-allowed border-stone-200 bg-stone-50 text-stone-500';
@endphp

<nav aria-label="{{ __('Pagination Navigation') }}" class="flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-stone-600">{{ __('admin.showing', ['from' => $paginator->firstItem() ?? 0, 'to' => $paginator->lastItem() ?? 0, 'total' => $paginator->total()]) }}</p>

    @if ($paginator->hasPages())
        <ul class="flex items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="{{ $link }} {{ $off }}" aria-disabled="true"><x-icon name="chevron-left" class="h-4 w-4" /><span class="sr-only">{{ __('admin.previous_page') }}</span></span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('admin.previous_page') }}" data-tip="{{ __('admin.previous_page') }}" class="{{ $link }} {{ $idle }}"><x-icon name="chevron-left" class="h-4 w-4" /></a>
                @endif
            </li>
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="hidden px-1 text-stone-600 sm:block" aria-hidden="true">{{ $element }}</li>
                @else
                    @foreach ($element as $page => $url)
                        <li @class(['hidden sm:block' => $page !== $paginator->currentPage()])>
                            @if ($page === $paginator->currentPage())
                                <span aria-current="page" class="{{ $link }} border-orange-700 bg-orange-50 font-semibold text-orange-800">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}" class="{{ $link }} {{ $idle }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('admin.next_page') }}" data-tip="{{ __('admin.next_page') }}" class="{{ $link }} {{ $idle }}"><x-icon name="chevron-right" class="h-4 w-4" /></a>
                @else
                    <span class="{{ $link }} {{ $off }}" aria-disabled="true"><x-icon name="chevron-right" class="h-4 w-4" /><span class="sr-only">{{ __('admin.next_page') }}</span></span>
                @endif
            </li>
        </ul>
    @endif
</nav>
