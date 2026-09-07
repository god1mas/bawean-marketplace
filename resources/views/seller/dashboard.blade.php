@php
    use App\Enums\ProductStatus;

    $total = (int) $counts->sum();
    $drafts = (int) ($counts[ProductStatus::Draft->value] ?? 0);
    $active = (int) ($counts[ProductStatus::Active->value] ?? 0);
@endphp

<x-layouts.app title="Dashboard penjual" robots="noindex, nofollow">
    @if ($errors->any())
        <x-ui.alert variant="error" class="mb-6" title="Tindakan belum dapat diproses" tabindex="-1" x-data x-init="$el.focus()">
            {{ $errors->first() }}
        </x-ui.alert>
    @endif

    <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="text-sm font-semibold text-primary-700">Workspace penjual</p>
            <h1 class="mt-1 text-2xl font-bold text-ink md:text-3xl">Halo, {{ $profile->display_name }}</h1>
            <p class="mt-2 text-muted">Kelola listing dan lihat pekerjaan yang perlu dilanjutkan.</p>
        </div>
        <x-ui.action-link variant="primary" href="{{ route('seller.products.create') }}">Tambah produk</x-ui.action-link>
    </div>

    <dl class="mt-8 grid gap-3 sm:grid-cols-3">
        <div class="rounded-md border border-border bg-white p-4">
            <dt class="text-sm text-muted">Semua produk</dt>
            <dd class="mt-1 text-2xl font-bold text-ink">{{ $total }}</dd>
        </div>
        <div class="rounded-md border border-border bg-white p-4">
            <dt class="text-sm text-muted">Draft</dt>
            <dd class="mt-1 text-2xl font-bold text-ink">{{ $drafts }}</dd>
        </div>
        <div class="rounded-md border border-border bg-white p-4">
            <dt class="text-sm text-muted">Aktif</dt>
            <dd class="mt-1 text-2xl font-bold text-ink">{{ $active }}</dd>
        </div>
    </dl>

    <section class="mt-10" aria-labelledby="recent-products-title">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <x-ui.section-heading id="recent-products-title" description="Produk terbaru dari profil penjual Anda.">Produk terbaru</x-ui.section-heading>
            @if ($recentProducts->isNotEmpty())
                <x-ui.action-link href="{{ route('seller.products.index') }}">Lihat semua</x-ui.action-link>
            @endif
        </div>

        @if ($recentProducts->isEmpty())
            <x-ui.state class="mt-4" title="Belum ada produk" description="Buat draft produk pertama Anda untuk mulai menyiapkan listing.">
                <x-slot:action>
                    <x-ui.action-link variant="primary" href="{{ route('seller.products.create') }}">Tambah produk</x-ui.action-link>
                </x-slot:action>
            </x-ui.state>
        @else
            <div class="mt-3 border-t border-border">
                @foreach ($recentProducts as $product)
                    <x-seller-product-row :product="$product" />
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.app>
