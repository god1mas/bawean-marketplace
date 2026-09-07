@php
    use App\Enums\CatalogSort;
    use App\Enums\ProductListingSpace;

    $pageTitle = $search ? 'Hasil pencarian untuk “'.$search.'”' : 'Cari produk';
@endphp

<x-layouts.app :title="$pageTitle" description="Cari produk UMKM dan barang dari masyarakat Bawean.">
    <header class="max-w-3xl">
        <h1 class="text-2xl font-bold text-ink md:text-3xl">Cari</h1>
        <p class="mt-2 text-muted">Cari produk UMKM dan barang dari masyarakat Bawean.</p>
    </header>

    <form method="GET" action="{{ route('marketplace.search') }}" class="mt-6 grid gap-4 border-y border-border py-4 md:grid-cols-2 lg:grid-cols-4 lg:items-end" role="search">
        <div class="md:col-span-2 lg:col-span-4">
            <x-ui.label for="q">Produk, kategori, atau penjual</x-ui.label>
            <x-ui.input id="q" name="q" type="search" :value="$search" maxlength="100" class="mt-2" placeholder="Contoh: kerupuk ikan atau tas anyaman" />
        </div>

        <div>
            <x-ui.label for="space">Ruang pasar</x-ui.label>
            <x-ui.select id="space" name="space" class="mt-2">
                <option value="">Semua ruang</option>
                <option value="{{ ProductListingSpace::Umkm->value }}" @selected($space === ProductListingSpace::Umkm)>UMKM</option>
                <option value="{{ ProductListingSpace::Pasar->value }}" @selected($space === ProductListingSpace::Pasar)>Pasar</option>
            </x-ui.select>
        </div>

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

        <div class="flex flex-wrap gap-2">
            <x-ui.button type="submit">Cari produk</x-ui.button>
            @if ($search !== null)
                <x-ui.action-link href="{{ route('marketplace.search') }}">Bersihkan</x-ui.action-link>
            @endif
        </div>
    </form>

    @if ($products === null)
        <x-ui.state type="empty" title="Mulai pencarian" description="Masukkan nama produk, kategori, atau nama penjual." />
    @else
        <div class="mt-6 flex items-center justify-between gap-4">
            <h2 class="min-w-0 break-words text-lg font-semibold text-ink">Hasil untuk “{{ $search }}”</h2>
            <p class="shrink-0 text-sm text-muted">{{ $products->total() }} produk</p>
        </div>

        @if ($products->isEmpty())
            <x-ui.state type="no-results" :context="$search">
                <x-slot:action>
                    <x-ui.action-link href="{{ route('marketplace.search') }}">Cari ulang</x-ui.action-link>
                </x-slot:action>
            </x-ui.state>
        @else
            <x-product-grid class="mt-4">
                @foreach ($products as $product)
                    <x-public-product-card :product="$product" />
                @endforeach
            </x-product-grid>

            <x-pagination :paginator="$products" class="mt-8" />
        @endif
    @endif
</x-layouts.app>
