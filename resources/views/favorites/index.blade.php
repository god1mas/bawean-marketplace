<x-layouts.app title="Favorit Saya" robots="noindex,nofollow">
    <header class="border-b border-border pb-6">
        <p class="text-sm font-semibold text-primary-700">Akun</p>
        <h1 class="mt-1 text-2xl font-bold text-ink">Favorit Saya</h1>
        <p class="mt-2 text-muted">Produk aktif yang Anda simpan untuk dilihat kembali.</p>
    </header>

    @if ($products->isEmpty())
        <x-ui.state class="mt-8" type="empty" title="Belum ada produk favorit" description="Simpan produk yang menarik dari katalog atau Pasar Bawean.">
            <x-slot:action><x-ui.action-link href="{{ route('marketplace.search') }}">Cari produk</x-ui.action-link></x-slot:action>
        </x-ui.state>
    @else
        <x-product-grid class="mt-8">
            @foreach ($products as $product)
                <x-public-product-card :product="$product" />
            @endforeach
        </x-product-grid>
        <x-pagination :paginator="$products" class="mt-8" />
    @endif
</x-layouts.app>
