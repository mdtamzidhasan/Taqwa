@props(['action'])

{{-- Readable label and tone for an audit entry, with the original key underneath. Unknown keys fall back to the key itself. --}}
@php
    $verb = \Illuminate\Support\Str::afterLast($action, '.');
    [$tone, $icon] = match (true) {
        in_array($verb, ['approved', 'published'], true) => ['green', 'check-circle'],
        in_array($verb, ['rejected', 'login_failed', 'login_blocked'], true) => ['red', 'x-circle'],
        $verb === 'deleted' => ['red', 'trash'],
        $verb === 'submitted' => ['amber', 'send'],
        $verb === 'created' => ['grey', 'plus'],
        $verb === 'archived' => ['grey', 'archive'],
        $verb === 'login' => ['grey', 'login'],
        $verb === 'logout' => ['grey', 'logout'],
        str_contains($verb, 'password') => ['grey', 'key'],
        str_ends_with($verb, '_synced') => ['grey', 'shield'],
        default => ['grey', 'pencil'],
    };
    $key = 'admin.audit.actions.'.$action;
    $label = \Illuminate\Support\Facades\Lang::has($key) && is_string(__($key)) ? __($key) : \Illuminate\Support\Str::headline(str_replace('.', ' ', $action));
@endphp

<div {{ $attributes }}>
    <x-admin.badge :tone="$tone" :icon="$icon">{{ $label }}</x-admin.badge>
    <div class="mt-1 break-all font-mono text-xs text-stone-600">{{ $action }}</div>
</div>
