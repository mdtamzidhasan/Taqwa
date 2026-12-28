<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold">{{ __('programs.categories') }}</h1>
    </x-slot>

    <div class="max-w-7xl space-y-6">
        <a href="{{ route('admin.programs.index') }}" class="font-semibold text-orange-700">&larr; {{ __('nav.programs') }}</a>

        @if(session('status'))
            <x-alert type="success">{{ session('status') }}</x-alert>
        @endif
        @if($errors->any())
            <x-alert type="error">
                <ul class="list-inside list-disc">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <section class="rounded-xl border border-orange-300 bg-white p-6">
            <h2 class="mb-4 text-lg font-bold">{{ __('programs.new_category') }}</h2>
            <form method="POST" action="{{ route('admin.program-categories.store') }}" class="grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @csrf
                <div>
                    <x-input-label for="new_name_en" :value="__('programs.name_en')" />
                    <x-text-input id="new_name_en" name="name_en" :value="old('name_en')" class="mt-1 w-full" maxlength="180" required />
                </div>
                <div>
                    <x-input-label for="new_name_bn" :value="__('programs.name_bn')" />
                    <x-text-input id="new_name_bn" name="name_bn" :value="old('name_bn')" class="mt-1 w-full" maxlength="180" required />
                </div>
                <div>
                    <x-input-label for="new_sort_order" :value="__('programs.sort_order')" />
                    <x-text-input id="new_sort_order" name="sort_order" type="number" min="0" max="100000" :value="old('sort_order', 0)" class="mt-1 w-full" required />
                </div>
                <x-primary-button>{{ __('programs.save_category') }}</x-primary-button>
            </form>
        </section>

        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
            <table class="data-table min-w-full divide-y divide-gray-200 text-left text-sm">
                <caption class="sr-only">{{ __('programs.categories') }}</caption>
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-5 py-4 font-semibold">{{ __('programs.name_en') }}</th>
                        <th scope="col" class="px-5 py-4 font-semibold">{{ __('programs.name_bn') }}</th>
                        <th scope="col" class="px-5 py-4 font-semibold">{{ __('programs.sort_order') }}</th>
                        <th scope="col" class="px-5 py-4 text-center font-semibold">{{ __('nav.programs') }}</th>
                        <th scope="col" class="px-5 py-4 font-semibold">{{ __('programs.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($categories as $category)
                        <tr class="align-middle">
                            <td class="min-w-[200px] px-5 py-4">
                                <label for="category_en_{{ $category->id }}" class="sr-only">{{ __('programs.name_en') }}</label>
                                <x-text-input :id="'category_en_'.$category->id" :form="'category-update-'.$category->id" name="name_en" :value="$category->name_en" class="w-full" maxlength="180" required />
                            </td>
                            <td class="min-w-[200px] px-5 py-4">
                                <label for="category_bn_{{ $category->id }}" class="sr-only">{{ __('programs.name_bn') }}</label>
                                <x-text-input :id="'category_bn_'.$category->id" :form="'category-update-'.$category->id" name="name_bn" :value="$category->name_bn" class="w-full" maxlength="180" required />
                            </td>
                            <td class="px-5 py-4">
                                <label for="category_sort_{{ $category->id }}" class="sr-only">{{ __('programs.sort_order') }}</label>
                                <x-text-input :id="'category_sort_'.$category->id" :form="'category-update-'.$category->id" name="sort_order" type="number" min="0" max="100000" :value="$category->sort_order" class="w-24" required />
                            </td>
                            <td class="px-5 py-4 text-center font-semibold">{{ $category->programs_count }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-4 whitespace-nowrap">
                                    <form id="category-update-{{ $category->id }}" method="POST" action="{{ route('admin.program-categories.update', $category) }}">
                                        @csrf
                                        @method('PUT')
                                        <x-primary-button>{{ __('programs.save_category') }}</x-primary-button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.program-categories.destroy', $category) }}" x-data @submit="if (!confirm(@js(__('programs.delete_category_confirm')))) $event.preventDefault()">
                                        @csrf
                                        @method('DELETE')
                                        <button class="font-semibold text-red-700 underline" type="submit">{{ __('programs.delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-gray-600">{{ __('programs.category_empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $categories->links() }}
    </div>
</x-admin-layout>
