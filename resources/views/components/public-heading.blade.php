@props(['title', 'lead' => null, 'width' => 'max-w-7xl'])

{{-- Page title. Phones and tablets get the green band of the home page; from lg up it is plain text. --}}
<div class="max-lg:bg-primary-900">
    <div class="{{ $width }} mx-auto px-4 py-7 sm:px-6 lg:px-8 lg:pb-0 lg:pt-16">
        <h1 class="break-words text-[1.625rem] font-bold leading-snug text-white lg:text-3xl lg:text-black">{{ $title }}</h1>
        <span class="mt-3 block h-1 w-12 rounded-full bg-orange-500 lg:hidden" aria-hidden="true"></span>
        @if ($lead)
            <p class="mt-3 text-[0.9375rem] leading-relaxed text-white/85 lg:mt-2 lg:text-sm lg:text-black">{{ $lead }}</p>
        @endif
    </div>
</div>
