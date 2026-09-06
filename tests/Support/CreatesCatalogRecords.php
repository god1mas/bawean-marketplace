<?php

namespace Tests\Support;

use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductCondition;
use App\Enums\ProductListingSpace;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Str;

trait CreatesCatalogRecords
{
    protected function createSeller(?User $user = null): SellerProfile
    {
        $user ??= User::factory()->create();
        $profile = $user->sellerProfile()->make([
            'display_name' => 'Penjual pengujian',
            'whatsapp_number' => '+6281234567890',
            'district' => 'Sangkapura',
            'village' => 'Sawahmulya',
        ]);
        $profile->slug = 'penjual-'.Str::lower(Str::random(8));
        $profile->seller_policy_accepted_at = now();
        $profile->seller_policy_version = 'v1-dev';
        $profile->save();

        return $profile;
    }

    protected function createCategory(CategoryMarketplaceScope $scope = CategoryMarketplaceScope::All): Category
    {
        return Category::create([
            'name' => 'Kategori pengujian',
            'slug' => 'kategori-'.Str::lower(Str::random(8)),
            'marketplace_scope' => $scope,
        ]);
    }

    protected function createProduct(
        SellerProfile $seller,
        ?Category $category = null,
        ProductListingSpace $space = ProductListingSpace::Pasar,
    ): Product {
        $product = $seller->products()->make([
            'category_id' => ($category ?? $this->createCategory())->id,
            'listing_space' => $space,
            'title' => 'Produk pengujian',
            'description' => 'Deskripsi produk yang cukup untuk pengujian domain.',
            'price' => 125000,
            'condition' => ProductCondition::New,
            'district' => 'Sangkapura',
            'village' => 'Sawahmulya',
            'fulfillment_modes' => ['cod'],
        ]);
        $product->slug = 'produk-'.Str::lower(Str::random(8));
        $product->save();

        return $product;
    }

    protected function createProductImage(
        Product $product,
        string $path = 'products/testing/image.webp',
        bool $primary = false,
        int $sortOrder = 0,
    ): ProductImage {
        $image = $product->images()->make([
            'alt_text' => 'Foto produk pengujian',
            'sort_order' => $sortOrder,
        ]);
        $image->disk = 'public';
        $image->path = $path;
        $image->is_primary = $primary;
        $image->save();

        return $image;
    }
}
