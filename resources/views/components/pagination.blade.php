@props(['paginator'])

@if ($paginator->hasPages())
    <nav {{ $attributes->class('flex items-center justify-between gap-3') }} aria-label="Navigasi halaman">
        @if ($paginator->onFirstPage())
            <span class="ui-button ui-button-secondary cursor-not-allowed opacity-50" aria-disabled="true">Sebelumnya</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="ui-button ui-button-secondary" rel="prev">Sebelumnya</a>
        @endif

        <span class="text-center text-sm text-muted">
            Halaman <span class="font-semibold text-ink">{{ $paginator->currentPage() }}</span>
            dari <span class="font-semibold text-ink">{{ $paginator->lastPage() }}</span>
        </span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="ui-button ui-button-secondary" rel="next">Berikutnya</a>
        @else
            <span class="ui-button ui-button-secondary cursor-not-allowed opacity-50" aria-disabled="true">Berikutnya</span>
        @endif
    </nav>
@endif
