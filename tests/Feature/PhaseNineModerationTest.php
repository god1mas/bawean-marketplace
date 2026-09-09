<?php

namespace Tests\Feature;

use App\Enums\ModerationReasonCode;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Enums\SellerOperationalStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ModerationAction;
use App\Models\Product;
use App\Models\Report;
use App\Models\User;
use App\Services\TrustSafety\CreateReportService;
use App\Services\TrustSafety\GeneralProductModerationService;
use App\Services\TrustSafety\ReportProductModerationService;
use App\Services\TrustSafety\SellerModerationService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Gate;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class PhaseNineModerationTest extends TestCase
{
    use CreatesCatalogRecords, DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_capability_tiers_are_enforced_server_side(): void
    {
        $member = User::factory()->create();
        $moderator = User::factory()->moderator()->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $inactiveAdmin = User::factory()->moderator()->create(['status' => UserStatus::Suspended]);
        $unclassifiedAdmin = User::factory()->create(['role' => UserRole::Admin]);
        $unclassifiedAdmin->forceFill(['admin_level' => null])->save();

        $this->assertFalse(Gate::forUser($member)->allows('access-admin'));
        $this->assertTrue(Gate::forUser($moderator)->allows('moderate-platform'));
        $this->assertFalse(Gate::forUser($moderator)->allows('access-super-admin'));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('access-super-admin'));
        $this->assertFalse(Gate::forUser($inactiveAdmin)->allows('access-admin'));
        $this->assertFalse(Gate::forUser($unclassifiedAdmin)->allows('access-admin'));

        $this->actingAs($member)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($moderator)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Laporan')
            ->assertSee('Verifikasi merchant')
            ->assertSee('Moderasi produk')
            ->assertSee('Penjual');
    }

    public function test_product_moderation_transitions_are_audited_and_replay_safe(): void
    {
        $admin = User::factory()->moderator()->create();
        $product = $this->activeProduct();
        $service = app(GeneralProductModerationService::class);

        $service->requestRevision($product, $admin, ModerationReasonCode::OtherPolicy, 'Perbaiki rincian produk.', 'Catatan internal.');
        $service->requestRevision($product, $admin, ModerationReasonCode::OtherPolicy, 'Perbaiki rincian produk.', 'Catatan internal.');

        $this->assertSame(ProductModerationStatus::RevisionRequired, $product->fresh()->moderation_status);
        $this->assertDatabaseCount('moderation_actions', 1);
        $this->assertDatabaseHas('moderation_actions', [
            'product_id' => $product->id,
            'admin_user_id' => $admin->id,
            'action' => ModerationAction::PRODUCT_REVISION_REQUIRED,
            'reason_code' => ModerationReasonCode::OtherPolicy->value,
            'subject_message' => 'Perbaiki rincian produk.',
            'note' => 'Catatan internal.',
        ]);

        $service->resubmit($product, $product->sellerProfile->user);
        $this->assertSame(ProductModerationStatus::PendingReview, $product->fresh()->moderation_status);
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
    }

    public function test_rejected_product_requires_admin_reopen_before_seller_resubmission(): void
    {
        $admin = User::factory()->moderator()->create();
        $product = $this->activeProduct();
        $service = app(GeneralProductModerationService::class);

        $service->reject($product, $admin, ModerationReasonCode::ProhibitedService, 'Produk tidak memenuhi kebijakan.', null);

        $this->assertFalse(Gate::forUser($product->sellerProfile->user)->allows('update', $product->fresh()));
        $this->assertFalse(Gate::forUser($product->sellerProfile->user)->allows('resubmit', $product->fresh()));
        $this->get(route('marketplace.product', $product->slug))->assertNotFound();

        $service->reopen($product, $admin, ModerationReasonCode::OtherPolicy, 'Silakan perbaiki produk.', null);

        $this->assertSame(ProductModerationStatus::RevisionRequired, $product->fresh()->moderation_status);
        $this->assertTrue(Gate::forUser($product->sellerProfile->user)->allows('update', $product->fresh()));
        $this->assertDatabaseHas('moderation_actions', [
            'product_id' => $product->id,
            'action' => ModerationAction::PRODUCT_REOPENED,
        ]);
    }

    public function test_general_and_report_suspensions_only_clear_after_both_are_restored(): void
    {
        $admin = User::factory()->moderator()->create();
        $product = $this->activeProduct();
        $report = $this->reviewingReport($product, $admin);
        $general = app(GeneralProductModerationService::class);
        $reportModeration = app(ReportProductModerationService::class);

        $general->suspend($product, $admin, ModerationReasonCode::FraudOrScam, 'Produk sedang ditangguhkan.', null);
        $reportModeration->suspend($report, $admin, 'Produk ditangguhkan dari laporan.');
        $reportModeration->restore($report, $admin, 'Penangguhan laporan dipulihkan.');

        $this->assertSame(ProductModerationStatus::Suspended, $product->fresh()->moderation_status);

        $general->restore($product, $admin, ModerationReasonCode::OtherPolicy, 'Penangguhan umum dipulihkan.', null);

        $this->assertSame(ProductModerationStatus::None, $product->fresh()->moderation_status);
        $this->assertSame(4, ModerationAction::query()->where('product_id', $product->id)->count());
        $this->assertSame(2, ModerationAction::query()->where('product_id', $product->id)->whereNotNull('reverses_moderation_action_id')->count());
    }

    public function test_restoring_general_suspension_keeps_active_report_enforcement(): void
    {
        $admin = User::factory()->moderator()->create();
        $product = $this->activeProduct();
        $report = $this->reviewingReport($product, $admin);
        $general = app(GeneralProductModerationService::class);
        $reportModeration = app(ReportProductModerationService::class);

        $reportModeration->suspend($report, $admin, 'Produk ditangguhkan dari laporan.');
        $general->suspend($product, $admin, ModerationReasonCode::Counterfeit, 'Produk sedang ditangguhkan.', null);
        $general->restore($product, $admin, ModerationReasonCode::OtherPolicy, 'Penangguhan umum dipulihkan.', null);

        $this->assertSame(ProductModerationStatus::Suspended, $product->fresh()->moderation_status);

        $reportModeration->restore($report, $admin, 'Penangguhan laporan dipulihkan.');
        $this->assertSame(ProductModerationStatus::None, $product->fresh()->moderation_status);
    }

    public function test_seller_suspension_is_audited_without_mutating_products_and_hides_public_content(): void
    {
        $admin = User::factory()->moderator()->create();
        $seller = $this->createSeller();
        $product = $this->activeProduct($seller->user, $seller);
        $service = app(SellerModerationService::class);

        $service->suspend($seller, $admin, ModerationReasonCode::FraudOrScam, 'Akses jual ditangguhkan.', 'Catatan admin rahasia.');
        $service->suspend($seller, $admin, ModerationReasonCode::FraudOrScam, 'Akses jual ditangguhkan.', 'Catatan admin rahasia.');

        $this->assertSame(SellerOperationalStatus::Suspended, $seller->fresh()->operational_status);
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->assertSame(ProductModerationStatus::None, $product->fresh()->moderation_status);
        $this->assertDatabaseCount('moderation_actions', 1);
        $this->get(route('marketplace.seller', $seller->slug))->assertNotFound();
        $this->get(route('marketplace.product', $product->slug))->assertNotFound();
        $this->actingAs($seller->user)->get(route('seller.profile.create'))
            ->assertOk()
            ->assertSee(ModerationReasonCode::FraudOrScam->label())
            ->assertSee('Akses jual ditangguhkan.')
            ->assertDontSee('Catatan admin rahasia.');
        $this->get(route('seller.merchant-verification.create'))
            ->assertOk()
            ->assertSee('Verifikasi merchant belum tersedia')
            ->assertDontSee('Kirim pengajuan merchant');
        $this->assertFalse(Gate::forUser($seller->user)->allows('publish', $product));
        $this->assertTrue(Gate::forUser($seller->user)->allows('update', $product));
    }

    public function test_illegal_item_report_does_not_automatically_enforce_or_assign_a_reason_code(): void
    {
        $product = $this->activeProduct();

        app(CreateReportService::class)->create(
            $product,
            User::factory()->create(),
            ReportReason::IllegalItem,
            'Laporan harus diperiksa manusia sebelum tindakan enforcement.',
            null,
        );

        $this->assertSame(ProductModerationStatus::None, $product->fresh()->moderation_status);
        $this->assertDatabaseCount('moderation_actions', 0);
        $this->assertDatabaseHas('reports', [
            'product_id' => $product->id,
            'reason' => ReportReason::IllegalItem->value,
            'status' => ReportStatus::Pending->value,
        ]);
    }

    public function test_restoring_seller_does_not_clear_independent_product_moderation(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $seller = $this->createSeller();
        $product = $this->activeProduct($seller->user, $seller);
        $sellerService = app(SellerModerationService::class);

        app(GeneralProductModerationService::class)->suspend($product, $admin, ModerationReasonCode::IllegalOrDangerous, 'Produk ditangguhkan.', null);
        $sellerService->suspend($seller, $admin, ModerationReasonCode::OtherPolicy, 'Profil ditangguhkan.', null);
        $sellerService->restore($seller, $admin, ModerationReasonCode::OtherPolicy, 'Profil dipulihkan.', null);

        $this->assertSame(SellerOperationalStatus::Active, $seller->fresh()->operational_status);
        $this->assertSame(ProductModerationStatus::Suspended, $product->fresh()->moderation_status);
        $this->get(route('marketplace.seller', $seller->slug))->assertOk();
        $this->get(route('marketplace.product', $product->slug))->assertNotFound();

        $restoration = ModerationAction::query()->where('action', ModerationAction::SELLER_RESTORED)->sole();
        $this->assertNotNull($restoration->reverses_moderation_action_id);
    }

    private function activeProduct(?User $owner = null, $seller = null): Product
    {
        $seller ??= $this->createSeller($owner);
        $product = $this->createProduct($seller);
        $this->createProductImage($product, primary: true);
        $product->forceFill([
            'status' => ProductStatus::Active,
            'published_at' => now(),
            'expires_at' => now()->addDays(30),
        ])->save();

        return $product->fresh(['sellerProfile.user']);
    }

    private function reviewingReport(Product $product, User $admin): Report
    {
        $report = app(CreateReportService::class)->create(
            $product,
            User::factory()->create(),
            ReportReason::IllegalItem,
            'Laporan produk untuk pengujian moderasi gabungan.',
            null,
        );
        $report->forceFill([
            'status' => ReportStatus::Reviewing,
            'assigned_admin_id' => $admin->id,
        ])->save();

        return $report;
    }
}
