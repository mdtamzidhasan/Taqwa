<x-app-layout :title="__('nav.programs')" :breadcrumbs="[[__('nav.programs')]]">
    <x-admin.page-header :title="__('nav.programs')" :description="__('member-area.programs.description')" />

    @php $filters = $categories->mapWithKeys(fn ($category) => [$category->slug => $category->trans('name')])->prepend(__('public.programs.all'), ''); @endphp
    <nav class="flex flex-wrap gap-2" aria-label="{{ __('programs.categories') }}">
        @foreach ($filters as $slug => $label)
            <a href="{{ route('dashboard.programs.index', $slug === '' ? [] : ['category' => $slug]) }}" @if ($activeCategory === (string) $slug) aria-current="true" @endif
               class="inline-flex min-h-[36px] items-center rounded border px-3 py-1.5 text-sm font-medium {{ $activeCategory === (string) $slug ? 'border-orange-700 bg-orange-50 text-orange-800' : 'border-stone-300 bg-white text-stone-700 hover:border-stone-400 hover:text-stone-900' }}">{{ $label }}</a>
        @endforeach
    </nav>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-4">
        <div class="min-w-0 space-y-6 xl:col-span-3">
            @if ($programs->isEmpty())
                <x-admin.card flush>
                    <x-admin.empty-state icon="programs" :title="__('public.programs.empty_title')" :description="__('public.programs.empty_description')" />
                </x-admin.card>
            @else
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 2xl:grid-cols-3">
                    @foreach ($programs as $program)
                        <x-admin.program-card :program="$program" :href="route('dashboard.programs.show', $program)" />
                    @endforeach
                </div>
                <x-admin.pagination :paginator="$programs" />
            @endif
        </div>

        <x-admin.program-donation-card :programs="$donationPrograms" class="xl:sticky xl:top-24" />
    </div>
</x-app-layout>
