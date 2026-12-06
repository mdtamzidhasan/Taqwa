<x-public-layout
    :title="__('nav.programs')"
    :description="__('public.programs.description')"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <h1 class="text-3xl font-bold text-black">{{ __('nav.programs') }}</h1>

        @if ($categories->isNotEmpty())
            <div class="mt-6 flex flex-wrap gap-2">
                <a href="{{ route('programs.index') }}" class="px-3 py-1.5 rounded-full text-sm {{ $activeCategory === '' ? 'bg-orange-700 text-white border border-orange-700' : 'bg-white text-black border border-gray-300 hover:border-orange-500 hover:text-orange-700' }}">
                    {{ __('public.programs.all') }}
                </a>
                @foreach ($categories as $category)
                    <a href="{{ route('programs.index', ['category' => $category->slug]) }}" class="px-3 py-1.5 rounded-full text-sm {{ $activeCategory === $category->slug ? 'bg-orange-700 text-white border border-orange-700' : 'bg-white text-black border border-gray-300 hover:border-orange-500 hover:text-orange-700' }}">
                        {{ $category->trans('name') }}
                    </a>
                @endforeach
            </div>
        @endif

        @if ($programs->isEmpty())
            <div class="mt-8">
                <x-empty-state
                    :title="__('public.programs.empty_title')"
                    :description="__('public.programs.empty_description')"
                />
            </div>
        @else
            <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($programs as $program)
                    <a href="{{ route('programs.show', $program) }}" class="block rounded-xl border border-gray-200 overflow-hidden hover:shadow-sm">
                        @if ($program->featured_image)
                            <img src="{{ asset('storage/'.$program->featured_image) }}" alt="{{ $program->trans('title') }}" class="h-40 w-full object-cover">
                        @endif
                        <div class="p-6">
                            @if ($program->programCategory)
                                <x-badge color="sand">{{ $program->programCategory->trans('name') }}</x-badge>
                            @endif
                            <h2 class="mt-2 font-semibold text-black">{{ $program->trans('title') }}</h2>
                            @if ($program->trans('excerpt'))
                                <p class="mt-2 text-sm text-black line-clamp-3">{{ $program->trans('excerpt') }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $programs->links() }}
            </div>
        @endif
    </div>
</x-public-layout>
