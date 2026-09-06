<?php

namespace Tests\Feature;

use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SellerActivationTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['seller.policy_version' => 'v1-dev']);
    }

    public function test_guest_cannot_open_or_submit_seller_activation(): void
    {
        $this->get('/seller')->assertRedirect('/masuk');
        $this->post('/seller', $this->validInput())->assertRedirect('/masuk');
        $this->assertDatabaseCount('seller_profiles', 0);
    }

    public function test_active_member_can_activate_personal_seller_with_separate_server_consent(): void
    {
        $user = User::factory()->create([
            'district' => 'Tambak',
            'village' => 'Diponggo',
            'phone' => '+6281234567890',
        ]);

        $this->actingAs($user)->get('/seller')->assertOk()
            ->assertSee('Aktifkan profil penjual')
            ->assertSee('Versi pengembangan/non-final')
            ->assertSee('name="seller_policy"', false);

        $before = now()->startOfSecond();
        $this->post('/seller', $this->validInput(['whatsapp_number' => '081234567890']))
            ->assertRedirect(route('seller.profile.create'));

        $profile = $user->fresh()->sellerProfile;
        $this->assertNotNull($profile);
        $this->assertSame($user->id, $profile->user_id);
        $this->assertSame('+6281234567890', $profile->whatsapp_number);
        $this->assertSame(SellerType::Personal, $profile->seller_type);
        $this->assertSame(SellerVerificationStatus::Unverified, $profile->verification_status);
        $this->assertSame('v1-dev', $profile->seller_policy_version);
        $this->assertTrue($profile->seller_policy_accepted_at->greaterThanOrEqualTo($before));
        $this->assertNull($user->fresh()->consent_at);
    }

    public function test_privileged_and_slug_injection_are_ignored(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create();

        $this->actingAs($user)->post('/seller', $this->validInput([
            'slug' => 'slug-dari-client',
            'seller_type' => 'merchant',
            'verification_status' => 'verified',
            'verified_by' => $admin->id,
            'verified_at' => '2020-01-01 00:00:00',
            'rating_average' => 5,
            'rating_count' => 999,
            'seller_policy_accepted_at' => '2020-01-01 00:00:00',
            'seller_policy_version' => 'final-palsu',
        ]))->assertRedirect(route('seller.profile.create'));

        $profile = $user->fresh()->sellerProfile;
        $this->assertSame('toko-yang-sama', $profile->slug);
        $this->assertSame(SellerType::Personal, $profile->seller_type);
        $this->assertSame(SellerVerificationStatus::Unverified, $profile->verification_status);
        $this->assertNull($profile->verified_by);
        $this->assertNull($profile->verified_at);
        $this->assertSame('0.00', $profile->rating_average);
        $this->assertSame(0, $profile->rating_count);
        $this->assertSame('v1-dev', $profile->seller_policy_version);
        $this->assertNotSame('2020-01-01 00:00:00', $profile->seller_policy_accepted_at->format('Y-m-d H:i:s'));
    }

    public function test_slug_collision_and_duplicate_activation_are_handled_safely(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->actingAs($first)->post('/seller', $this->validInput())->assertRedirect();
        $this->actingAs($second)->post('/seller', $this->validInput())->assertRedirect();

        $this->assertSame('toko-yang-sama', $first->fresh()->sellerProfile->slug);
        $this->assertSame('toko-yang-sama-2', $second->fresh()->sellerProfile->slug);

        $this->post('/seller', $this->validInput(['display_name' => 'Duplikat']))
            ->assertRedirect(route('seller.profile.create'))
            ->assertSessionHas('status', 'Profil penjual Anda sudah aktif.');
        $this->assertDatabaseCount('seller_profiles', 2);
    }

    public function test_validation_requires_public_profile_fields_and_explicit_policy_acceptance(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->from('/seller')->post('/seller', [
            'display_name' => '',
            'whatsapp_number' => 'nomor-tidak-valid',
            'district' => 'Di luar Bawean',
            'village' => '',
            'seller_policy' => '0',
        ])->assertRedirect('/seller')->assertSessionHasErrors([
            'display_name', 'whatsapp_number', 'district', 'village', 'seller_policy',
        ]);
        $this->assertDatabaseCount('seller_profiles', 0);
    }

    #[DataProvider('inactiveStatuses')]
    public function test_inactive_member_is_logged_out_before_seller_activation(UserStatus $status): void
    {
        $user = User::factory()->create(['status' => $status]);
        $this->actingAs($user)->post('/seller', $this->validInput())
            ->assertRedirect('/masuk');
        $this->assertGuest();
        $this->assertDatabaseCount('seller_profiles', 0);
    }

    public function test_seller_activation_requires_csrf_outside_test_bypass(): void
    {
        $this->app['env'] = 'local';
        $user = User::factory()->create();
        $this->actingAs($user)->post('/seller', $this->validInput())->assertStatus(419);
        $this->assertDatabaseCount('seller_profiles', 0);
    }

    public static function inactiveStatuses(): array
    {
        return [[UserStatus::Suspended], [UserStatus::Blocked]];
    }

    private function validInput(array $overrides = []): array
    {
        return array_merge([
            'display_name' => 'Toko yang sama',
            'bio' => 'Menjual produk lokal Bawean.',
            'whatsapp_number' => '081234567890',
            'district' => 'Sangkapura',
            'village' => 'Sawahmulya',
            'address_text' => 'Dekat pasar desa',
            'seller_policy' => '1',
        ], $overrides);
    }
}
