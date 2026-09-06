@props([
    'type' => 'empty',
    'title' => null,
    'description' => null,
    'context' => null,
])

@php
    [$defaultTitle, $defaultDescription, $role] = match ($type) {
        'error' => ['Konten belum dapat ditampilkan', 'Silakan coba lagi beberapa saat.', 'alert'],
        'no-results' => ['Hasil tidak ditemukan', $context ? 'Tidak ada hasil untuk “'.$context.'”.' : 'Coba ubah kata kunci atau filter.', 'status'],
        'forbidden' => ['Akses tidak tersedia', 'Anda tidak memiliki akses ke bagian ini.', 'status'],
        default => ['Belum ada data', null, 'status'],
    };
    $displayTitle = $title ?? $defaultTitle;
    $displayDescription = $description ?? $defaultDescription;
@endphp

<section role="{{ $role }}" {{ $attributes->class('mx-auto max-w-lg py-8 text-center') }}>
    <div class="mx-auto flex size-12 items-center justify-center rounded-md bg-surface text-muted">
        <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            @if ($type === 'error')
                <circle cx="12" cy="12" r="9" /><path d="M12 8v5M12 17h.01" />
            @elseif ($type === 'no-results')
                <circle cx="10.5" cy="10.5" r="6.5" /><path d="m16 16 4.5 4.5M8 10.5h5" />
            @elseif ($type === 'forbidden')
                <rect x="5" y="10" width="14" height="11" rx="2" /><path d="M8 10V7a4 4 0 0 1 8 0v3" />
            @else
                <path d="M4 7h16v13H4zM8 7V4h8v3M8 12h8" />
            @endif
        </svg>
    </div>

    @if ($displayTitle)
        <p class="mt-4 break-words text-lg font-semibold text-ink">{{ $displayTitle }}</p>
    @endif
    @if ($displayDescription)
        <p class="mt-2 break-words text-muted">{{ $displayDescription }}</p>
    @endif
    @isset($action)
        <div class="mt-5 flex justify-center">{{ $action }}</div>
    @endisset
</section>
