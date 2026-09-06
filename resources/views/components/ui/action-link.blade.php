@props(['variant' => 'secondary'])

@php
    $variantClass = match ($variant) {
        'primary' => 'ui-button-primary',
        'ghost' => 'ui-button-ghost',
        'danger' => 'ui-button-danger',
        default => 'ui-button-secondary',
    };
@endphp

<a {{ $attributes->class(['ui-button', $variantClass]) }}>{{ $slot }}</a>
