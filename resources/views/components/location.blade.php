@props(['name'])

<span {{ $attributes->class('inline-flex min-w-0 items-start gap-1 text-sm text-muted') }}>
    <svg aria-hidden="true" class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z" /><circle cx="12" cy="10" r="2" />
    </svg>
    <span class="min-w-0 break-words">{{ $name }}</span>
</span>
