@props(['label' => 'Memuat…', 'compact' => false])

<div role="status" aria-live="polite" {{ $attributes->class(['inline-flex items-center gap-2 text-muted', 'text-sm' => $compact]) }}>
    <svg aria-hidden="true" @class(['shrink-0 animate-spin motion-reduce:animate-none', 'size-4' => $compact, 'size-5' => ! $compact])
        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
        <circle cx="12" cy="12" r="9" opacity="0.25" />
        <path d="M21 12a9 9 0 0 0-9-9" />
    </svg>
    <span>{{ $label }}</span>
</div>
