<?php

namespace Tests\Feature;

use App\Enums\ProductListingSpace;
use App\Enums\ProductStatus;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class SellerWorkspaceTest extends TestCase
{
    use CreatesCatalogRecords, DatabaseMigrations;

    public function test_seller_workspace_requires_an_active_authenticated_account(): void
    {
        $this->get(route('seller.profile.create'))->assertRedirect(route('login'));
        $this->get(route('seller.products.index'))->assertRedirect(route('login'));
        $this->get(route('seller.products.create'))->assertRedirect(route('login'));

        $user = User::factory()->create(['status' => UserStatus::Suspended]);
        $this->actingAs($user)
            ->get(route('seller.products.index'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_seller_route_keeps_activation_then_becomes_an_operational_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('seller.profile.create'))
            ->assertOk()
            ->assertSee('Aktifkan profil penjual');

        $this->get(route('seller.products.index'))
            ->assertRedirect(route('seller.profile.create'));

        $seller = $this->createSeller($user);

        $this->get(route('seller.profile.create'))
            ->assertOk()
            ->assertSee('Workspace penjual')
            ->assertSee($seller->display_name)
            ->assertSee('Belum ada produk')
            ->assertSee(route('seller.products.create'));
    }

    public function test_dashboard_and_product_list_only_render_the_authenticated_sellers_products(): void
    {
        $owner = User::factory()->create();
        $seller = $this->createSeller($owner);
        $ownDraft = $this->createProduct($seller);
        $ownDraft->title = 'Draft milik saya';
        $ownDraft->save();

        $ownActive = $this->createProduct($seller, space: ProductListingSpace::Pasar);
        $ownActive->title = 'Produk aktif saya';
        $ownActive->status = ProductStatus::Active;
        $ownActive->published_at = now();
        $ownActive->expires_at = now()->addDays(30);
        $ownActive->save();

        $other = $this->createProduct($this->createSeller());
        $other->title = 'Produk penjual lain';
        $other->save();

        $this->actingAs($owner)
            ->get(route('seller.profile.create'))
            ->assertOk()
            ->assertSee('2')
            ->assertSee('Draft milik saya')
            ->assertSee('Produk aktif saya')
            ->assertDontSee('Produk penjual lain');

        $this->get(route('seller.products.index'))
            ->assertOk()
            ->assertSee('Draft milik saya')
            ->assertSee('Produk aktif saya')
            ->assertSee('Berlaku sampai:')
            ->assertSee('Tandai stok habis')
            ->assertDontSee('Produk penjual lain');

        $this->get(route('seller.products.index', ['status' => ProductStatus::Draft->value]))
            ->assertOk()
            ->assertSee('Draft milik saya')
            ->assertDontSee('Produk aktif saya')
            ->assertDontSee('Produk penjual lain');
    }

    public function test_failed_lifecycle_action_returns_human_readable_feedback_to_the_workspace(): void
    {
        $owner = User::factory()->create();
        $product = $this->createProduct($this->createSeller($owner));

        $this->actingAs($owner)
            ->followingRedirects()
            ->from(route('seller.products.index'))
            ->post(route('seller.products.publish', $product))
            ->assertOk()
            ->assertSee('Tindakan belum dapat diproses')
            ->assertSee('Listing memerlukan 1–6 foto dan tepat satu foto utama.');
    }
}
