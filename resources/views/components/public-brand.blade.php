@props(['overlay' => false])

<a href="{{ route('home') }}" class="inline-flex shrink-0 items-center gap-2.5 rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500" aria-label="Taqwa Welfare Foundation — {{ __('nav.home') }}">
    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border sm:h-11 sm:w-11 {{ $overlay ? 'border-white/20 bg-white/10 text-orange-400' : 'border-primary-900 bg-primary-900 text-orange-400' }}" aria-hidden="true">
        <svg class="h-6 w-6 sm:h-7 sm:w-7" viewBox="0 0 32 32" fill="none">
            <path d="M16 3 27 7v8c0 6.3-4.6 10.9-11 14C9.6 25.9 5 21.3 5 15V7l11-4Z" stroke="currentColor" stroke-width="1.5" />
            <path d="M16 22s-7-4.2-7-8.6a3.8 3.8 0 0 1 7-1.9 3.8 3.8 0 0 1 7 1.9c0 4.4-7 8.6-7 8.6Z" fill="currentColor" />
        </svg>
    </span>
    <span class="public-wordmark {{ $overlay ? 'text-white' : 'text-primary-950' }}" lang="en">
        <span class="public-wordmark-title">Taqwa</span>
        <span class="public-wordmark-subtitle">Welfare Foundation</span>
    </span>
</a>
