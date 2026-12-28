<x-admin-layout :title="__('programs.categories')" :breadcrumbs="[[__('nav.programs'), route('admin.programs.index')], [__('programs.categories')]]">
    <x-admin.page-header :title="__('programs.categories')" :description="__('admin.categories.description')" :back="route('admin.programs.index')" :backLabel="__('nav.programs')" />

    <x-admin.card :title="__('programs.new_category')" icon="plus">
        <form method="POST" action="{{ route('admin.program-categories.store') }}" class="grid items-start gap-4 md:grid-cols-2 xl:grid-cols-[1fr_1fr_160px_auto]">
            @csrf
            <x-admin.input id="new_name_en" name="name_en" :label="__('programs.name_en')" :value="old('name_en')" maxlength="180" required />
            <x-admin.input id="new_name_bn" name="name_bn" :label="__('programs.name_bn')" :value="old('name_bn')" maxlength="180" required />
            <x-admin.input id="new_sort_order" name="sort_order" type="number" min="0" max="100000" :label="__('programs.sort_order')" :hint="__('admin.categories.order_hint')" :value="old('sort_order', 0)" required />
            <x-admin.button type="submit" icon="plus" class="md:mt-[26px]">{{ __('programs.save_category') }}</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.card flush>
        @if ($categories->isEmpty())
            <x-admin.empty-state icon="tag" :title="__('programs.category_empty')" />
        @else
            <x-admin.table :caption="__('programs.categories')">
                <x-slot name="head">
                    <x-admin.th>{{ __('programs.name_en') }}</x-admin.th>
                    <x-admin.th>{{ __('programs.name_bn') }}</x-admin.th>
                    <x-admin.th>{{ __('programs.sort_order') }}</x-admin.th>
                    <x-admin.th align="right">{{ __('nav.programs') }}</x-admin.th>
                    <x-admin.th align="right">{{ __('programs.actions') }}</x-admin.th>
                </x-slot>
                @foreach ($categories as $category)
                    @php $formId = 'category-update-'.$category->id; @endphp
                    <tr role="row">
                        @foreach (['en', 'bn'] as $locale)
                            <x-admin.td field :label="__('programs.name_'.$locale)" class="md:w-[32%]">
                                <input id="category_{{ $locale }}_{{ $category->id }}" form="{{ $formId }}" name="name_{{ $locale }}" value="{{ $category->{'name_'.$locale} }}" aria-label="{{ __('programs.name_'.$locale) }}" class="adm-control" maxlength="180" required>
                            </x-admin.td>
                        @endforeach
                        <x-admin.td field :label="__('programs.sort_order')">
                            <input id="category_sort_{{ $category->id }}" form="{{ $formId }}" name="sort_order" type="number" min="0" max="100000" value="{{ $category->sort_order }}" aria-label="{{ __('programs.sort_order') }}" class="adm-control md:w-24" required>
                        </x-admin.td>
                        <x-admin.td :label="__('nav.programs')" align="right" class="font-semibold">{{ $category->programs_count }}</x-admin.td>
                        <x-admin.td actions>
                            <x-admin.row-actions :name="$category->name_en">
                                <form id="{{ $formId }}" method="POST" action="{{ route('admin.program-categories.update', $category) }}">
                                    @csrf
                                    @method('PUT')
                                    <x-admin.button type="submit" variant="secondary" size="sm" icon="check">{{ __('admin.categories.save_short') }}<span class="sr-only">{{ $category->name_en }}</span></x-admin.button>
                                </form>
                                <x-slot name="menu">
                                    <form method="POST" action="{{ route('admin.program-categories.destroy', $category) }}"
                                          data-confirm="{{ __('programs.delete_category_confirm') }}" data-confirm-title="{{ __('admin.categories.delete_title') }}" data-confirm-button="{{ __('programs.delete') }}">
                                        @csrf
                                        @method('DELETE')
                                        <x-admin.dropdown-item icon="trash" danger>{{ __('programs.delete') }}</x-admin.dropdown-item>
                                    </form>
                                </x-slot>
                            </x-admin.row-actions>
                        </x-admin.td>
                    </tr>
                @endforeach
            </x-admin.table>
        @endif
    </x-admin.card>

    <x-admin.pagination :paginator="$categories" />
</x-admin-layout>
