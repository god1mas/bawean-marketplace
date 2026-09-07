@props(['product', 'layout' => 'card'])

@php
    use App\Enums\ProductCondition;
    use App\Enums\SellerVerificationStatus;
    use Illuminate\Support\Facades\Storage;

    $seller = $product->sellerProfile;
    $image = $product->primaryImage;
    $location = collect([$product->village, $product->district])->filter()->join(', ');
    $sellerLocation = collect([$seller->village, $seller->district])->filter()->join(', ');
    $condition = match ($product->condition) {
        ProductCondition::New => 'Baru',
        ProductCondition::Used => 'Bekas',
        default => null,
    };
    $rating = $seller->rating_count > 0 ? $seller->rating_average : null;
@endphp

<x-product-card
    :name="$product->title"
    :price="'Rp'.number_format($product->price, 0, ',', '.')"
    :location="$location"
    :image="$image ? Storage::disk($image->disk)->url($image->path) : null"
    :image-alt="$image?->alt_text ?: 'Foto '.$product->title"
    :href="route('marketplace.product', $product->slug)"
    :condition="$product->listing_space->value === 'pasar' ? $condition : null"
    :layout="$layout"
    {{ $attributes }}
>
    <x-slot:seller>
        <x-seller-identity
            :name="$seller->display_name"
            :location="$sellerLocation"
            :verified="$seller->verification_status === SellerVerificationStatus::Verified"
            :rating="$rating"
            :rating-count="$rating === null ? null : $seller->rating_count"
            :href="route('marketplace.seller', $seller->slug)"
        />
    </x-slot:seller>
</x-product-card>
