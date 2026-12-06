@props(['groups', 'selected' => [], 'disabledNames' => []])

<div class="space-y-6">
    @foreach ($groups as $groupName => $permissionNames)
        <fieldset class="border border-gray-200 rounded-lg p-4">
            <legend class="px-1 text-sm font-semibold text-black">{{ $groupName }}</legend>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-2">
                @foreach ($permissionNames as $permissionName)
                    @php $isDisabled = in_array($permissionName, $disabledNames, true); @endphp
                    <label class="flex items-center gap-2 text-sm {{ $isDisabled ? 'text-black' : 'text-black' }}">
                        <input
                            type="checkbox"
                            name="permissions[]"
                            value="{{ $permissionName }}"
                            class="rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500"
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
