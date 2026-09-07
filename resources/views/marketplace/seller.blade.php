@php
    use App\Enums\SellerType;
    use App\Enums\SellerVerificationStatus;

    $location = collect([$seller->village, $seller->district])->filter()->join(', ');
    $isVerifiedMerchant = $seller->seller_type === SellerType::Merchant
        && $seller->verification_status === SellerVerificationStatus::Verified;
@endphp

<x-layouts.app :title="$seller->display_name" :description="$metaDescription">
    <nav aria-label="Breadcrumb" class="mb-6 flex items-center gap-2 text-sm text-muted">
        <a href="{{ route('home') }}" class="hover:text-primary-800 hover:underline">Beranda</a>
        <span aria-hidden="true">/</span>
        <span aria-current="page" class="min-w-0 truncate text-ink">{{ $seller->display_name }}</span>
    </nav>

    <header class="border-b border-border pb-8">
        <x-seller-identity
            as="h1"
            :name="$seller->display_name"
            :location="$location"
            :verified="$isVerifiedMerchant"
            :rating="$seller->rating_count > 0 ? $seller->rating_average : null"
            :rating-count="$seller->rating_count > 0 ? $seller->rating_count : null"
            class="text-lg"
        />
        <p class="mt-3 text-sm font-semibold text-primary-800">{{ $seller->seller_type === SellerType::Merchant ? 'UMKM' : 'Penjual pribadi' }}</p>
        @if ($seller->bio)
            <p class="mt-4 max-w-3xl whitespace-pre-line break-words leading-7 text-muted">{{ $seller->bio }}</p>
        @endif
    </header>

    <section class="mt-8" aria-labelledby="seller-products-title">
        <div class="flex items-center justify-between gap-4">
            <h2 id="seller-products-title" class="text-xl font-semibold text-ink">Produk aktif</h2>
            <p class="shrink-0 text-sm text-muted">{{ $products->total() }} produk</p>
        </div>

        @if ($products->isEmpty())
            <x-ui.state type="empty" title="Belum ada produk aktif" description="Produk penjual ini akan tampil di sini." />
        @else
            <x-product-grid class="mt-4">
                @foreach ($products as $product)
                    <x-public-product-card :product="$product" />
                @endforeach
            </x-product-grid>

            <x-pagination :paginator="$products" class="mt-8" />
        @endif
    </section>
</x-layouts.app>
