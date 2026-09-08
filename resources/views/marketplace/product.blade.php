@php
    use App\Enums\ProductCondition;
    use App\Enums\ProductListingSpace;
    use App\Enums\ProductStatus;
    use App\Enums\SellerType;
    use App\Enums\SellerVerificationStatus;
    use Illuminate\Support\Facades\Storage;

    $isUmkm = $product->listing_space === ProductListingSpace::Umkm;
    $marketplaceRoute = $isUmkm ? 'marketplace.umkm' : 'marketplace.pasar';
    $marketplaceName = $isUmkm ? 'Katalog UMKM' : 'Pasar Bawean';
    $location = collect([$product->village, $product->district])->filter()->join(', ');
    $seller = $product->sellerProfile;
    $sellerLocation = collect([$seller->village, $seller->district])->filter()->join(', ');
    $images = $product->images->map(fn ($image) => [
        'src' => Storage::disk($image->disk)->url($image->path),
        'alt' => $image->alt_text ?: 'Foto '.$product->title,
    ])->values();
    $firstImage = $images->first();
    $condition = match ($product->condition) {
        ProductCondition::New => 'Baru',
        ProductCondition::Used => 'Bekas',
        default => null,
    };
    $fulfillmentLabels = collect($product->fulfillment_modes)->map(fn ($mode) => match ($mode) {
        'cod' => 'COD',
        'pickup' => 'Ambil di lokasi',
        'local_delivery' => 'Pengantaran lokal',
        default => null,
    })->filter();
@endphp

<x-layouts.app :title="$product->title" :description="$metaDescription">
    <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-2 text-sm text-muted">
        <a href="{{ route('home') }}" class="hover:text-primary-800 hover:underline">Beranda</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route($marketplaceRoute) }}" class="hover:text-primary-800 hover:underline">{{ $marketplaceName }}</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page" class="min-w-0 truncate text-ink">{{ $product->title }}</span>
    </nav>

    <article class="grid gap-8 lg:grid-cols-12">
        <section aria-label="Foto produk" class="min-w-0 lg:col-span-7"
            @if ($images->isNotEmpty()) x-data="{ activeImage: @js($firstImage) }" @endif>
            @if ($images->isNotEmpty())
                <div class="aspect-4/3 overflow-hidden rounded-md bg-surface">
                    <img src="{{ $firstImage['src'] }}" alt="{{ $firstImage['alt'] }}" class="size-full object-cover"
                        x-bind:src="activeImage.src" x-bind:alt="activeImage.alt">
                </div>

                @if ($images->count() > 1)
                    <div class="mt-3 grid grid-cols-4 gap-2 sm:grid-cols-6" aria-label="Pilihan foto">
                        @foreach ($images as $index => $image)
                            <button type="button" class="aspect-4/3 min-h-11 overflow-hidden rounded-sm border border-border focus-visible:border-primary-700"
                                x-on:click="activeImage = @js($image)" aria-label="Tampilkan foto {{ $index + 1 }}">
                                <img src="{{ $image['src'] }}" alt="" class="size-full object-cover" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            @else
                <x-product-image :alt="'Foto '.$product->title" />
            @endif
        </section>

        <div class="min-w-0 lg:col-span-5">
            <div class="flex flex-wrap gap-2">
                <x-ui.badge>{{ $marketplaceName }}</x-ui.badge>
                @if (! $isUmkm && $condition)
                    <x-ui.badge>{{ $condition }}</x-ui.badge>
                @endif
            </div>

            <h1 class="mt-3 break-words text-2xl font-bold text-ink md:text-3xl">{{ $product->title }}</h1>
            <p class="mt-3 text-2xl font-bold text-primary-800 tabular-nums">Rp{{ number_format($product->price, 0, ',', '.') }}</p>
            <x-location :name="$location" class="mt-3" />

            @if ($product->status === ProductStatus::OutOfStock)
                <x-ui.alert class="mt-5" variant="warning" title="Stok sedang habis">
                    Produk ini masih dapat dilihat, tetapi saat ini belum tersedia.
                </x-ui.alert>
            @elseif ($product->status === ProductStatus::Sold)
                <x-ui.alert class="mt-5" variant="warning" title="Produk sudah terjual">
                    Listing ini tetap tersedia sebagai informasi, tetapi produk tidak lagi ditawarkan.
                </x-ui.alert>
            @endif

            @if ($product->status === ProductStatus::Active)
                <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                    <form method="POST" action="{{ route('marketplace.product.contact', $product) }}" class="flex-1"
                        x-data="{ submitting: false }" x-on:submit="submitting = true">
                        @csrf
                        <x-ui.button type="submit" class="w-full" x-bind:disabled="submitting" x-bind:aria-disabled="submitting.toString()">
                            <span x-show="! submitting">Hubungi via WhatsApp</span>
                            <span x-cloak x-show="submitting">Membuka WhatsApp…</span>
                        </x-ui.button>
                    </form>

                    @auth
                        <form method="POST" action="{{ $isFavorite ? route('favorites.destroy', $product) : route('favorites.store', $product) }}">
                            @csrf
                            @if ($isFavorite)
                                @method('DELETE')
                            @endif
                            <x-ui.button type="submit" variant="secondary" class="w-full" :aria-pressed="$isFavorite ? 'true' : 'false'">
                                {{ $isFavorite ? 'Hapus dari favorit' : 'Simpan ke favorit' }}
                            </x-ui.button>
                        </form>
                    @else
                        <x-ui.action-link href="{{ route('login') }}" variant="secondary">Simpan ke favorit</x-ui.action-link>
                    @endauth
                </div>
                <p class="mt-2 text-sm text-muted">Percakapan dan transaksi berlangsung di luar platform melalui WhatsApp.</p>
            @endif

            <dl class="mt-6 grid gap-3 border-y border-border py-4 text-sm sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                <div>
                    <dt class="text-muted">Kategori</dt>
                    <dd class="mt-1 font-semibold text-ink">{{ $product->category->name }}</dd>
                </div>
                @if ($product->stock_quantity !== null)
                    <div>
                        <dt class="text-muted">Stok</dt>
                        <dd class="mt-1 font-semibold text-ink">{{ $product->stock_quantity }}{{ $product->unit ? ' '.$product->unit : '' }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-muted">Diperbarui</dt>
                    <dd class="mt-1 font-semibold text-ink">{{ $product->updated_at->locale('id')->diffForHumans() }}</dd>
                </div>
            </dl>

            @if ($fulfillmentLabels->isNotEmpty())
                <section class="mt-6" aria-labelledby="fulfillment-title">
                    <h2 id="fulfillment-title" class="font-semibold text-ink">Cara menerima barang</h2>
                    <ul class="mt-2 flex flex-wrap gap-2">
                        @foreach ($fulfillmentLabels as $label)
                            <li><x-ui.badge variant="neutral">{{ $label }}</x-ui.badge></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </article>

    <div class="mt-8 grid gap-8 border-t border-border pt-8 lg:grid-cols-12">
        <section class="lg:col-span-7" aria-labelledby="description-title">
            <h2 id="description-title" class="text-xl font-semibold text-ink">Deskripsi produk</h2>
            <p class="mt-3 whitespace-pre-line break-words leading-7 text-ink">{{ $product->description }}</p>
        </section>

        <section class="lg:col-span-5" aria-labelledby="seller-title">
            <h2 id="seller-title" class="text-xl font-semibold text-ink">Penjual</h2>
            <x-ui.surface class="mt-3 p-4">
                <x-seller-identity
                    :name="$seller->display_name"
                    :location="$sellerLocation"
                    :verified="$seller->verification_status === SellerVerificationStatus::Verified"
                    :rating="$seller->rating_count > 0 ? $seller->rating_average : null"
                    :rating-count="$seller->rating_count > 0 ? $seller->rating_count : null"
                    :href="route('marketplace.seller', $seller->slug)"
                />
                <p class="mt-3 text-sm text-muted">{{ $seller->seller_type === SellerType::Merchant ? 'UMKM' : 'Penjual pribadi' }}</p>
            </x-ui.surface>
        </section>
    </div>

    <div class="mt-8 border-t border-border pt-6 text-sm text-muted">
        Menemukan informasi yang berisiko atau tidak sesuai?
        <a href="{{ route('reports.create', $product) }}" class="inline-flex min-h-11 items-center font-semibold text-danger hover:underline">
            Laporkan produk
        </a>
    </div>
</x-layouts.app>
