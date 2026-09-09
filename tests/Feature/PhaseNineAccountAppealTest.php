<?php

namespace Tests\Feature;

use App\Enums\ModerationAppealStatus;
use App\Enums\ModerationReasonCode;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Enums\UserStatus;
use App\Models\ModerationAction;
use App\Models\SellerProfile;
use App\Models\User;
use App\Services\Merchant\RevokeMerchantVerification;
use App\Services\TrustSafety\AccountModerationService;
use App\Services\TrustSafety\GeneralProductModerationService;
use App\Services\TrustSafety\ModerationAppealService;
use App\Services\TrustSafety\SellerModerationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class PhaseNineAccountAppealTest extends TestCase
{
    use CreatesCatalogRecords, DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_moderator_suspends_member_revokes_sessions_and_replay_is_idempotent(): void
    {
        $moderator = User::factory()->moderator()->create();
        $member = User::factory()->create();
        $seller = $this->createSeller($member);
        $product = $this->activeProduct($member, $seller);
        DB::table('sessions')->insert(['id' => 'active-session', 'user_id' => $member->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => 'payload', 'last_activity' => time()]);
        $service = app(AccountModerationService::class);

        $service->suspend($member, $moderator, ModerationReasonCode::OtherPolicy, 'Akun ditangguhkan untuk peninjauan.', 'Catatan internal.');
        $service->suspend($member, $moderator, ModerationReasonCode::OtherPolicy, 'Akun ditangguhkan untuk peninjauan.', 'Catatan internal.');

        $this->assertSame(UserStatus::Suspended, $member->fresh()->status);
        $this->assertDatabaseMissing('sessions', ['user_id' => $member->id]);
        $this->assertDatabaseCount('moderation_actions', 1);
        $this->post(route('login.store'), ['phone' => $member->phone, 'password' => 'password'])->assertSessionHasErrors('phone');
        $this->get(route('marketplace.seller', $seller->slug))->assertNotFound();
        $this->get(route('marketplace.product', $product->slug))->assertNotFound();
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->assertSame(ProductModerationStatus::None, $product->fresh()->moderation_status);
    }

    public function test_account_authorization_self_admin_and_last_super_admin_safety(): void
    {
        $moderator = User::factory()->moderator()->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $service = app(AccountModerationService::class);

        $this->expectValidation(fn () => $service->suspend($moderator, $moderator, ...$this->reasonArguments()));
        $this->expectValidation(fn () => $service->suspend($superAdmin, $moderator, ...$this->reasonArguments()));
        $this->expectValidation(fn () => $service->block($superAdmin, $superAdmin, ...$this->reasonArguments()));

        $secondSuper = User::factory()->superAdmin()->create();
        $service->suspend($secondSuper, $superAdmin, ...$this->reasonArguments());
        $this->assertSame(UserStatus::Suspended, $secondSuper->fresh()->status);
    }

    public function test_super_admin_blocks_and_unblocks_member_with_reversal_audit(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $member = User::factory()->create();
        $service = app(AccountModerationService::class);

        $service->block($member, $superAdmin, ...$this->reasonArguments());
        $service->block($member, $superAdmin, ...$this->reasonArguments());
        $this->assertSame(UserStatus::Blocked, $member->fresh()->status);
        $this->post(route('login.store'), ['phone' => $member->phone, 'password' => 'password'])->assertSessionHasErrors('phone');

        $service->unblock($member, $superAdmin, ...$this->reasonArguments());
        $service->unblock($member, $superAdmin, ...$this->reasonArguments());
        $this->assertSame(UserStatus::Active, $member->fresh()->status);
        $this->assertDatabaseCount('moderation_actions', 2);
        $this->assertNotNull(ModerationAction::query()->where('action', ModerationAction::ACCOUNT_UNBLOCKED)->sole()->reverses_moderation_action_id);
    }

    public function test_merchant_revocation_preserves_identity_and_hides_umkm_without_touching_product(): void
    {
        $admin = User::factory()->moderator()->create();
        $seller = $this->createSeller();
        $seller->forceFill(['seller_type' => SellerType::Merchant, 'verification_status' => SellerVerificationStatus::Verified, 'verified_at' => now(), 'verified_by' => $admin->id])->save();
        $product = $this->activeProduct($seller->user, $seller);
        $product->forceFill(['listing_space' => 'umkm', 'expires_at' => null])->save();
        $service = app(RevokeMerchantVerification::class);

        $service->execute($seller, $admin, ...$this->reasonArguments());
        $service->execute($seller, $admin, ...$this->reasonArguments());

        $this->assertSame(SellerType::Merchant, $seller->fresh()->seller_type);
        $this->assertSame(SellerVerificationStatus::Unverified, $seller->fresh()->verification_status);
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->get(route('marketplace.product', $product->slug))->assertNotFound();
        $this->assertDatabaseCount('moderation_actions', 1);

        $revocation = ModerationAction::query()->where('action', ModerationAction::MERCHANT_VERIFICATION_REVOKED)->sole();
        $appeals = app(ModerationAppealService::class);
        $appeal = $appeals->submitSelf($revocation, $seller->user, 'Mohon verifikasi merchant ditinjau kembali berdasarkan data usaha kami.');
        $reviewer = User::factory()->superAdmin()->create();
        $appeals->claim($appeal, $reviewer);
        $appeals->overturn($appeal, $reviewer, 'Verifikasi merchant dipulihkan setelah pemeriksaan ulang.');
        $this->assertSame(SellerVerificationStatus::Verified, $seller->fresh()->verification_status);
        $this->get(route('marketplace.product', $product->slug))->assertOk();
    }

    public function test_self_service_appeal_enforces_owner_eligibility_and_uniqueness(): void
    {
        $admin = User::factory()->moderator()->create();
        $product = $this->activeProduct();
        app(GeneralProductModerationService::class)->requestRevision($product, $admin, ...$this->reasonArguments());
        $action = ModerationAction::query()->sole();
        $owner = $product->sellerProfile->user;
        $other = User::factory()->create();
        $service = app(ModerationAppealService::class);

        $appeal = $service->submitSelf($action, $owner, 'Saya telah memperbaiki konteks dan memohon peninjauan ulang.');
        $same = $service->submitSelf($action, $owner, 'Permintaan banding duplikat yang seharusnya aman.');
        $this->assertTrue($appeal->is($same));
        $this->expectValidation(fn () => $service->submitSelf($action, $other, 'Saya bukan pemilik produk dan tidak berhak mengajukan.'));
        $this->assertDatabaseCount('moderation_appeals', 1);
        $this->actingAs($owner)->get(route('appeals.index'))
            ->assertOk()
            ->assertSee(ModerationReasonCode::OtherPolicy->label())
            ->assertSee('Tindakan diperlukan berdasarkan pemeriksaan kebijakan.')
            ->assertDontSee('Catatan internal pengujian.');
    }

    public function test_operator_assisted_account_appeal_derives_appellant_and_does_not_restore_access(): void
    {
        $admin = User::factory()->moderator()->create();
        $reviewer = User::factory()->superAdmin()->create();
        $member = User::factory()->create();
        app(AccountModerationService::class)->suspend($member, $admin, ...$this->reasonArguments());
        $action = ModerationAction::query()->where('action', ModerationAction::ACCOUNT_SUSPENDED)->sole();

        $response = $this->actingAs($admin)->post(route('admin.appeals.store-account', $action), [
            'reason' => 'Operator mencatat permohonan setelah verifikasi identitas di luar aplikasi.',
            'appellant_user_id' => User::factory()->create()->id,
        ]);
        $response->assertSessionHasErrors('appellant_user_id');

        $appeal = app(ModerationAppealService::class)->submitForAccount($action, $admin, 'Operator mencatat permohonan setelah verifikasi identitas di luar aplikasi.');
        $this->assertSame($member->id, $appeal->appellant_user_id);
        $this->assertSame(UserStatus::Suspended, $member->fresh()->status);
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee($member->name);
        $this->get(route('admin.users.show', $member))->assertOk()->assertSee('Tindakan diperlukan berdasarkan pemeriksaan kebijakan.');
        $this->get(route('admin.appeals.index'))->assertOk()->assertSee('Banding #'.$appeal->id);
        $this->get(route('admin.appeals.show', $appeal))->assertOk()->assertSee($appeal->reason);
        $this->actingAs($member)->post(route('appeals.store', $action), ['reason' => str_repeat('alasan ', 4)])->assertRedirect(route('login'));

        app(ModerationAppealService::class)->claim($appeal, $reviewer);
        app(ModerationAppealService::class)->uphold($appeal, $reviewer, 'Keputusan tetap berlaku setelah pemeriksaan ulang.');
        $this->assertSame(ModerationAppealStatus::Upheld, $appeal->fresh()->status);
        $this->assertSame(UserStatus::Suspended, $member->fresh()->status);
    }

    public function test_appeal_overturn_is_reviewer_owned_and_does_not_override_later_enforcement(): void
    {
        $originalAdmin = User::factory()->moderator()->create();
        $reviewer = User::factory()->superAdmin()->create();
        $otherAdmin = User::factory()->moderator()->create();
        $member = User::factory()->create();
        $accounts = app(AccountModerationService::class);
        $appeals = app(ModerationAppealService::class);
        $accounts->suspend($member, $originalAdmin, ...$this->reasonArguments());
        $suspension = ModerationAction::query()->where('action', ModerationAction::ACCOUNT_SUSPENDED)->sole();
        $appeal = $appeals->submitForAccount($suspension, $reviewer, 'Permohonan banding akun dicatat oleh operator resmi.');

        $this->expectValidation(fn () => $appeals->claim($appeal, $originalAdmin));
        $appeals->claim($appeal, $reviewer);
        $this->expectValidation(fn () => $appeals->uphold($appeal, $otherAdmin, 'Admin lain tidak boleh mengambil keputusan ini.'));

        $accounts->block($member, $reviewer, ...$this->reasonArguments());
        $this->expectValidation(fn () => $appeals->overturn($appeal, $reviewer, 'Penangguhan lama dibatalkan setelah peninjauan.'));
        $this->assertSame(UserStatus::Blocked, $member->fresh()->status);
        $this->assertSame(ModerationAppealStatus::Reviewing, $appeal->fresh()->status);
    }

    public function test_overturning_account_block_requires_super_admin(): void
    {
        $enforcer = User::factory()->superAdmin()->create();
        $moderator = User::factory()->moderator()->create();
        $member = User::factory()->create();
        app(AccountModerationService::class)->block($member, $enforcer, ...$this->reasonArguments());
        $action = ModerationAction::query()->where('action', ModerationAction::ACCOUNT_BLOCKED)->sole();
        $appeals = app(ModerationAppealService::class);
        $appeal = $appeals->submitForAccount($action, $moderator, 'Operator mencatat permohonan banding blokir akun.');
        $appeals->claim($appeal, $moderator);

        $this->expectException(AuthorizationException::class);
        $appeals->overturn($appeal, $moderator, 'Blokir diminta untuk dibatalkan setelah peninjauan.');
    }

    public function test_product_seller_and_merchant_overturns_preserve_independent_boundaries(): void
    {
        $admin = User::factory()->moderator()->create();
        $reviewer = User::factory()->superAdmin()->create();
        $seller = $this->createSeller();
        $product = $this->activeProduct($seller->user, $seller);
        app(GeneralProductModerationService::class)->suspend($product, $admin, ...$this->reasonArguments());
        $action = ModerationAction::query()->where('action', ModerationAction::PRODUCT_SUSPENDED)->sole();
        $appeal = app(ModerationAppealService::class)->submitSelf($action, $seller->user, 'Mohon tinjau kembali penangguhan produk yang saya kelola.');
        app(SellerModerationService::class)->suspend($seller, $admin, ...$this->reasonArguments());

        app(ModerationAppealService::class)->claim($appeal, $reviewer);
        app(ModerationAppealService::class)->overturn($appeal, $reviewer, 'Penangguhan produk dibatalkan setelah peninjauan.');

        $this->assertSame(ProductModerationStatus::None, $product->fresh()->moderation_status);
        $this->assertSame('suspended', $seller->fresh()->operational_status->value);
        $this->get(route('marketplace.product', $product->slug))->assertNotFound();
    }

    private function activeProduct(?User $owner = null, ?SellerProfile $seller = null)
    {
        $product = $this->createProduct($seller ?? $this->createSeller($owner));
        $this->createProductImage($product, primary: true);
        $product->forceFill(['status' => ProductStatus::Active, 'published_at' => now(), 'expires_at' => now()->addDays(30)])->save();

        return $product->fresh(['sellerProfile.user']);
    }

    private function reasonArguments(): array
    {
        return [ModerationReasonCode::OtherPolicy, 'Tindakan diperlukan berdasarkan pemeriksaan kebijakan.', 'Catatan internal pengujian.'];
    }

    private function expectValidation(callable $callback): void
    {
        try {
            $callback();
            $this->fail('ValidationException was expected.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }
    }
}
