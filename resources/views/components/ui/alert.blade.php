@props(['variant' => 'info', 'title' => null, 'role' => null])

@php
    [$variantClass, $icon] = match ($variant) {
        'success' => ['border-primary-100 bg-primary-50 text-primary-800', 'check'],
        'warning' => ['border-gold-600 bg-white text-ink', 'warning'],
        'error' => ['border-danger bg-white text-ink', 'error'],
        default => ['border-teal-700 bg-white text-ink', 'info'],
    };
    $semanticRole = $role ?? (in_array($variant, ['warning', 'error'], true) ? 'alert' : 'status');
@endphp

<div role="{{ $semanticRole }}" {{ $attributes->class(['flex gap-3 rounded-sm border px-4 py-3 text-sm', $variantClass]) }}>
    <svg aria-hidden="true" @class(['mt-0.5 size-5 shrink-0', 'text-danger' => $variant === 'error', 'text-gold-600' => $variant === 'warning', 'text-primary-700' => $variant === 'success', 'text-teal-700' => $variant === 'info'])
        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        @if ($icon === 'check')
            <circle cx="12" cy="12" r="9" /><path d="m8 12 2.5 2.5L16 9" />
        @elseif ($icon === 'warning')
            <path d="M10.3 3.6 2.5 17.1A2 2 0 0 0 4.2 20h15.6a2 2 0 0 0 1.7-2.9L13.7 3.6a2 2 0 0 0-3.4 0Z" /><path d="M12 9v4M12 17h.01" />
        @elseif ($icon === 'error')
            <circle cx="12" cy="12" r="9" /><path d="m9 9 6 6M15 9l-6 6" />
        @else
            <circle cx="12" cy="12" r="9" /><path d="M12 11v5M12 8h.01" />
        @endif
    </svg>
    <div class="min-w-0">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div @class(['break-words', 'mt-1' => $title])>{{ $slot }}</div>
    </div>
</div>
