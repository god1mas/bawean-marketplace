<?php

namespace Tests\Feature;

use App\Enums\ProductListingSpace;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class PasarExpiryRenewalTest extends TestCase
{
    use CreatesCatalogRecords, DatabaseMigrations;

    public function test_expiry_command_only_expires_due_active_pasar_and_is_idempotent(): void
    {
        $seller = $this->createSeller();
        $due = $this->createProduct($seller);
        $due->forceFill(['status' => ProductStatus::Active, 'expires_at' => now()])->save();
        $future = $this->createProduct($seller);
        $future->forceFill(['status' => ProductStatus::Active, 'expires_at' => now()->addMinute()])->save();
        $sold = $this->createProduct($seller);
        $sold->forceFill(['status' => ProductStatus::Sold, 'expires_at' => now()->subDay(), 'moderation_status' => ProductModerationStatus::Suspended])->save();
        $archived = $this->createProduct($seller);
        $archived->forceFill(['status' => ProductStatus::Archived, 'expires_at' => now()->subDay()])->save();
        $umkm = $this->createProduct($seller, space: ProductListingSpace::Umkm);
        $umkm->forceFill(['status' => ProductStatus::Active, 'expires_at' => now()->subDay()])->save();

        $this->assertSame(0, Artisan::call('products:expire-pasar'));
        $this->assertStringContainsString('1 listing Pasar diperbarui.', Artisan::output());
        $this->assertSame(ProductStatus::Expired, $due->fresh()->status);
        $this->assertSame(ProductStatus::Active, $future->fresh()->status);
        $this->assertSame(ProductStatus::Sold, $sold->fresh()->status);
        $this->assertSame(ProductModerationStatus::Suspended, $sold->fresh()->moderation_status);
        $this->assertSame(ProductStatus::Archived, $archived->fresh()->status);
        $this->assertSame(ProductStatus::Active, $umkm->fresh()->status);

        Artisan::call('products:expire-pasar');
        $this->assertStringContainsString('0 listing Pasar diperbarui.', Artisan::output());
    }

    public function test_expired_or_final_three_day_listing_can_renew_for_thirty_days_once(): void
    {
        $this->travelTo('2026-09-07 10:00:00');
        $owner = User::factory()->create();
        $seller = $this->createSeller($owner);
        $expired = $this->createProduct($seller);
        $this->createProductImage($expired, primary: true);
        $expired->forceFill(['status' => ProductStatus::Expired, 'expires_at' => now()->subDay()])->save();

        $this->actingAs($owner)->post(route('seller.products.renew', $expired))->assertRedirect();
        $renewed = $expired->fresh();
        $this->assertSame(ProductStatus::Active, $renewed->status);
        $this->assertSame('2026-09-07 10:00:00', $renewed->renewed_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-10-07 10:00:00', $renewed->expires_at->format('Y-m-d H:i:s'));
        $this->post(route('seller.products.renew', $expired))->assertSessionHasErrors('status');

        $boundary = $this->createProduct($seller);
        $this->createProductImage($boundary, 'products/testing/boundary.webp', true);
        $boundary->forceFill(['status' => ProductStatus::Active, 'published_at' => now(), 'expires_at' => now()->addDays(3)])->save();
        $this->post(route('seller.products.renew', $boundary))->assertRedirect();
        $this->assertSame('2026-10-07 10:00:00', $boundary->fresh()->expires_at->format('Y-m-d H:i:s'));
    }

    public function test_early_moderated_sold_archived_umkm_and_foreign_renewals_are_denied(): void
    {
        $owner = User::factory()->create();
        $seller = $this->createSeller($owner);
        $other = User::factory()->create();
        $this->createSeller($other);
        $product = $this->createProduct($seller);
        $this->createProductImage($product, primary: true);

        foreach ([
            [ProductStatus::Active, now()->addDays(4), ProductModerationStatus::None],
            [ProductStatus::Expired, now()->subDay(), ProductModerationStatus::Suspended],
            [ProductStatus::Sold, now()->subDay(), ProductModerationStatus::None],
            [ProductStatus::Archived, now()->subDay(), ProductModerationStatus::None],
        ] as [$status, $expiry, $moderation]) {
            $product->forceFill(['status' => $status, 'expires_at' => $expiry, 'moderation_status' => $moderation])->save();
            $this->actingAs($owner)->post(route('seller.products.renew', $product))->assertSessionHasErrors('status');
        }

        $product->forceFill(['status' => ProductStatus::Expired, 'expires_at' => now()->subDay(), 'moderation_status' => ProductModerationStatus::None])->save();
        $this->actingAs($other)->post(route('seller.products.renew', $product))->assertForbidden();
    }

    public function test_expiry_command_is_scheduled_daily_in_application_timezone(): void
    {
        $event = collect(Schedule::events())->first(fn ($event) => str_contains($event->command ?? '', 'products:expire-pasar'));

        $this->assertNotNull($event);
        $this->assertSame('15 0 * * *', $event->expression);
        $this->assertSame(config('app.timezone'), $event->timezone);
    }
}
