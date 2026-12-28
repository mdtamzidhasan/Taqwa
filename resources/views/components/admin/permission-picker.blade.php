@props(['groups', 'selected' => []])

{{-- Grouped permission checkboxes with a live count per group. --}}
<div class="grid grid-cols-1 gap-4 md:grid-cols-2 2xl:grid-cols-3">
    @foreach ($groups as $groupName => $permissionNames)
        <fieldset class="min-w-0 rounded-lg border border-stone-200 bg-white shadow-sm"
                  x-data="{ count: 0, sync() { this.count = $root.querySelectorAll('input:checked').length } }" x-init="sync()" @change="sync()">
            <legend class="sr-only">{{ __($groupName) }}</legend>
            <div class="flex items-center justify-between gap-3 border-b border-stone-200 px-5 py-3" aria-hidden="true">
                <span class="text-base font-semibold">{{ __($groupName) }}</span>
                <x-admin.badge><span x-text="count">{{ count(array_intersect($permissionNames, $selected)) }}</span>/{{ count($permissionNames) }} {{ __('admin.roles.selected') }}</x-admin.badge>
            </div>
            <div class="grid gap-0.5 p-2">
                @foreach ($permissionNames as $permissionName)
                    <label class="flex min-h-[36px] cursor-pointer items-center gap-3 rounded px-3 py-1.5 hover:bg-stone-50">
                        <input type="checkbox" name="permissions[]" value="{{ $permissionName }}" class="adm-check" @checked(in_array($permissionName, $selected, true))>
                        <span class="min-w-0 break-all font-mono text-xs">{{ $permissionName }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
    @endforeach
</div>
