<x-admin-layout :title="__('Permissions')" :breadcrumbs="[[__('Permissions')]]">
    @php
        $cards = collect($groups)->map(fn ($names) => $permissions->whereIn('name', $names));
        $ungrouped = $permissions->whereNotIn('name', collect($groups)->flatten()->all());
        if ($ungrouped->isNotEmpty()) { $cards['Custom'] = $ungrouped; }
    @endphp

    <x-admin.page-header :title="__('Permissions')" :description="__('admin.permissions.description')">
        <x-slot name="actions">
            @can('create', \Spatie\Permission\Models\Permission::class)
                <x-admin.button icon="plus" :href="route('admin.permissions.create')">{{ __('New Permission') }}</x-admin.button>
            @endcan
        </x-slot>
    </x-admin.page-header>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-2">
        @foreach ($cards as $groupName => $items)
            <x-admin.card :title="__($groupName)" flush>
                <x-slot name="actions"><x-admin.badge>{{ trans_choice('admin.permissions.count', $items->count(), ['count' => $items->count()]) }}</x-admin.badge></x-slot>
                <ul class="divide-y divide-stone-200">
                    @foreach ($items as $permission)
                        @php $isSystem = in_array($permission->name, $protected, true); @endphp
                        <li class="flex items-center gap-3 px-5 py-2.5 hover:bg-stone-50">
                            <x-icon :name="$isSystem ? 'lock' : 'key'" class="h-4 w-4 text-stone-500" />
                            <div class="flex min-w-0 flex-1 flex-wrap items-center gap-x-3 gap-y-1">
                                <span class="break-all font-mono text-xs font-medium">{{ $permission->name }}</span>
                                @if ($isSystem)<x-admin.badge>{{ __('System') }}</x-admin.badge>@endif
                            </div>
                            <span class="whitespace-nowrap text-xs text-stone-600">{{ trans_choice('admin.permissions.roles_count', $permission->roles_count, ['count' => $permission->roles_count]) }}</span>
                            @can('update', $permission)
                                <x-admin.button variant="ghost" size="sm" icon="edit" :href="route('admin.permissions.edit', $permission)" :label="__('admin.edit_for', ['name' => $permission->name])" data-tip="{{ __('Edit') }}" />
                            @endcan
                        </li>
                    @endforeach
                </ul>
            </x-admin.card>
        @endforeach
    </div>
</x-admin-layout>
