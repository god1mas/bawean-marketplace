@props(['value', 'count' => null, 'label' => 'Penilaian penjual'])

<span aria-label="{{ $label }}: {{ $value }} dari 5{{ $count !== null ? ', '.$count.' ulasan' : '' }}"
    {{ $attributes->class('inline-flex items-center gap-1 text-sm text-muted') }}>
    <svg aria-hidden="true" class="size-4 shrink-0 text-gold-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="m12 2.8 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-2.9L6.4 20l1.1-6.2L3 9.4l6.2-.9Z" />
    </svg>
    <span class="font-semibold text-ink">{{ $value }}</span>
    @if ($count !== null)
        <span>({{ $count }})</span>
    @endif
</span>
