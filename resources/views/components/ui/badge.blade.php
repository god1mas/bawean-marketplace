@props(['variant' => 'neutral'])

@php
    $variantClass = match ($variant) {
        'success' => 'border-primary-100 bg-primary-50 text-primary-800',
        'warning' => 'border-gold-600 bg-white text-ink',
        'danger' => 'border-danger bg-white text-danger',
        default => 'border-border bg-surface text-muted',
    };
@endphp

<span {{ $attributes->class(['inline-flex min-h-6 items-center rounded-sm border px-2 py-0.5 text-xs font-semibold leading-4', $variantClass]) }}>{{ $slot }}</span>
