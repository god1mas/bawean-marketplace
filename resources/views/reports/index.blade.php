<x-layouts.app title="Laporan Saya" robots="noindex,nofollow">
    <header class="border-b border-border pb-6">
        <p class="text-sm font-semibold text-primary-700">Akun</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">Laporan Saya</h1>
        <p class="mt-2 text-muted">Status laporan yang Anda kirim dengan akun ini.</p>
    </header>

    @if ($reports->isEmpty())
        <x-ui.state class="mt-8" type="empty" title="Belum ada laporan" description="Laporan yang Anda kirim saat login akan tampil di sini." />
    @else
        <div class="mt-8 divide-y divide-border border-y border-border">
            @foreach ($reports as $report)
                <article class="grid gap-3 py-5 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-start">
                    <div class="min-w-0">
                        <h2 class="break-words font-semibold text-ink">{{ $report->product?->title ?? 'Produk tidak lagi tersedia' }}</h2>
                        <p class="mt-1 break-all text-sm text-muted">Nomor laporan: {{ $report->report_number }}</p>
                        <p class="mt-2 text-sm text-ink">{{ $report->reason->label() }}</p>
                        <p class="mt-1 text-sm text-muted">Dikirim {{ $report->created_at->locale('id')->diffForHumans() }}</p>
                        @if ($report->status->isTerminal() && filled($report->resolution))
                            <p class="mt-3 rounded-sm bg-surface px-3 py-2 text-sm text-ink"><span class="font-semibold">Hasil:</span> {{ $report->resolution }}</p>
                        @endif
                    </div>
                    <x-ui.badge :variant="$report->status->badgeVariant()">{{ $report->status->label() }}</x-ui.badge>
                </article>
            @endforeach
        </div>
        <x-pagination :paginator="$reports" class="mt-8" />
    @endif
</x-layouts.app>
