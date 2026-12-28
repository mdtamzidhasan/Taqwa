@props(['align' => 'left'])

<th scope="col" role="columnheader" {{ $attributes->class(['is-right' => $align === 'right']) }}>{{ $slot }}</th>
