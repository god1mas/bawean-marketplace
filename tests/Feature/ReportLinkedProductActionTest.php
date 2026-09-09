<?php

namespace Tests\Feature;

use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\ReportPriority;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ModerationAction;
use App\Models\Product;
use App\Models\Report;
use App\Models\User;
use App\Services\TrustSafety\CreateReportService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Str;
use LogicException;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class ReportLinkedProductActionTest extends TestCase
{
    use CreatesCatalogRecords, DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_assigned_reviewer_suspends_product_once_and_presentations_remain_private(): void
    {
        $owner = User::factory()->create();
        $reporter = User::factory()->create(['name' => 'IDENTITAS-PELAPOR-RAHASIA']);
        $product = $this->activeProduct($owner);
        $report = $this->report($product, $reporter);
        $report->forceFill([
            'reporter_contact' => 'KONTAK-PELAPOR-RAHASIA',
        ])->save();
        $admin = $this->admin();

        $this->actingAs($owner)->get(route('seller.profile.create'))
            ->assertViewHas('counts', fn (array $counts): bool => $counts === [
                'total' => 1,
                'draft' => 0,
                'active' => 1,
                'suspended' => 0,
            ]);

        $this->actingAs($admin)->patch(route('admin.reports.claim', $report));
        $report->forceFill(['admin_note' => 'CATATAN-INTERNAL-RAHASIA'])->save();
        $payload = [
            'confirmation' => '1',
            'seller_message' => 'Periksa kembali informasi produk sebelum peninjauan dilanjutkan.',
        ];

        $this->patch(route('admin.reports.suspend-product', $report), $payload)->assertRedirect();
        $this->patch(route('admin.reports.suspend-product', $report), $payload)->assertRedirect();

        $this->assertSame(ProductModerationStatus::Suspended, $product->fresh()->moderation_status);
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->assertDatabaseCount('moderation_actions', 2);
        $this->assertDatabaseHas('moderation_actions', [
            'report_id' => $report->id,
            'product_id' => $product->id,
            'admin_user_id' => $admin->id,
            'action' => ModerationAction::REPORT_PRODUCT_SUSPENDED,
            'note' => $payload['seller_message'],
        ]);

        $this->get(route('marketplace.product', $product->slug))->assertNotFound();
        $this->actingAs($owner)->get(route('seller.products.index'))
            ->assertOk()
            ->assertSee('>Ditangguhkan</span>', false)
            ->assertDontSee('>Aktif</span>', false)
            ->assertSee($payload['seller_message'])
            ->assertSee(route('seller.products.edit', $product))
            ->assertDontSee('IDENTITAS-PELAPOR-RAHASIA')
            ->assertDontSee('KONTAK-PELAPOR-RAHASIA')
            ->assertDontSee('CATATAN-INTERNAL-RAHASIA')
            ->assertDontSee('Terbitkan')
            ->assertDontSee('Aktifkan kembali')
            ->assertDontSee('Perpanjang 30 hari');
        $this->get(route('seller.profile.create'))
            ->assertViewHas('counts', fn (array $counts): bool => $counts === [
                'total' => 1,
                'draft' => 0,
                'active' => 0,
                'suspended' => 1,
            ]);
        $this->actingAs($reporter)->get(route('reports.index'))
            ->assertOk()
            ->assertDontSee($payload['seller_message'])
            ->assertDontSee('CATATAN-INTERNAL-RAHASIA');

        $this->actingAs($admin)->patch(route('admin.reports.restore-product', $report), $this->restorationPayload());
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->assertSame(ProductModerationStatus::None, $product->fresh()->moderation_status);
        $this->actingAs($owner)->get(route('seller.profile.create'))
            ->assertViewHas('counts', fn (array $counts): bool => $counts === [
                'total' => 1,
                'draft' => 0,
                'active' => 1,
                'suspended' => 0,
            ]);
    }

    public function test_product_action_authorization_target_binding_and_payload_are_enforced(): void
    {
        $product = $this->activeProduct();
        $otherProduct = $this->activeProduct();
        $report = $this->report($product);
        $reviewer = $this->admin();
        $otherAdmin = $this->admin();
        $member = User::factory()->create();
        $inactiveAdmin = $this->admin(['status' => UserStatus::Suspended]);
        $payload = $this->suspensionPayload();

        $this->patch(route('admin.reports.suspend-product', $report), $payload)->assertRedirect(route('login'));
        $this->actingAs($member)->patch(route('admin.reports.suspend-product', $report), $payload)->assertForbidden();
        $this->actingAs($inactiveAdmin)->patch(route('admin.reports.suspend-product', $report), $payload)->assertRedirect(route('login'));

        $this->actingAs($reviewer)->patch(route('admin.reports.claim', $report));
        $this->actingAs($otherAdmin)->patch(route('admin.reports.suspend-product', $report), $payload)
            ->assertSessionHasErrors('product_action');

        $this->actingAs($reviewer)->patch(route('admin.reports.suspend-product', $report), [
            ...$payload,
            'product_id' => $otherProduct->id,
            'moderation_status' => ProductModerationStatus::None->value,
            'action' => 'forged',
        ])->assertSessionHasErrors(['product_id', 'moderation_status', 'action']);

        $this->assertSame(ProductModerationStatus::None, $product->fresh()->moderation_status);
        $this->assertSame(ProductModerationStatus::None, $otherProduct->fresh()->moderation_status);
    }

    public function test_seller_target_report_cannot_trigger_product_action(): void
    {
        $admin = $this->admin();
        $report = new Report;
        $report->forceFill([
            'report_number' => 'RPT-'.Str::upper(Str::random(12)),
            'seller_profile_id' => $this->createSeller()->id,
            'reason' => ReportReason::Other,
            'description' => 'Laporan terhadap profil penjual untuk pengujian.',
            'priority' => ReportPriority::Normal,
            'status' => ReportStatus::Reviewing,
            'assigned_admin_id' => $admin->id,
        ])->save();

        $this->actingAs($admin)->patch(route('admin.reports.suspend-product', $report), $this->suspensionPayload())
            ->assertSessionHasErrors('product_action');
        $this->assertDatabaseMissing('moderation_actions', [
            'report_id' => $report->id,
            'action' => ModerationAction::REPORT_PRODUCT_SUSPENDED,
        ]);
    }

    public function test_restore_is_idempotent_and_waits_for_other_report_suspensions(): void
    {
        $product = $this->activeProduct();
        $firstReport = $this->report($product);
        $secondReport = $this->report($product);
        $firstAdmin = $this->admin();
        $secondAdmin = $this->admin();

        $this->actingAs($firstAdmin)->patch(route('admin.reports.claim', $firstReport));
        $this->patch(route('admin.reports.suspend-product', $firstReport), $this->suspensionPayload());
        $this->actingAs($secondAdmin)->patch(route('admin.reports.claim', $secondReport));
        $this->patch(route('admin.reports.suspend-product', $secondReport), $this->suspensionPayload([
            'seller_message' => 'Produk tetap ditinjau karena terdapat laporan aktif lainnya.',
        ]));

        $this->actingAs($firstAdmin)->patch(route('admin.reports.restore-product', $firstReport), $this->restorationPayload())->assertRedirect();
        $this->patch(route('admin.reports.restore-product', $firstReport), $this->restorationPayload())->assertRedirect();
        $this->assertSame(ProductModerationStatus::Suspended, $product->fresh()->moderation_status);
        $this->assertDatabaseCount('moderation_actions', 5);
        $this->assertSame(
            ProductModerationStatus::Suspended->value,
            $this->restorationAction($firstReport)->metadata['moderation_status']['to'],
        );

        $this->actingAs($secondAdmin)->patch(route('admin.reports.restore-product', $secondReport), $this->restorationPayload())->assertRedirect();
        $this->patch(route('admin.reports.restore-product', $secondReport), $this->restorationPayload())->assertRedirect();
        $this->assertSame(ProductModerationStatus::None, $product->fresh()->moderation_status);
        $this->assertDatabaseCount('moderation_actions', 6);
        $this->assertSame(
            ProductModerationStatus::None->value,
            $this->restorationAction($secondReport)->metadata['moderation_status']['to'],
        );
        $this->get(route('marketplace.product', $product->slug))->assertOk();
    }

    public function test_moderation_audit_records_are_append_only(): void
    {
        $product = $this->activeProduct();
        $report = $this->report($product);
        $admin = $this->admin();

        $this->actingAs($admin)->patch(route('admin.reports.claim', $report));
        $this->patch(route('admin.reports.suspend-product', $report), $this->suspensionPayload());
        $action = ModerationAction::query()
            ->where('report_id', $report->id)
            ->where('action', ModerationAction::REPORT_PRODUCT_SUSPENDED)
            ->sole();

        try {
            $action->forceFill(['note' => 'Audit yang diubah'])->save();
            $this->fail('Moderation action update should have been rejected.');
        } catch (LogicException) {
            $this->assertSame(
                $this->suspensionPayload()['seller_message'],
                $action->fresh()->note,
            );
        }

        try {
            $action->fresh()->delete();
            $this->fail('Moderation action deletion should have been rejected.');
        } catch (LogicException) {
            $this->assertDatabaseHas('moderation_actions', ['id' => $action->id]);
        }
    }

    public function test_restore_never_changes_ineligible_commercial_lifecycle(): void
    {
        foreach ([ProductStatus::Sold, ProductStatus::Expired, ProductStatus::Archived] as $status) {
            $product = $this->activeProduct();
            $report = $this->report($product);
            $admin = $this->admin();
            $this->actingAs($admin)->patch(route('admin.reports.claim', $report));
            $this->patch(route('admin.reports.suspend-product', $report), $this->suspensionPayload());
            $product->forceFill(['status' => $status])->save();

            $this->patch(route('admin.reports.restore-product', $report), $this->restorationPayload())
                ->assertSessionHasErrors('product_action');
            $this->assertSame($status, $product->fresh()->status);
            $this->assertSame(ProductModerationStatus::Suspended, $product->fresh()->moderation_status);
        }
    }

    public function test_admin_navigation_and_applicable_action_controls_render(): void
    {
        $report = $this->report($this->activeProduct());
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Verifikasi merchant')
            ->assertSee('Laporan')
            ->assertSee('aria-current="page"', false);
        $this->get(route('admin.verifications.index'))
            ->assertOk()
            ->assertSee('Verifikasi merchant')
            ->assertSee('Laporan');

        $this->patch(route('admin.reports.claim', $report));
        $this->get(route('admin.reports.show', $report))
            ->assertOk()
            ->assertSee('Tangguhkan sementara')
            ->assertSee('tidak otomatis menangguhkan produk');
    }

    private function activeProduct(?User $owner = null): Product
    {
        $product = $this->createProduct($this->createSeller($owner));
        $this->createProductImage($product, primary: true);
        $product->forceFill([
            'status' => ProductStatus::Active,
            'published_at' => now(),
            'expires_at' => now()->addDays(30),
        ])->save();

        return $product;
    }

    private function report(Product $product, ?User $reporter = null): Report
    {
        return app(CreateReportService::class)->create(
            $product,
            $reporter ?? User::factory()->create(),
            ReportReason::IllegalItem,
            'Deskripsi laporan produk untuk pemeriksaan admin.',
            null,
        );
    }

    private function admin(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['role' => UserRole::Admin], $attributes));
    }

    private function suspensionPayload(array $overrides = []): array
    {
        return array_merge([
            'confirmation' => '1',
            'seller_message' => 'Periksa kembali informasi produk sebelum peninjauan dilanjutkan.',
        ], $overrides);
    }

    private function restorationPayload(): array
    {
        return [
            'confirmation' => '1',
            'restoration_note' => 'Produk memenuhi syarat untuk dipulihkan dari penangguhan laporan.',
        ];
    }

    private function restorationAction(Report $report): ModerationAction
    {
        return ModerationAction::query()
            ->where('report_id', $report->id)
            ->where('action', ModerationAction::REPORT_PRODUCT_RESTORED)
            ->sole();
    }
}
