@props(['type' => 'button', 'variant' => 'primary'])

@php
    $variantClass = match ($variant) {
        'secondary' => 'ui-button-secondary',
        'ghost' => 'ui-button-ghost',
        'danger' => 'ui-button-danger',
        default => 'ui-button-primary',
    };
@endphp

<button type="{{ $type }}" {{ $attributes->class(['ui-button', $variantClass]) }}>
    {{ $slot }}
</button>
