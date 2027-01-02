@if ($isDashboard)
@include('dashboard.programs.index')
@else
<x-public-layout :title="__('nav.programs')">

    <x-public-heading :title="__('nav.programs')" />
    <div class="mx-auto max-w-7xl px-4 pb-10 pt-6 sm:px-6 lg:px-8">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('programs.index') }}" class="inline-flex items-center rounded-full border px-4 py-2 text-sm max-md:min-h-[44px] {{ $activeCategory === '' ? 'border-orange-700 bg-orange-700 text-white' : 'border-gray-300 text-black' }}">{{ __('public.programs.all') }}</a>

@foreach($categories as $category)<a href="{{ route('programs.index', ['category' => $category->slug]) }}" class="inline-flex items-center rounded-full border px-4 py-2 text-sm max-md:min-h-[44px] {{ $activeCategory === $category->slug ? 'border-orange-700 bg-orange-700 text-white' : 'border-gray-300 text-black' }}">{{ $category->trans('name') }}</a>
@endforeach
        </div>
        <div class="mt-6 grid lg:mt-8 grid-cols-1 gap-8 {{ auth()->check() ? 'xl:grid-cols-4' : '' }}">
            <div class="{{ auth()->check() ? 'xl:col-span-3' : '' }}">

@if($programs->isEmpty())<x-empty-state :title="__('public.programs.empty_title')" :description="__('public.programs.empty_description')" />

@else<div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
@foreach($programs as $program)<x-program-card :program="$program" />
@endforeach</div><div class="mt-8">{{ $programs->links() }}</div>
@endif
            </div>

@auth<div class="self-start xl:sticky xl:top-6"><x-program-donation-card :programs="$donationPrograms" /></div>
@endauth
        </div>
    </div>
</x-public-layout>
@endif
