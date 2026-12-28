@props(['label' => null, 'align' => 'left', 'primary' => false, 'actions' => false, 'field' => false])

<td role="cell" @if ($label) data-label="{{ $label }}" @endif {{ $attributes->class(['is-right' => $align === 'right', 'is-primary' => $primary, 'is-actions' => $actions, 'is-field' => $field]) }}>{{ $slot }}</td>
