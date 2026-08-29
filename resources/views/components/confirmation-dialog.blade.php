@props([
    'name',
    'title',
    'action' => null,
    'method' => 'post',
    'confirmText' => 'Confirm',
    'cancelText' => 'Cancel',
])

<x-modal :name="$name" maxWidth="md">
    <div class="p-6">
        <h2 class="text-lg font-semibold text-sand-900">
            {{ $title }}
        </h2>

        <div class="mt-2 text-sm text-sand-600">
            {{ $slot }}
        </div>

        <div class="mt-6 flex justify-end gap-3">
            <x-secondary-button x-on:click="$dispatch('close')">
                {{ $cancelText }}
            </x-secondary-button>

            @if ($action)
                <form method="post" action="{{ $action }}">
                    @csrf
                    @if (strtolower($method) !== 'post')
                        @method($method)
                    @endif

                    <x-button variant="danger" type="submit">
                        {{ $confirmText }}
                    </x-button>
                </form>
            @endif
        </div>
    </div>
</x-modal>
