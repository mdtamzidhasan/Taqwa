@props(['name' => null])

{{-- Default slot: the main action, always visible. Slot `menu`: everything else, behind the three dots. --}}
<div class="flex items-center gap-1 md:justify-end">
    {{ $slot }}
    @if (isset($menu) && trim($menu) !== '')
        <x-admin.dropdown>
            <x-slot name="trigger">
                <x-admin.button variant="ghost" size="sm" icon="more" :label="$name ? __('admin.more_actions_for', ['name' => $name]) : __('admin.more_actions')" data-tip="{{ __('admin.more_actions') }}" x-bind:aria-expanded="open.toString()" />
            </x-slot>
            {{ $menu }}
        </x-admin.dropdown>
    @endif
</div>
