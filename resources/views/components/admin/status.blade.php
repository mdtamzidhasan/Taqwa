@props(['value', 'label' => null])

{{-- The one place that decides how a status looks: tone + icon + word, never colour alone. --}}
@php
    $value = $value instanceof \BackedEnum ? $value->value : (string) $value;
    [$tone, $icon] = match ($value) {
        'paid', 'approved', 'published', 'completed', 'active', 'replied' => ['green', 'check-circle'],
        'pending', 'under_review', 'pending_review', 'initiated' => ['amber', 'clock'],
        'new' => ['amber', 'envelope'],
        'failed', 'rejected', 'suspended' => ['red', 'x-circle'],
        'refunded' => ['blue', 'refund'],
        'draft' => ['grey', 'pencil'],
        'cancelled' => ['grey', 'ban'],
        'archived' => ['grey', 'archive'],
        'read' => ['grey', 'eye'],
        'system', 'protected' => ['grey', 'lock'],
        default => ['grey', 'minus'],
    };
@endphp

<x-admin.badge :tone="$tone" :icon="$icon" {{ $attributes }}>{{ $label ?? __(ucfirst(str_replace('_', ' ', $value))) }}</x-admin.badge>
