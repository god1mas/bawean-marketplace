<x-layouts.app title="Dashboard admin" robots="noindex, nofollow">
    <div class="mx-auto w-full max-w-5xl">
        <x-admin-navigation class="mb-6" />
        <x-ui.section-heading description="Ringkasan antrean operasional yang sudah tersedia.">Dashboard admin</x-ui.section-heading>

        <div class="mt-7 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['Laporan menunggu', $counts['reports_pending'], route('admin.reports.index', ['status' => 'pending'])],
                ['Laporan ditinjau', $counts['reports_reviewing'], route('admin.reports.index', ['status' => 'reviewing'])],
                ['Verifikasi menunggu', $counts['verifications_pending'], route('admin.verifications.index', ['status' => 'pending'])],
                ['Verifikasi ditinjau', $counts['verifications_reviewing'], route('admin.verifications.index', ['status' => 'reviewing'])],
                ['Produk ditinjau', $counts['products_pending'], route('admin.products.index', ['moderation_status' => 'pending_review'])],
                ['Produk perlu revisi', $counts['products_revision'], route('admin.products.index', ['moderation_status' => 'revision_required'])],
                ['Produk ditangguhkan', $counts['products_suspended'], route('admin.products.index', ['moderation_status' => 'suspended'])],
                ['Penjual ditangguhkan', $counts['sellers_suspended'], route('admin.sellers.index', ['operational_status' => 'suspended'])],
            ] as [$label, $count, $url])
                <a href="{{ $url }}" class="min-w-0 rounded-md border border-border bg-white p-4 hover:border-primary-700 focus-visible:outline-primary-700">
                    <span class="block break-words text-sm text-muted">{{ $label }}</span>
                    <strong class="mt-2 block text-2xl text-ink">{{ $count }}</strong>
                </a>
            @endforeach
        </div>
    </div>
</x-layouts.app>
