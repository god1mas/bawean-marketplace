<?php

namespace Tests\Feature;

use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\ReviewModerationStatus;
use App\Models\ContactClick;
use App\Models\Favorite;
use App\Models\Review;
use App\Models\User;
use App\Services\Engagement\ReviewEligibilityService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class EngagementTest extends TestCase
{
    use CreatesCatalogRecords;
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_engagement_schema_constraints_and_relationships_match_the_design(): void
    {
        $this->assertTrue(Schema::hasColumns('favorites', ['user_id', 'product_id', 'created_at']));
        $this->assertTrue(Schema::hasColumns('reviews', [
            'reviewer_user_id', 'seller_profile_id', 'product_id', 'rating', 'comment', 'moderation_status',
        ]));
        $this->assertTrue(Schema::hasColumns('contact_clicks', [
            'product_id', 'seller_profile_id', 'user_id', 'session_hash', 'source', 'clicked_at',
        ]));

        $seller = $this->createSeller();
        $product = $this->makePublic($seller);
        $user = User::factory()->create();

        $favorite = new Favorite;
        $favorite->user()->associate($user);
        $favorite->product()->associate($product);
        $favorite->save();

        $this->assertDatabaseCount('favorites', 1);
        $this->assertSame($product->id, $user->favorites()->first()->product_id);
    }

    public function test_guest_and_authenticated_contact_use_trusted_context_and_safe_whatsapp_url(): void
    {
        Carbon::setTestNow('2026-09-07 12:00:00');
        $product = $this->makePublic($this->createSeller());

        $guestResponse = $this->post(route('marketplace.product.contact', $product), [
            'user_id' => 999,
            'seller_profile_id' => 999,
            'clicked_at' => now()->subYear()->toDateTimeString(),
            'redirect' => 'javascript:alert(1)',
        ]);

        $guestResponse->assertRedirectContains('https://wa.me/6281234567890?text=');
        $this->assertDatabaseHas('contact_clicks', [
            'product_id' => $product->id,
            'seller_profile_id' => $product->seller_profile_id,
            'user_id' => null,
            'session_hash' => null,
            'source' => 'direct',
            'clicked_at' => now()->toDateTimeString(),
        ]);

        $user = User::factory()->create();
        $response = $this->actingAs($user)->post(route('marketplace.product.contact', $product));
        $location = $response->headers->get('Location');

        $response->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $location);
        $this->assertStringContainsString(rawurlencode($product->title), $location);
        $this->assertStringNotContainsString('javascript:', $location);
        $this->assertDatabaseHas('contact_clicks', ['user_id' => $user->id, 'product_id' => $product->id]);
    }

    public function test_non_public_product_cannot_use_contact_or_favorite_as_a_visibility_bypass(): void
    {
        $product = $this->makePublic($this->createSeller());
        $product->forceFill(['moderation_status' => ProductModerationStatus::Suspended])->save();
        $user = User::factory()->create();

        $this->post(route('marketplace.product.contact', $product))->assertNotFound();
        $this->actingAs($user)->post(route('favorites.store', $product))->assertNotFound();
        $this->assertDatabaseCount('contact_clicks', 0);
        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_favorite_flow_is_authenticated_idempotent_owned_and_public_safe(): void
    {
        $product = $this->makePublic($this->createSeller());
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->post(route('favorites.store', $product))->assertRedirect(route('login'));
        $this->actingAs($owner)->post(route('favorites.store', $product))->assertSessionHas('status');
        $this->actingAs($owner)->post(route('favorites.store', $product))->assertSessionHas('status');
        $this->assertDatabaseCount('favorites', 1);
        $this->actingAs($owner)->get(route('marketplace.product', $product->slug))
            ->assertOk()
            ->assertSee('Hapus dari favorit');

        $this->actingAs($other)->delete(route('favorites.destroy', $product));
        $this->assertDatabaseHas('favorites', ['user_id' => $owner->id, 'product_id' => $product->id]);

        $this->actingAs($owner)->get(route('favorites.index'))->assertOk()->assertSee($product->title);
        $product->forceFill(['status' => ProductStatus::Archived])->save();
        $this->actingAs($owner)->get(route('favorites.index'))->assertOk()->assertDontSee($product->title);

        $this->actingAs($owner)->delete(route('favorites.destroy', $product));
        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_review_eligibility_enforces_contact_seller_and_twenty_four_hour_boundary(): void
    {
        Carbon::setTestNow('2026-09-07 12:00:00');
        $user = User::factory()->create();
        $seller = $this->createSeller();
        $otherSeller = $this->createSeller();
        $product = $this->makePublic($seller);
        $service = app(ReviewEligibilityService::class);

        $this->assertFalse($service->eligible($user, $seller));
        $this->actingAs($user)->get(route('marketplace.seller', $seller->slug))
            ->assertOk()
            ->assertSee('Hubungi penjual melalui WhatsApp terlebih dahulu.');

        $this->recordContact($user, $product, now()->subDay()->addSecond());
        $this->assertFalse($service->eligible($user, $seller));
        $waitingResponse = $this->actingAs($user)->get(route('marketplace.seller', $seller->slug));
        $waitingResponse->assertOk()->assertSee('setelah 24 jam sejak Anda menghubungi penjual.');
        $this->assertTrue($waitingResponse->viewData('reviewAvailableAt')->equalTo(now()->addSecond()));

        ContactClick::query()->delete();
        $this->recordContact($user, $product, now()->subDay());
        $this->assertTrue($service->eligible($user, $seller));
        $this->recordContact($user, $product, now()->subHour());
        $this->assertTrue($service->eligible($user, $seller));
        $this->assertFalse($service->eligible($user, $otherSeller));
        $this->actingAs($user)->get(route('marketplace.seller', $seller->slug))
            ->assertOk()
            ->assertSee('Kirim ulasan')
            ->assertSee('aria-describedby="rating-help rating-error"', false)
            ->assertSee('Maksimal 600 karakter. Jangan sertakan data pribadi.');

        ContactClick::query()->update(['clicked_at' => now()->subDay()->subSecond()]);
        $this->assertTrue($service->eligible($user, $seller));
    }

    public function test_eligible_user_can_review_and_aggregate_is_updated_without_privileged_injection(): void
    {
        $user = User::factory()->create();
        $seller = $this->createSeller();
        $product = $this->makePublic($seller);
        $this->recordContact($user, $product, now()->subDay());

        $this->actingAs($user)->post(route('reviews.store', $seller), [
            'rating' => 4,
            'comment' => 'Pelayanan baik.',
            'product_id' => $product->id,
            'reviewer_user_id' => $seller->user_id,
            'seller_profile_id' => 999,
            'moderation_status' => ReviewModerationStatus::Hidden->value,
        ])->assertSessionHasErrors(['reviewer_user_id', 'seller_profile_id', 'moderation_status']);

        $this->actingAs($user)->post(route('reviews.store', $seller), [
            'rating' => 4,
            'comment' => 'Pelayanan baik.',
            'product_id' => $product->id,
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('reviews', [
            'reviewer_user_id' => $user->id,
            'seller_profile_id' => $seller->id,
            'product_id' => $product->id,
            'rating' => 4,
            'moderation_status' => ReviewModerationStatus::Visible->value,
        ]);
        $seller->refresh();
        $this->assertSame(1, $seller->rating_count);
        $this->assertSame('4.00', $seller->rating_average);

        $secondUser = User::factory()->create();
        $this->recordContact($secondUser, $product, now()->subDays(2));
        $this->actingAs($secondUser)->post(route('reviews.store', $seller), ['rating' => 5]);
        $seller->refresh();
        $this->assertSame(2, $seller->rating_count);
        $this->assertSame('4.50', $seller->rating_average);
    }

    public function test_review_validation_duplicate_and_product_context_are_enforced(): void
    {
        $user = User::factory()->create();
        $seller = $this->createSeller();
        $product = $this->makePublic($seller);
        $foreignProduct = $this->makePublic($this->createSeller());
        $this->recordContact($user, $product, now()->subDays(2));

        $this->actingAs($user)->post(route('reviews.store', $seller), ['rating' => 0])
            ->assertSessionHasErrors('rating');
        $this->actingAs($user)->post(route('reviews.store', $seller), [
            'rating' => 5,
            'product_id' => $foreignProduct->id,
        ])->assertSessionHasErrors('rating');
        $this->actingAs($user)->post(route('reviews.store', $seller), ['rating' => 5])
            ->assertSessionHas('status');
        $this->actingAs($user)->post(route('reviews.store', $seller), ['rating' => 3])
            ->assertSessionHasErrors('rating');
        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_public_reputation_is_bounded_safe_and_escapes_review_text(): void
    {
        $seller = $this->createSeller();
        $product = $this->makePublic($seller);
        $user = User::factory()->create(['name' => 'Pengulas Aman']);
        $review = new Review(['rating' => 5, 'comment' => '<script>alert(1)</script>']);
        $review->reviewer()->associate($user);
        $review->sellerProfile()->associate($seller);
        $review->save();

        $this->get(route('marketplace.product', $product->slug))
            ->assertOk()
            ->assertSee('Hubungi via WhatsApp')
            ->assertSee('Simpan ke favorit');
        $this->get(route('marketplace.seller', $seller->slug))
            ->assertOk()
            ->assertSee('Pengulas Aman')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee($user->phone)
            ->assertDontSee((string) $user->email);
    }

    public function test_contact_and_review_endpoints_are_rate_limited(): void
    {
        $product = $this->makePublic($this->createSeller());

        foreach (range(1, 20) as $attempt) {
            $this->post(route('marketplace.product.contact', $product))->assertRedirect();
        }
        $this->post(route('marketplace.product.contact', $product))
            ->assertTooManyRequests()
            ->assertSeeText('Terlalu banyak permintaan. Coba lagi sebentar.');

        $user = User::factory()->create();
        foreach (range(1, 5) as $attempt) {
            $this->actingAs($user)->post(route('reviews.store', $product->sellerProfile), ['rating' => 5])
                ->assertSessionHasErrors('rating');
        }
        $this->actingAs($user)->post(route('reviews.store', $product->sellerProfile), ['rating' => 5])
            ->assertTooManyRequests()
            ->assertSeeText('Terlalu banyak permintaan. Coba lagi sebentar.');
    }

    private function makePublic($seller)
    {
        $product = $this->createProduct($seller);
        $product->forceFill([
            'status' => ProductStatus::Active,
            'moderation_status' => ProductModerationStatus::None,
            'published_at' => now()->subDay(),
            'expires_at' => now()->addDays(20),
        ])->save();

        return $product;
    }

    private function recordContact(User $user, $product, Carbon $clickedAt): ContactClick
    {
        $click = new ContactClick;
        $click->user()->associate($user);
        $click->product()->associate($product);
        $click->sellerProfile()->associate($product->sellerProfile);
        $click->source = 'direct';
        $click->clicked_at = $clickedAt;
        $click->save();

        return $click;
    }
}
