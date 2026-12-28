@props(['value'])

{{-- Percentage change with a direction icon, so it never relies on colour alone. --}}
<span class="inline-flex items-center gap-1 font-semibold {{ $value >= 0 ? 'text-green-800' : 'text-red-800' }}"><x-icon :name="$value >= 0 ? 'trend-up' : 'trend-down'" class="h-3.5 w-3.5" /><span class="sr-only">{{ $value >= 0 ? __('admin.increase') : __('admin.decrease') }}</span>{{ abs($value) }}%</span>
