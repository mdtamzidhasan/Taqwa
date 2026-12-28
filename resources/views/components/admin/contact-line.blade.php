@props(['icon', 'href' => null])

<span class="flex min-w-0 items-center gap-1.5 text-stone-600"><x-icon :name="$icon" class="h-4 w-4 text-stone-500" />@if ($href)<a href="{{ $href }}" class="min-w-0 break-all rounded hover:text-orange-800 hover:underline">{{ $slot }}</a>@else<span class="min-w-0 break-all">{{ $slot }}</span>@endif</span>
