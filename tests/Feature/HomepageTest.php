<?php

namespace Tests\Feature;

use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductListingSpace;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use CreatesCatalogRecords;
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_homepage_is_public_complete_and_safe_when_database_is_empty(): void
    {
        $response = $this->get(route('home'))
            ->assertOk()
            ->assertSee('<title>Bawean Marketplace</title>', false)
            ->assertSee('name="description"', false)
            ->assertSee('Bawean Marketplace')
            ->assertSee('Cari produk di Bawean')
            ->assertSee('Jelajahi marketplace')
            ->assertSee('Katalog UMKM')
            ->assertSee('Pasar Bawean')
            ->assertSee('Belum ada produk UMKM aktif')
            ->assertSee('Belum ada listing Pasar aktif')
            ->assertSee('href="'.route('marketplace.search').'"', false)
            ->assertSee('href="'.route('marketplace.umkm').'"', false)
            ->assertSee('href="'.route('marketplace.pasar').'"', false)
            ->assertSee('href="'.route('seller.profile.create').'"', false)
            ->assertDontSee('Fondasi aplikasi')
            ->assertDontSee('Halaman sementara');

        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
        $this->assertGuest();
    }

    public function test_homepage_previews_only_eligible_products_and_never_exposes_private_seller_data(): void
    {
        $umkmCategory = $this->namedCategory('Kuliner Bawean', CategoryMarketplaceScope::Umkm);
        $merchant = $this->verifiedMerchant();
        $merchant->whatsapp_number = '+6281999999999';
        $merchant->address_text = 'Alamat privat merchant';
        $merchant->seller_policy_version = 'versi-privat';
        $merchant->save();
        $eligibleUmkm = $this->publicProduct($merchant, $umkmCategory, ProductListingSpace::Umkm, 'Kerupuk Ikan Bawean');

        $unverifiedMerchant = $this->createSeller();
        $unverifiedMerchant->seller_type = SellerType::Merchant;
        $unverifiedMerchant->save();
        $this->publicProduct($unverifiedMerchant, $umkmCategory, ProductListingSpace::Umkm, 'UMKM Belum Terverifikasi');

        $pasarCategory = $this->namedCategory('Perabot Rumah', CategoryMarketplaceScope::Pasar);
        $seller = $this->createSeller();
        $eligiblePasar = $this->publicProduct($seller, $pasarCategory, ProductListingSpace::Pasar, 'Kursi Kayu Bawean');
        $expired = $this->publicProduct($seller, $pasarCategory, ProductListingSpace::Pasar, 'Listing Kedaluwarsa');
        $expired->expires_at = now()->subMinute();
        $expired->save();
        $moderated = $this->publicProduct($seller, $pasarCategory, ProductListingSpace::Pasar, 'Listing Dimoderasi');
        $moderated->moderation_status = ProductModerationStatus::Suspended;
        $moderated->save();
        $draft = $this->publicProduct($seller, $pasarCategory, ProductListingSpace::Pasar, 'Listing Draft');
        $draft->status = ProductStatus::Draft;
        $draft->save();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($eligibleUmkm->title)
            ->assertSee($eligiblePasar->title)
            ->assertSee('Merchant terverifikasi')
            ->assertDontSee('UMKM Belum Terverifikasi')
            ->assertDontSee('Listing Kedaluwarsa')
            ->assertDontSee('Listing Dimoderasi')
            ->assertDontSee('Listing Draft')
            ->assertDontSee('+6281999999999')
            ->assertDontSee('Alamat privat merchant')
            ->assertDontSee('versi-privat');
    }

    public function test_homepage_categories_are_active_scoped_and_limited(): void
    {
        $umkm = $this->namedCategory('Makanan Olahan', CategoryMarketplaceScope::Umkm);
        $pasar = $this->namedCategory('Barang Rumah', CategoryMarketplaceScope::Pasar);
        $shared = $this->namedCategory('Produk Pilihan', CategoryMarketplaceScope::All);
        $inactive = $this->namedCategory('Kategori Nonaktif', CategoryMarketplaceScope::All);
        $inactive->update(['is_active' => false]);

        foreach (range(1, 7) as $number) {
            $this->namedCategory('Kategori Tambahan '.$number, CategoryMarketplaceScope::All)
                ->update(['sort_order' => 100]);
        }

        $response = $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('marketplace.umkm', ['category' => $umkm->slug]).'"', false)
            ->assertSee('href="'.route('marketplace.pasar', ['category' => $pasar->slug]).'"', false)
            ->assertSee(route('marketplace.search', ['q' => $shared->name, 'category' => $shared->slug]))
            ->assertDontSee('Kategori Nonaktif');

        $this->assertSame(8, substr_count($response->getContent(), '<li>'));
    }

    public function test_authenticated_seller_cta_uses_the_canonical_profile_state(): void
    {
        $nonSeller = User::factory()->create();
        $workspaceUrl = route('seller.profile.create');

        $this->actingAs($nonSeller)->get(route('home'))
            ->assertOk()
            ->assertSee('Punya produk untuk ditawarkan?')
            ->assertSee('Aktifkan profil penjual untuk mulai menyiapkan produk Anda di Bawean Marketplace.')
            ->assertSee('Mulai berjualan')
            ->assertSee('href="'.$workspaceUrl.'"', false);

        $personalSeller = $this->createSeller();

        $this->actingAs($personalSeller->user)->get(route('home'))
            ->assertOk()
            ->assertSee('Kelola produk Anda')
            ->assertSee('Tambah produk baru atau kelola listing yang sudah Anda tayangkan.')
            ->assertSee('Buka workspace penjual')
            ->assertSee('href="'.$workspaceUrl.'"', false)
            ->assertDontSee('Aktifkan profil penjual')
            ->assertDontSee('Mulai berjualan');

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $merchant = $this->createSeller();
        $merchant->forceFill([
            'seller_type' => SellerType::Merchant,
            'verification_status' => SellerVerificationStatus::Verified,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ])->save();

        $this->actingAs($merchant->user)->get(route('home'))
            ->assertOk()
            ->assertSee('Kelola usaha Anda di Bawean Marketplace')
            ->assertSee('Tambah produk baru atau kelola listing yang sudah Anda tayangkan.')
            ->assertSee('Buka workspace penjual')
            ->assertSee('href="'.$workspaceUrl.'"', false)
            ->assertDontSee('Aktifkan profil penjual')
            ->assertDontSee('Punya produk untuk ditawarkan?')
            ->assertDontSee('Mulai berjualan');
    }

    private function verifiedMerchant(): SellerProfile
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
    ): Product {
        $product = $this->createProduct($seller, $category, $space);
        $product->title = $title;
        $product->status = ProductStatus::Active;
        $product->moderation_status = ProductModerationStatus::None;
        $product->published_at = now();
        $product->expires_at = $space === ProductListingSpace::Pasar ? now()->addDays(30) : null;
        $product->save();

        return $product;
    }
}
