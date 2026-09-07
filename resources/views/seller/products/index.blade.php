@php
    use App\Enums\ProductListingSpace;
    use App\Enums\ProductStatus;
@endphp

<x-layouts.app title="Produk saya" robots="noindex, nofollow">
    @if ($errors->any())
        <x-ui.alert variant="error" class="mb-6" title="Tindakan belum dapat diproses" tabindex="-1" x-data x-init="$el.focus()">
            {{ $errors->first() }}
        </x-ui.alert>
    @endif

    <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-ink md:text-3xl">Produk saya</h1>
            <p class="mt-2 text-muted">Hanya listing milik {{ $seller->display_name }} yang tampil di sini.</p>
        </div>
        <x-ui.action-link variant="primary" href="{{ route('seller.products.create') }}">Tambah produk</x-ui.action-link>
    </div>

    <form method="GET" action="{{ route('seller.products.index') }}" class="mt-7 grid gap-4 border-y border-border py-5 sm:grid-cols-2 lg:grid-cols-4" aria-label="Filter produk saya">
        <div>
            <x-ui.label for="q">Cari produk</x-ui.label>
            <x-ui.input id="q" name="q" type="search" maxlength="100" :value="$search ?? ''" placeholder="Nama produk" />
        </div>
        <div>
            <x-ui.label for="status">Status</x-ui.label>
            <x-ui.select id="status" name="status">
                <option value="">Semua status</option>
                @foreach (ProductStatus::cases() as $status)
                    @php($label = match ($status) { ProductStatus::Draft => 'Draft', ProductStatus::Active => 'Aktif', ProductStatus::OutOfStock => 'Stok habis', ProductStatus::Sold => 'Terjual', ProductStatus::Expired => 'Kedaluwarsa', ProductStatus::Archived => 'Diarsipkan' })
                    <option value="{{ $status->value }}" @selected($selectedStatus === $status)>{{ $label }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <div>
            <x-ui.label for="space">Ruang pasar</x-ui.label>
            <x-ui.select id="space" name="space">
                <option value="">Semua ruang</option>
                <option value="{{ ProductListingSpace::Pasar->value }}" @selected($selectedSpace === ProductListingSpace::Pasar)>Pasar Bawean</option>
                <option value="{{ ProductListingSpace::Umkm->value }}" @selected($selectedSpace === ProductListingSpace::Umkm)>UMKM</option>
            </x-ui.select>
        </div>
        <div>
            <x-ui.label for="category">Kategori</x-ui.label>
            <x-ui.select id="category" name="category">
                <option value="">Semua kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($selectedCategory === $category->id)>{{ $category->name }}</option>
                @endforeach
            </x-ui.select>
        </div>
        <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-4">
            <x-ui.button type="submit">Terapkan filter</x-ui.button>
            @if ($search || $selectedStatus || $selectedSpace || $selectedCategory)
                <x-ui.action-link href="{{ route('seller.products.index') }}">Hapus filter</x-ui.action-link>
            @endif
        </div>
    </form>

    <div class="mt-6 flex items-center justify-between gap-4">
        <h2 class="text-lg font-semibold text-ink">Daftar produk</h2>
        <p class="text-sm text-muted">{{ $products->total() }} produk</p>
    </div>

    @if ($products->isEmpty())
        <x-ui.state class="mt-5" :type="$search || $selectedStatus || $selectedSpace || $selectedCategory ? 'no-results' : 'empty'"
            :title="$search || $selectedStatus || $selectedSpace || $selectedCategory ? 'Produk tidak ditemukan' : 'Belum ada produk'"
            :description="$search || $selectedStatus || $selectedSpace || $selectedCategory ? 'Coba ubah pencarian atau filter.' : 'Buat draft produk pertama Anda.'">
            <x-slot:action>
                @if ($search || $selectedStatus || $selectedSpace || $selectedCategory)
                    <x-ui.action-link href="{{ route('seller.products.index') }}">Hapus filter</x-ui.action-link>
                @else
                    <x-ui.action-link variant="primary" href="{{ route('seller.products.create') }}">Tambah produk</x-ui.action-link>
                @endif
            </x-slot:action>
        </x-ui.state>
    @else
        <div class="mt-3 border-t border-border">
            @foreach ($products as $product)
                <x-seller-product-row :product="$product" />
            @endforeach
        </div>
        @if ($products->hasPages())
            <x-pagination :paginator="$products" class="mt-8" />
        @endif
    @endif
</x-layouts.app>
