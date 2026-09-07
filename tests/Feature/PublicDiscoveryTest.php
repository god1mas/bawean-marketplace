<?php

namespace Tests\Feature;

use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductCondition;
use App\Enums\ProductListingSpace;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class PublicDiscoveryTest extends TestCase
{
    use CreatesCatalogRecords;
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_search_is_public_and_empty_query_does_not_browse_the_entire_catalog(): void
    {
        $product = $this->publicProduct(
            $this->createSeller(),
            $this->createCategory(CategoryMarketplaceScope::Pasar),
            ProductListingSpace::Pasar,
            'Produk yang tidak boleh tampil sebelum mencari',
        );

        $this->get(route('marketplace.search'))
            ->assertOk()
            ->assertSee('Mulai pencarian')
            ->assertDontSee($product->title)
            ->assertSee('href="'.route('marketplace.search').'"', false)
            ->assertSee('aria-current="page"', false);

        $this->assertGuest();
    }

    public function test_search_matches_public_products_across_both_marketplaces_without_visibility_leakage(): void
    {
        $pasarCategory = $this->namedCategory('Kerajinan', CategoryMarketplaceScope::Pasar);
        $umkmCategory = $this->namedCategory('Kuliner', CategoryMarketplaceScope::Umkm);
        $pasarSeller = $this->createSeller();
        $merchant = $this->createVerifiedMerchant();
        $pasar = $this->publicProduct($pasarSeller, $pasarCategory, ProductListingSpace::Pasar, 'Anyaman Kerajinan Bawean');
        $umkm = $this->publicProduct($merchant, $umkmCategory, ProductListingSpace::Umkm, 'Kerajinan Oleh-oleh Bawean');

        $draft = $this->publicProduct($pasarSeller, $pasarCategory, ProductListingSpace::Pasar, 'Kerajinan Draft');
        $draft->status = ProductStatus::Draft;
        $draft->save();
        $expired = $this->publicProduct($pasarSeller, $pasarCategory, ProductListingSpace::Pasar, 'Kerajinan Kedaluwarsa');
        $expired->expires_at = now()->subMinute();
        $expired->save();
        $moderated = $this->publicProduct($pasarSeller, $pasarCategory, ProductListingSpace::Pasar, 'Kerajinan Ditangguhkan');
        $moderated->moderation_status = ProductModerationStatus::Suspended;
        $moderated->save();
        $unverified = $this->createSeller();
        $unverified->seller_type = SellerType::Merchant;
        $unverified->save();
        $this->publicProduct($unverified, $umkmCategory, ProductListingSpace::Umkm, 'Kerajinan Belum Terverifikasi');

        $this->get(route('marketplace.search', ['q' => 'Kerajinan']))
            ->assertOk()
            ->assertSee($pasar->title)
            ->assertSee($umkm->title)
            ->assertDontSee('Kerajinan Draft')
            ->assertDontSee('Kerajinan Kedaluwarsa')
            ->assertDontSee('Kerajinan Ditangguhkan')
            ->assertDontSee('Kerajinan Belum Terverifikasi');
    }

    public function test_search_supports_description_seller_and_category_context(): void
    {
        $seller = $this->createSeller();
        $seller->display_name = 'Galeri Mutiara Bawean';
        $seller->save();
        $category = $this->namedCategory('Olahan Laut', CategoryMarketplaceScope::Pasar);
        $product = $this->publicProduct($seller, $category, ProductListingSpace::Pasar, 'Paket khas Bawean');
        $product->description = 'Dibuat dengan anyaman pandan pilihan.';
        $product->save();

        foreach (['anyaman', 'Mutiara', 'Olahan'] as $query) {
            $this->get(route('marketplace.search', ['q' => $query]))
                ->assertOk()
                ->assertSee($product->title);
        }
    }

    public function test_search_handles_no_results_special_characters_and_invalid_sort_safely(): void
    {
        $this->publicProduct(
            $this->createSeller(),
            $this->createCategory(CategoryMarketplaceScope::Pasar),
            ProductListingSpace::Pasar,
            'Produk biasa',
        );

        $this->get(route('marketplace.search', [
            'q' => "%_'<script>",
            'sort' => 'price desc; drop table products',
        ]))
            ->assertOk()
            ->assertSee('Hasil tidak ditemukan')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>', false)
            ->assertSee('value="latest" selected', false);
    }

    public function test_search_pagination_preserves_query_and_filters(): void
    {
        $seller = $this->createSeller();
        $category = $this->namedCategory('Kerajinan Lokal', CategoryMarketplaceScope::Pasar);

        foreach (range(1, 13) as $number) {
            $this->publicProduct(
                $seller,
                $category,
                ProductListingSpace::Pasar,
                'Kerajinan Bawean '.$number,
                10000 + $number,
            );
        }

        $this->get(route('marketplace.search', [
            'q' => 'Kerajinan',
            'space' => 'pasar',
            'category' => $category->slug,
            'sort' => 'price_desc',
        ]))
            ->assertOk()
            ->assertSee('page=2', false)
            ->assertSee('q=Kerajinan', false)
            ->assertSee('space=pasar', false)
            ->assertSee('category='.$category->slug, false)
            ->assertSee('sort=price_desc', false);
    }

    public function test_public_product_detail_shows_ordered_gallery_and_public_information_only(): void
    {
        $seller = $this->createVerifiedMerchant();
        $seller->bio = 'Profil publik penjual.';
        $seller->whatsapp_number = '+6281999999999';
        $seller->address_text = 'Alamat privat penjual';
        $seller->seller_policy_version = 'versi-privat';
        $seller->save();
        $product = $this->publicProduct(
            $seller,
            $this->namedCategory('Kuliner Bawean', CategoryMarketplaceScope::Umkm),
            ProductListingSpace::Umkm,
            'Kerupuk Ikan Tenggiri',
            25000,
        );
        $product->description = 'Kerupuk renyah buatan UMKM Bawean.';
        $product->stock_quantity = 8;
        $product->unit = 'bungkus';
        $product->fulfillment_modes = ['cod', 'pickup'];
        $product->save();
        $this->createProductImage($product, 'products/testing/second.webp', primary: false, sortOrder: 2)->update(['alt_text' => 'Foto kedua']);
        $this->createProductImage($product, 'products/testing/first.webp', primary: true, sortOrder: 1)->update(['alt_text' => 'Foto pertama']);

        $this->get(route('marketplace.product', $product->slug))
            ->assertOk()
            ->assertSee('Kerupuk Ikan Tenggiri')
            ->assertSee('Rp25.000')
            ->assertSee('Kerupuk renyah buatan UMKM Bawean.')
            ->assertSee('Kuliner Bawean')
            ->assertSee('8 bungkus')
            ->assertSee('COD')
            ->assertSeeInOrder(['Foto pertama', 'Foto kedua'])
            ->assertSee('href="'.route('marketplace.seller', $seller->slug).'"', false)
            ->assertDontSee('+6281999999999')
            ->assertDontSee('Alamat privat penjual')
            ->assertDontSee('versi-privat');
    }

    public function test_non_public_and_unknown_products_return_not_found(): void
    {
        $seller = $this->createSeller();
        $category = $this->createCategory(CategoryMarketplaceScope::Pasar);
        $draft = $this->publicProduct($seller, $category, ProductListingSpace::Pasar, 'Detail Draft');
        $draft->status = ProductStatus::Draft;
        $draft->save();
        $expired = $this->publicProduct($seller, $category, ProductListingSpace::Pasar, 'Detail Kedaluwarsa');
        $expired->expires_at = now()->subMinute();
        $expired->save();
        $moderated = $this->publicProduct($seller, $category, ProductListingSpace::Pasar, 'Detail Ditangguhkan');
        $moderated->moderation_status = ProductModerationStatus::Suspended;
        $moderated->save();
        $deleted = $this->publicProduct($seller, $category, ProductListingSpace::Pasar, 'Detail Dihapus');
        $deleted->delete();
        $unverified = $this->createSeller();
        $unverified->seller_type = SellerType::Merchant;
        $unverified->save();
        $unverifiedProduct = $this->publicProduct(
            $unverified,
            $this->createCategory(CategoryMarketplaceScope::Umkm),
            ProductListingSpace::Umkm,
            'Detail UMKM Belum Terverifikasi',
        );

        foreach ([$draft, $expired, $moderated, $deleted, $unverifiedProduct] as $product) {
            $this->get(route('marketplace.product', $product->slug))->assertNotFound();
        }

        $this->get(route('marketplace.product', 'produk-tidak-ada'))->assertNotFound();
    }

    public function test_sold_and_out_of_stock_products_are_excluded_from_browse_but_keep_an_unavailable_detail(): void
    {
        $seller = $this->createSeller();
        $category = $this->createCategory(CategoryMarketplaceScope::Pasar);

        foreach ([[ProductStatus::OutOfStock, 'Stok sedang habis'], [ProductStatus::Sold, 'Produk sudah terjual']] as [$status, $message]) {
            $product = $this->publicProduct($seller, $category, ProductListingSpace::Pasar, 'Produk '.$status->value);
            $product->status = $status;
            $product->expires_at = now()->subDay();
            $product->save();

            $this->get(route('marketplace.pasar'))->assertDontSee($product->title);
            $this->get(route('marketplace.product', $product->slug))
                ->assertOk()
                ->assertSee($product->title)
                ->assertSee($message);
        }
    }

    public function test_public_seller_profile_only_renders_safe_profile_and_public_products(): void
    {
        $seller = $this->createSeller();
        $seller->bio = 'Menjual barang pilihan dari Tambak.';
        $seller->whatsapp_number = '+6281888888888';
        $seller->address_text = 'Alamat rumah privat';
        $seller->seller_policy_accepted_at = now()->subDay();
        $seller->seller_policy_version = 'versi-seller-privat';
        $seller->save();
        $category = $this->createCategory(CategoryMarketplaceScope::Pasar);
        $public = $this->publicProduct($seller, $category, ProductListingSpace::Pasar, 'Lemari Kayu Bawean');
        $draft = $this->publicProduct($seller, $category, ProductListingSpace::Pasar, 'Produk Seller Draft');
        $draft->status = ProductStatus::Draft;
        $draft->save();
        $expired = $this->publicProduct($seller, $category, ProductListingSpace::Pasar, 'Produk Seller Kedaluwarsa');
        $expired->expires_at = now()->subMinute();
        $expired->save();
        $moderated = $this->publicProduct($seller, $category, ProductListingSpace::Pasar, 'Produk Seller Ditangguhkan');
        $moderated->moderation_status = ProductModerationStatus::Rejected;
        $moderated->save();

        $this->get(route('marketplace.seller', $seller->slug))
            ->assertOk()
            ->assertSee($seller->display_name)
            ->assertSee('Penjual pribadi')
            ->assertSee('Menjual barang pilihan dari Tambak.')
            ->assertSee($public->title)
            ->assertDontSee('Produk Seller Draft')
            ->assertDontSee('Produk Seller Kedaluwarsa')
            ->assertDontSee('Produk Seller Ditangguhkan')
            ->assertDontSee('+6281888888888')
            ->assertDontSee('Alamat rumah privat')
            ->assertDontSee('versi-seller-privat');
    }

    public function test_unknown_deleted_and_inactive_sellers_return_not_found(): void
    {
        $deleted = $this->createSeller();
        $deleted->delete();
        $inactive = $this->createSeller();
        $inactive->user->status = UserStatus::Suspended;
        $inactive->user->save();

        $this->get(route('marketplace.seller', 'penjual-tidak-ada'))->assertNotFound();
        $this->get(route('marketplace.seller', $deleted->slug))->assertNotFound();
        $this->get(route('marketplace.seller', $inactive->slug))->assertNotFound();
    }

    public function test_seller_product_pagination_preserves_the_page_context(): void
    {
        $seller = $this->createSeller();
        $category = $this->createCategory(CategoryMarketplaceScope::Pasar);

        foreach (range(1, 13) as $number) {
            $this->publicProduct($seller, $category, ProductListingSpace::Pasar, 'Produk penjual '.$number);
        }

        $this->get(route('marketplace.seller', $seller->slug))
            ->assertOk()
            ->assertSee('13 produk')
            ->assertSee('page=2', false)
            ->assertSee('Navigasi halaman');
    }

    private function createVerifiedMerchant(): SellerProfile
    {
        $seller = $this->createSeller();
        $seller->seller_type = SellerType::Merchant;
        $seller->verification_status = SellerVerificationStatus::Verified;
        $seller->save();

        return $seller;
    }

    private function namedCategory(string $name, CategoryMarketplaceScope $scope): Category
    {
        $category = $this->createCategory($scope);
        $category->name = $name;
        $category->save();

        return $category;
    }

    private function publicProduct(
        SellerProfile $seller,
        Category $category,
        ProductListingSpace $space,
        string $title,
        int $price = 125000,
    ): Product {
        $product = $this->createProduct($seller, $category, $space);
        $product->title = $title;
        $product->price = $price;
        $product->condition = ProductCondition::New;
        $product->status = ProductStatus::Active;
        $product->moderation_status = ProductModerationStatus::None;
        $product->published_at = now();
        $product->expires_at = $space === ProductListingSpace::Pasar ? now()->addDays(30) : null;
        $product->save();

        return $product;
    }
}
