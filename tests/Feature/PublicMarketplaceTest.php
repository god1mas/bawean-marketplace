<?php

namespace Tests\Feature;

use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductCondition;
use App\Enums\ProductListingSpace;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class PublicMarketplaceTest extends TestCase
{
    use CreatesCatalogRecords;
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_public_marketplace_routes_render_real_navigation_without_authentication(): void
    {
        $this->get(route('marketplace.umkm'))
            ->assertOk()
            ->assertSee('Katalog UMKM')
            ->assertSee('Belum ada produk aktif')
            ->assertSee('href="'.route('marketplace.umkm').'"', false)
            ->assertSee('href="'.route('marketplace.pasar').'"', false)
            ->assertSee('aria-current="page"', false);

        $this->get(route('marketplace.pasar'))
            ->assertOk()
            ->assertSee('Pasar Bawean')
            ->assertSee('Belum ada produk aktif')
            ->assertSee('aria-current="page"', false);

        $this->assertGuest();
    }

    public function test_umkm_page_only_renders_public_products_from_verified_merchants(): void
    {
        $category = $this->createCategory(CategoryMarketplaceScope::Umkm);
        $verified = $this->createVerifiedMerchant();
        $eligible = $this->publicProduct($verified, $category, ProductListingSpace::Umkm, 'Kopi Bawean Terpilih');
        $this->createProductImage($eligible, 'products/testing/kopi.webp', primary: true);

        $unverified = $this->createSeller();
        $unverified->seller_type = SellerType::Merchant;
        $unverified->save();
        $this->publicProduct($unverified, $category, ProductListingSpace::Umkm, 'Produk Belum Terverifikasi');

        $this->publicProduct($verified, $this->createCategory(CategoryMarketplaceScope::Pasar), ProductListingSpace::Pasar, 'Barang Pasar Bocor');
        $draft = $this->publicProduct($verified, $category, ProductListingSpace::Umkm, 'Draft Bocor');
        $draft->status = ProductStatus::Draft;
        $draft->save();

        $verified->whatsapp_number = '+6281999999999';
        $verified->address_text = 'Alamat privat pengujian';
        $verified->seller_policy_version = 'versi-rahasia-pengujian';
        $verified->save();

        $this->get(route('marketplace.umkm'))
            ->assertOk()
            ->assertSee('Kopi Bawean Terpilih')
            ->assertSee('Merchant terverifikasi')
            ->assertSee('grid-cols-2', false)
            ->assertSee('/storage/products/testing/kopi.webp', false)
            ->assertDontSee('Produk Belum Terverifikasi')
            ->assertDontSee('Barang Pasar Bocor')
            ->assertDontSee('Draft Bocor')
            ->assertDontSee('+6281999999999')
            ->assertDontSee('Alamat privat pengujian')
            ->assertDontSee('versi-rahasia-pengujian');
    }

    public function test_pasar_page_excludes_expired_moderated_and_umkm_products(): void
    {
        $seller = $this->createSeller();
        $pasarCategory = $this->createCategory(CategoryMarketplaceScope::Pasar);
        $eligible = $this->publicProduct($seller, $pasarCategory, ProductListingSpace::Pasar, 'Sepeda Layak Pakai');
        $eligible->condition = ProductCondition::Used;
        $eligible->save();

        $expired = $this->publicProduct($seller, $pasarCategory, ProductListingSpace::Pasar, 'Barang Kedaluwarsa');
        $expired->expires_at = now()->subMinute();
        $expired->save();

        $moderated = $this->publicProduct($seller, $pasarCategory, ProductListingSpace::Pasar, 'Barang Ditangguhkan');
        $moderated->moderation_status = ProductModerationStatus::Suspended;
        $moderated->save();

        $merchant = $this->createVerifiedMerchant();
        $this->publicProduct($merchant, $this->createCategory(CategoryMarketplaceScope::Umkm), ProductListingSpace::Umkm, 'Produk UMKM Bocor');

        $this->get(route('marketplace.pasar'))
            ->assertOk()
            ->assertSee('Sepeda Layak Pakai')
            ->assertSee('Bekas')
            ->assertSee('grid-cols-1', false)
            ->assertDontSee('Barang Kedaluwarsa')
            ->assertDontSee('Barang Ditangguhkan')
            ->assertDontSee('Produk UMKM Bocor');
    }

    public function test_category_filter_and_whitelisted_sort_are_applied(): void
    {
        $seller = $this->createSeller();
        $selected = $this->createCategory(CategoryMarketplaceScope::Pasar);
        $other = $this->createCategory(CategoryMarketplaceScope::Pasar);
        $this->publicProduct($seller, $selected, ProductListingSpace::Pasar, 'Harga Tinggi', 300000);
        $this->publicProduct($seller, $selected, ProductListingSpace::Pasar, 'Harga Rendah', 50000);
        $this->publicProduct($seller, $other, ProductListingSpace::Pasar, 'Kategori Lain', 10000);

        $this->get(route('marketplace.pasar', ['category' => $selected->slug, 'sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Harga Rendah', 'Harga Tinggi'])
            ->assertDontSee('Kategori Lain')
            ->assertSee('value="price_asc" selected', false);

        $this->get(route('marketplace.pasar', ['sort' => 'price desc; drop table products']))
            ->assertOk()
            ->assertSee('value="latest" selected', false);
    }

    public function test_category_filter_only_lists_active_categories_for_the_marketplace_space(): void
    {
        $umkm = $this->createCategory(CategoryMarketplaceScope::Umkm);
        $umkm->update(['name' => 'Kategori UMKM Aktif']);
        $shared = $this->createCategory(CategoryMarketplaceScope::All);
        $shared->update(['name' => 'Kategori Bersama Aktif']);
        $inactive = $this->createCategory(CategoryMarketplaceScope::Umkm);
        $inactive->update(['name' => 'Kategori UMKM Nonaktif', 'is_active' => false]);
        $pasar = $this->createCategory(CategoryMarketplaceScope::Pasar);
        $pasar->update(['name' => 'Kategori Khusus Pasar']);

        $this->get(route('marketplace.umkm'))
            ->assertOk()
            ->assertSee('Kategori UMKM Aktif')
            ->assertSee('Kategori Bersama Aktif')
            ->assertDontSee('Kategori UMKM Nonaktif')
            ->assertDontSee('Kategori Khusus Pasar');
    }

    public function test_pagination_preserves_category_and_sort_query_parameters(): void
    {
        $seller = $this->createSeller();
        $category = $this->createCategory(CategoryMarketplaceScope::Pasar);

        foreach (range(1, 13) as $number) {
            $this->publicProduct(
                $seller,
                $category,
                ProductListingSpace::Pasar,
                'Produk halaman '.$number,
                10000 + $number,
            );
        }

        $this->get(route('marketplace.pasar', ['category' => $category->slug, 'sort' => 'price_desc']))
            ->assertOk()
            ->assertSee('page=2', false)
            ->assertSee('category='.$category->slug, false)
            ->assertSee('sort=price_desc', false)
            ->assertSee('Navigasi halaman')
            ->assertSee('Berikutnya');
    }

    private function createVerifiedMerchant(): SellerProfile
    {
        $seller = $this->createSeller();
        $seller->seller_type = SellerType::Merchant;
        $seller->verification_status = SellerVerificationStatus::Verified;
        $seller->save();

        return $seller;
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
        $product->status = ProductStatus::Active;
        $product->moderation_status = ProductModerationStatus::None;
        $product->published_at = now();
        $product->expires_at = $space === ProductListingSpace::Pasar ? now()->addDays(30) : null;
        $product->save();

        return $product;
    }
}
