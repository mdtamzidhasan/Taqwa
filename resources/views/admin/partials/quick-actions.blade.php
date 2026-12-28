{{-- Expects $quickActions: list of [icon, label, url]. --}}
<x-admin.card :title="__('Quick actions')" icon="bolt" flush :class="$class ?? ''">
    <ul class="grid gap-1 p-2">
        @foreach ($quickActions as [$icon, $label, $url])
            <li>
                <a href="{{ $url }}" class="flex min-h-[44px] items-center gap-3 rounded px-3 py-2 text-sm font-medium text-stone-900 hover:bg-stone-100">
                    <x-icon :name="$icon" class="h-5 w-5 text-stone-500" /><span class="min-w-0 flex-1">{{ $label }}</span><x-icon name="chevron-right" class="h-4 w-4 text-stone-400" />
                </a>
            </li>
        @endforeach
    </ul>
</x-admin.card>
