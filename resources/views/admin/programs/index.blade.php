<x-admin-layout :title="__('nav.programs')" :breadcrumbs="[[__('nav.programs')]]">
    <x-admin.page-header :title="__('programs.manage')" :description="__('admin.programs.description')">
        <x-slot name="actions">
            @can('category.manage')
                <x-admin.button variant="secondary" icon="tag" :href="route('admin.program-categories.index')">{{ __('programs.categories') }}</x-admin.button>
            @endcan
            @can('program.create')
                <x-admin.button icon="plus" :href="route('admin.programs.create')">{{ __('programs.create') }}</x-admin.button>
            @endcan
        </x-slot>
    </x-admin.page-header>

    <x-admin.card flush>
        @if ($programs->isEmpty())
            <x-admin.empty-state icon="programs" :title="__('programs.no_programs')" />
        @else
            <x-admin.table :caption="__('nav.programs')">
                <x-slot name="head">
                    <x-admin.th>{{ __('programs.title_en') }}</x-admin.th>
                    <x-admin.th>{{ __('programs.category') }}</x-admin.th>
                    <x-admin.th>{{ __('programs.status') }}</x-admin.th>
                    <x-admin.th align="right"><span class="sr-only">{{ __('admin.actions') }}</span></x-admin.th>
                </x-slot>
                @foreach ($programs as $program)
                    @php $status = $program->status->value; @endphp
                    <tr role="row">
                        <x-admin.td primary>
                            <div>
                                <div class="font-semibold">{{ $program->title_en }}</div>
                                <div class="mt-0.5 text-xs text-stone-600">{{ $program->title_bn }}</div>
                            </div>
                        </x-admin.td>
                        <x-admin.td :label="__('programs.category')">{{ $program->programCategory?->trans('name') ?? '—' }}</x-admin.td>
                        <x-admin.td :label="__('programs.status')"><x-admin.status :value="$status" /></x-admin.td>
                        <x-admin.td actions>
                            <x-admin.row-actions :name="$program->title_en">
                                @can('program.update')
                                    <x-admin.button variant="secondary" size="sm" icon="edit" :href="route('admin.programs.edit', $program)">{{ __('Edit') }}<span class="sr-only">{{ $program->title_en }}</span></x-admin.button>
                                @endcan
                                <x-slot name="menu">
                                    @if ($status === 'published')
                                        <x-admin.dropdown-item icon="eye" :href="route('programs.show', $program)">{{ __('programs.details') }}</x-admin.dropdown-item>
                                    @endif
                                    @can('program.archive')
                                        @if ($status !== 'archived')
                                            <form method="POST" action="{{ route('admin.programs.archive', $program) }}"
                                                  data-confirm="{{ __('programs.archive_confirm') }}" data-confirm-title="{{ __('admin.programs.archive_title') }}" data-confirm-button="{{ __('programs.archive') }}">
                                                @csrf
                                                <x-admin.dropdown-item icon="archive" danger>{{ __('programs.archive') }}</x-admin.dropdown-item>
                                            </form>
                                        @endif
                                    @endcan
                                </x-slot>
                            </x-admin.row-actions>
                        </x-admin.td>
                    </tr>
                @endforeach
            </x-admin.table>
        @endif
    </x-admin.card>

    <x-admin.pagination :paginator="$programs" />
</x-admin-layout>
