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

    <section class="mt-10 border-t border-border pt-8" aria-labelledby="reviews-title">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="reviews-title" class="text-xl font-semibold text-ink">Ulasan komunitas</h2>
                <p class="mt-1 text-sm text-muted">Ulasan menggambarkan pengalaman pengguna, bukan pembelian terverifikasi.</p>
            </div>
            @if ($seller->rating_count > 0)
                <p class="font-semibold text-ink">{{ number_format((float) $seller->rating_average, 1, ',', '.') }}/5 · {{ $seller->rating_count }} ulasan</p>
            @endif
        </div>

        @auth
            @if ($canReview)
                <x-ui.surface class="mt-6 p-4 sm:p-6">
                    <form method="POST" action="{{ route('reviews.store', $seller) }}" class="space-y-5">
                        @csrf
                        <fieldset>
                            <legend class="font-semibold text-ink">Rating <span aria-hidden="true" class="text-danger">*</span></legend>
                            <div class="mt-2 flex flex-wrap gap-3">
                                @foreach (range(1, 5) as $rating)
                                    <label class="inline-flex min-h-11 items-center gap-2 rounded-sm border border-border px-3 focus-within:border-primary-700 focus-within:ring-2 focus-within:ring-primary-100">
                                        <input type="radio" name="rating" value="{{ $rating }}" required aria-describedby="rating-help rating-error" @checked(old('rating') == $rating)>
                                        <span>{{ $rating }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <x-ui.hint id="rating-help">Pilih 1 untuk pengalaman terendah dan 5 untuk pengalaman terbaik.</x-ui.hint>
                            @error('rating')<p id="rating-error" class="mt-2 text-sm text-danger" role="alert">{{ $message }}</p>@enderror
                        </fieldset>
                        <div>
                            <x-ui.label for="comment">Ulasan (opsional)</x-ui.label>
                            <x-ui.textarea id="comment" maxlength="600" :value="is_string(old('comment')) ? old('comment') : ''"
                                :invalid="$errors->has('comment')" :aria-describedby="'comment-help'.($errors->has('comment') ? ' comment-error' : '')" />
                            <x-ui.hint id="comment-help">Maksimal 600 karakter. Jangan sertakan data pribadi.</x-ui.hint>
                            <x-ui.validation-error id="comment-error" :messages="$errors->get('comment')" />
                        </div>
                        <x-ui.button type="submit">Kirim ulasan</x-ui.button>
                    </form>
                </x-ui.surface>
            @elseif ($hasReviewed)
                <x-ui.alert class="mt-6" variant="info">Anda sudah memberikan ulasan untuk penjual ini.</x-ui.alert>
            @elseif ($reviewAvailableAt)
                <x-ui.alert class="mt-6" variant="info">
                    Ulasan dapat diberikan {{ $reviewAvailableAt->locale('id')->diffForHumans() }}, setelah 24 jam sejak Anda menghubungi penjual.
                </x-ui.alert>
            @else
                <x-ui.alert class="mt-6" variant="info">Hubungi penjual melalui WhatsApp terlebih dahulu. Ulasan tersedia setelah 24 jam.</x-ui.alert>
            @endif
        @else
            <p class="mt-6 text-sm text-muted"><a href="{{ route('login') }}" class="font-semibold text-primary-700 hover:underline">Masuk</a> untuk memberikan ulasan setelah menghubungi penjual.</p>
        @endauth

        @if ($reviews->isEmpty())
            <x-ui.state class="mt-6" type="empty" title="Belum ada ulasan" description="Penjual ini belum menerima ulasan komunitas." />
        @else
            <div class="mt-6 divide-y divide-border border-y border-border">
                @foreach ($reviews as $review)
                    <article class="py-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="font-semibold text-ink">{{ $review->reviewer->name }}</h3>
                            <p class="text-sm font-semibold text-primary-800">{{ $review->rating }}/5 <span class="sr-only">bintang</span></p>
                        </div>
                        @if ($review->comment)
                            <p class="mt-2 whitespace-pre-line break-words text-ink">{{ $review->comment }}</p>
                        @endif
                        <p class="mt-2 text-sm text-muted">{{ $review->created_at->locale('id')->diffForHumans() }}</p>
                    </article>
                @endforeach
            </div>
            <x-pagination :paginator="$reviews" class="mt-6" />
        @endif
    </section>
</x-layouts.app>
