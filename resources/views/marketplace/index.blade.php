@php
    use App\Enums\CatalogSort;
    use App\Enums\ProductListingSpace;

    $isUmkm = $space === ProductListingSpace::Umkm;
    $routeName = $isUmkm ? 'marketplace.umkm' : 'marketplace.pasar';
    $title = $isUmkm ? 'Katalog UMKM' : 'Pasar Bawean';
    $description = $isUmkm
        ? 'Temukan produk dari UMKM Bawean yang telah terverifikasi.'
        : 'Temukan barang baru dan bekas dari masyarakat Bawean.';
@endphp

<x-layouts.app :title="$title" :description="$description">
    <header class="max-w-3xl">
        <h1 class="text-2xl font-bold text-ink md:text-3xl">{{ $title }}</h1>
        <p class="mt-2 text-muted">{{ $description }}</p>
    </header>

    <form method="GET" action="{{ route($routeName) }}" class="mt-6 grid gap-4 border-y border-border py-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] lg:items-end" aria-label="Filter produk">
        <div>
            <x-ui.label for="category">Kategori</x-ui.label>
            <x-ui.select id="category" name="category" class="mt-2">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}" @selected($selectedCategory === $category->slug)>{{ $category->name }}</option>
                @endforeach
            </x-ui.select>
        </div>

        <div>
            <x-ui.label for="sort">Urutkan</x-ui.label>
            <x-ui.select id="sort" name="sort" class="mt-2">
                <option value="{{ CatalogSort::Latest->value }}" @selected($selectedSort === CatalogSort::Latest)>Terbaru</option>
                <option value="{{ CatalogSort::PriceAscending->value }}" @selected($selectedSort === CatalogSort::PriceAscending)>Harga terendah</option>
                <option value="{{ CatalogSort::PriceDescending->value }}" @selected($selectedSort === CatalogSort::PriceDescending)>Harga tertinggi</option>
            </x-ui.select>
        </div>

        <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-1">
            <x-ui.button type="submit">Terapkan</x-ui.button>
            @if ($selectedCategory !== null || $selectedSort !== CatalogSort::Latest)
                <x-ui.action-link href="{{ route($routeName) }}">Hapus filter</x-ui.action-link>
            @endif
        </div>
    </form>

    <div class="mt-6 flex items-center justify-between gap-4">
        <h2 class="text-lg font-semibold text-ink">Produk tersedia</h2>
        <p class="shrink-0 text-sm text-muted">{{ $products->total() }} produk</p>
    </div>

    @if ($products->isEmpty())
        @if ($selectedCategory !== null)
            <x-ui.state type="no-results" title="Produk tidak ditemukan" description="Tidak ada produk pada kategori yang dipilih.">
                <x-slot:action>
                    <x-ui.action-link href="{{ route($routeName) }}">Hapus filter</x-ui.action-link>
                </x-slot:action>
            </x-ui.state>
        @else
            <x-ui.state type="empty" title="Belum ada produk aktif" description="Produk yang tersedia akan tampil di sini." />
        @endif
    @else
        <x-product-grid :layout="$isUmkm ? 'grid' : 'list'" class="mt-4">
            @foreach ($products as $product)
                <x-public-product-card :product="$product" :layout="$isUmkm ? 'card' : 'row'" />
            @endforeach
        </x-product-grid>

        @if ($products->hasPages())
            <x-pagination :paginator="$products" class="mt-8" />
        @endif
    @endif
</x-layouts.app>
