@php
    use App\Enums\CategoryMarketplaceScope;
    use App\Enums\SellerType;
    use App\Enums\SellerVerificationStatus;

    $categoryHref = static fn ($category) => match ($category->marketplace_scope) {
        CategoryMarketplaceScope::Umkm => route('marketplace.umkm', ['category' => $category->slug]),
        CategoryMarketplaceScope::Pasar => route('marketplace.pasar', ['category' => $category->slug]),
        default => route('marketplace.search', ['q' => $category->name, 'category' => $category->slug]),
    };
    $sellerProfile = auth()->user()?->sellerProfile;
    $isVerifiedMerchant = $sellerProfile?->seller_type === SellerType::Merchant
        && $sellerProfile->verification_status === SellerVerificationStatus::Verified;
@endphp

<x-layouts.app description="Temukan produk UMKM dan barang dari masyarakat Bawean dalam satu marketplace lokal.">
    <section class="flex min-h-44 items-center rounded-md bg-primary-800 px-5 py-7 text-white sm:px-8 md:min-h-48 md:px-10" aria-labelledby="home-title">
        <div class="max-w-2xl">
            <p class="text-sm font-semibold text-primary-100">Produk lokal, lebih mudah ditemukan</p>
            <h1 id="home-title" class="mt-2 text-3xl font-bold leading-10 md:text-4xl md:leading-11">Bawean Marketplace</h1>
            <p class="mt-2 max-w-xl text-primary-100">Temukan produk UMKM dan barang dari masyarakat Sangkapura dan Tambak.</p>
        </div>
    </section>

    <form method="GET" action="{{ route('marketplace.search') }}" class="mt-4 border-b border-border pb-6" role="search">
        <x-ui.label for="home-search">Cari produk di Bawean</x-ui.label>
        <div class="mt-2 flex flex-col gap-2 sm:flex-row">
            <x-ui.input id="home-search" name="q" type="search" maxlength="100" placeholder="Contoh: kerupuk ikan atau tas anyaman" class="min-w-0 flex-1" />
            <x-ui.button type="submit" class="w-full shrink-0 sm:w-auto">Cari produk</x-ui.button>
        </div>
    </form>

    <section class="mt-8" aria-labelledby="marketplace-spaces-title">
        <x-ui.section-heading id="marketplace-spaces-title" description="Pilih ruang yang sesuai dengan kebutuhan Anda.">Jelajahi marketplace</x-ui.section-heading>
        <div class="mt-4 grid gap-3 md:grid-cols-2 md:gap-4">
            <x-ui.surface as="article" class="flex min-w-0 items-start gap-4 p-4 md:p-5">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-md bg-primary-50 text-primary-800" aria-hidden="true">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 10h16v10H4zM3 10l2-6h14l2 6M8 14v6M16 14v6" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-lg font-bold text-ink"><a href="{{ route('marketplace.umkm') }}" class="hover:text-primary-800 hover:underline">Katalog UMKM</a></h2>
                    <p class="mt-1 text-sm text-muted">Produk dari merchant Bawean yang telah terverifikasi.</p>
                    <a href="{{ route('marketplace.umkm') }}" class="mt-3 inline-flex min-h-11 items-center font-semibold text-primary-700 hover:text-primary-800 hover:underline">Lihat Katalog UMKM</a>
                </div>
            </x-ui.surface>

            <x-ui.surface as="article" class="flex min-w-0 items-start gap-4 p-4 md:p-5">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-md bg-primary-50 text-primary-800" aria-hidden="true">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 6h18M5 6l1 14h12l1-14M9 10v6M15 10v6" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-lg font-bold text-ink"><a href="{{ route('marketplace.pasar') }}" class="hover:text-primary-800 hover:underline">Pasar Bawean</a></h2>
                    <p class="mt-1 text-sm text-muted">Barang baru dan bekas yang ditawarkan masyarakat Bawean.</p>
                    <a href="{{ route('marketplace.pasar') }}" class="mt-3 inline-flex min-h-11 items-center font-semibold text-primary-700 hover:text-primary-800 hover:underline">Lihat Pasar Bawean</a>
                </div>
            </x-ui.surface>
        </div>
    </section>

    @if ($categories->isNotEmpty())
        <section class="mt-10" aria-labelledby="categories-title">
            <x-ui.section-heading id="categories-title" description="Temukan produk berdasarkan kategori aktif.">Jelajahi kategori</x-ui.section-heading>
            <ul class="mt-4 flex flex-wrap gap-2">
                @foreach ($categories as $category)
                    <li>
                        <a href="{{ $categoryHref($category) }}" class="inline-flex min-h-11 max-w-full items-center rounded-sm border border-border bg-white px-4 text-sm font-semibold text-ink hover:border-primary-700 hover:bg-primary-50 hover:text-primary-800">
                            <span class="truncate">{{ $category->name }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="mt-10" aria-labelledby="umkm-preview-title">
        <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-end sm:justify-between sm:gap-4">
            <x-ui.section-heading id="umkm-preview-title" description="Produk terbaru dari merchant terverifikasi.">Produk UMKM terbaru</x-ui.section-heading>
            <a href="{{ route('marketplace.umkm') }}" class="shrink-0 text-sm font-semibold text-primary-700 hover:text-primary-800 hover:underline">Lihat semua UMKM</a>
        </div>

        @if ($umkmProducts->isEmpty())
            <x-ui.state type="empty" title="Belum ada produk UMKM aktif" description="Produk merchant yang tersedia akan tampil di sini." class="py-6" />
        @else
            <x-product-grid class="mt-4">
                @foreach ($umkmProducts as $product)
                    <x-public-product-card :product="$product" />
                @endforeach
            </x-product-grid>
        @endif
    </section>

    <section class="mt-10" aria-labelledby="pasar-preview-title">
        <div class="flex flex-col items-start gap-3 sm:flex-row sm:items-end sm:justify-between sm:gap-4">
            <x-ui.section-heading id="pasar-preview-title" description="Listing terbaru dari masyarakat Bawean.">Terbaru di Pasar Bawean</x-ui.section-heading>
            <a href="{{ route('marketplace.pasar') }}" class="shrink-0 text-sm font-semibold text-primary-700 hover:text-primary-800 hover:underline">Lihat semua Pasar</a>
        </div>

        @if ($pasarProducts->isEmpty())
            <x-ui.state type="empty" title="Belum ada listing Pasar aktif" description="Barang yang tersedia akan tampil di sini." class="py-6" />
        @else
            <x-product-grid layout="list" class="mt-4">
                @foreach ($pasarProducts as $product)
                    <x-public-product-card :product="$product" layout="row" />
                @endforeach
            </x-product-grid>
        @endif
    </section>

    <aside class="mt-10 border-y border-border py-6" aria-labelledby="trust-title">
        <div class="grid gap-5 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
            <div>
                <h2 id="trust-title" class="text-lg font-bold text-ink">Periksa informasi sebelum menghubungi penjual</h2>
                <p class="mt-1 text-muted">Lihat harga, lokasi, kondisi barang, dan status verifikasi yang tersedia pada setiap listing.</p>
            </div>
            <a href="{{ route('marketplace.search') }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700 hover:text-primary-800 hover:underline">Mulai mencari produk</a>
        </div>
    </aside>

    <section class="mt-10 rounded-md bg-surface px-5 py-6 md:flex md:items-center md:justify-between md:gap-8 md:px-8" aria-labelledby="seller-cta-title">
        <div class="max-w-2xl">
            @if ($isVerifiedMerchant)
                <h2 id="seller-cta-title" class="text-xl font-bold text-ink">Kelola usaha Anda di Bawean Marketplace</h2>
                <p class="mt-2 text-muted">Tambah produk baru atau kelola listing yang sudah Anda tayangkan.</p>
            @elseif ($sellerProfile)
                <h2 id="seller-cta-title" class="text-xl font-bold text-ink">Kelola produk Anda</h2>
                <p class="mt-2 text-muted">Tambah produk baru atau kelola listing yang sudah Anda tayangkan.</p>
            @else
                <h2 id="seller-cta-title" class="text-xl font-bold text-ink">Punya produk untuk ditawarkan?</h2>
                <p class="mt-2 text-muted">Aktifkan profil penjual untuk mulai menyiapkan produk Anda di Bawean Marketplace.</p>
            @endif
        </div>
        <x-ui.action-link href="{{ route('seller.profile.create') }}" variant="secondary" class="mt-4 w-full shrink-0 md:mt-0 md:w-auto">
            {{ $sellerProfile ? 'Buka workspace penjual' : 'Mulai berjualan' }}
        </x-ui.action-link>
    </section>
</x-layouts.app>
