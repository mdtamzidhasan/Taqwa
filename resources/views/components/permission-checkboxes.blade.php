@props(['groups', 'selected' => [], 'disabledNames' => []])

<div class="space-y-6">
    @foreach ($groups as $groupName => $permissionNames)
        <fieldset class="border border-sand-200 rounded-lg p-4">
            <legend class="px-1 text-sm font-semibold text-sand-900">{{ $groupName }}</legend>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-2">
                @foreach ($permissionNames as $permissionName)
                    @php $isDisabled = in_array($permissionName, $disabledNames, true); @endphp
                    <label class="flex items-center gap-2 text-sm {{ $isDisabled ? 'text-sand-400' : 'text-sand-700' }}">
                        <input
                            type="checkbox"
                            name="permissions[]"
                            value="{{ $permissionName }}"
                            class="rounded border-sand-300 text-primary-700"
                            @checked(in_array($permissionName, $selected, true))
                            @disabled($isDisabled)
                        >
                        {{ $permissionName }}
                    </label>
                @endforeach
            </div>
        </fieldset>
    @endforeach
</div>
