<?php

namespace Tests\Feature;

use App\Enums\ProductModerationStatus;
use App\Enums\ReportPriority;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ModerationAction;
use App\Models\Report;
use App\Models\User;
use App\Services\TrustSafety\CreateReportService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class AdminReportWorkflowTest extends TestCase
{
    use CreatesCatalogRecords;
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_report_routes_enforce_authorization_and_render_operational_queue(): void
    {
        $report = $this->report();
        $this->get(route('admin.reports.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('admin.reports.show', $report))->assertForbidden();
        $this->actingAs($this->admin(['status' => UserStatus::Suspended]))->get(route('admin.reports.index'))->assertRedirect(route('login'));

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.reports.index', [
            'status' => ReportStatus::Pending->value,
            'priority' => ReportPriority::Urgent->value,
            'reason' => ReportReason::IllegalItem->value,
        ]))->assertOk()
            ->assertSee($report->report_number)
            ->assertSee('Menunggu ditinjau')
            ->assertSee('Sedang ditinjau')
            ->assertSee('Selesai ditinjau')
            ->assertSee('Ditolak')
            ->assertDontSee('Laporan ditutup')
            ->assertDontSee('reporter_ip_hash');
        $this->get(route('admin.reports.show', $report))->assertOk()->assertSee($report->description)->assertSee('Mulai pemeriksaan');
    }

    public function test_assigned_admin_can_resolve_and_reporter_sees_only_safe_resolution(): void
    {
        $reporter = User::factory()->create();
        $report = $this->report($reporter);
        $admin = $this->admin();

        $this->actingAs($admin)->patch(route('admin.reports.claim', $report))->assertRedirect();
        $this->patch(route('admin.reports.resolve', $report), [
            'confirmation' => '1',
            'resolution' => 'Laporan didukung dan telah ditangani oleh pengelola.',
            'admin_note' => 'CATATAN-INVESTIGASI-PRIVAT',
        ])->assertRedirect();

        $report->refresh();
        $this->assertSame(ReportStatus::Resolved, $report->status);
        $this->assertNotNull($report->resolved_at);
        $this->assertDatabaseHas('report_status_histories', ['report_id' => $report->id, 'from_status' => 'reviewing', 'to_status' => 'resolved']);
        $this->assertDatabaseHas('moderation_actions', ['report_id' => $report->id, 'action' => ModerationAction::REPORT_RESOLVED]);
        $this->assertDatabaseCount('report_status_histories', 3);
        $this->assertDatabaseCount('moderation_actions', 2);
        $this->assertSame(ProductModerationStatus::None, $report->product()->firstOrFail()->moderation_status);

        $this->actingAs($reporter)->get(route('reports.index'))->assertOk()
            ->assertSee('Laporan didukung dan telah ditangani oleh pengelola.')
            ->assertDontSee('CATATAN-INVESTIGASI-PRIVAT');
    }

    public function test_second_admin_cannot_take_over_or_decide_and_conflicting_decision_is_rejected(): void
    {
        $report = $this->report();
        $first = $this->admin();
        $second = $this->admin();
        $this->actingAs($first)->patch(route('admin.reports.claim', $report))->assertRedirect();

        $this->actingAs($second)->patch(route('admin.reports.claim', $report))->assertSessionHasErrors('report');
        $this->patch(route('admin.reports.resolve', $report), $this->decisionPayload())->assertSessionHasErrors('report');
        $this->assertSame($first->id, $report->fresh()->assigned_admin_id);

        $this->actingAs($first)->patch(route('admin.reports.reject', $report), $this->decisionPayload([
            'resolution' => 'Laporan ditolak karena bukti yang tersedia tidak mendukung.',
        ]))->assertRedirect();
        $this->patch(route('admin.reports.reject', $report), $this->decisionPayload())->assertRedirect();
        $this->patch(route('admin.reports.resolve', $report), $this->decisionPayload())->assertSessionHasErrors('report');

        $this->assertSame(ReportStatus::Rejected, $report->fresh()->status);
        $this->assertDatabaseCount('report_status_histories', 3);
        $this->assertDatabaseCount('moderation_actions', 2);
    }

    public function test_decision_validation_rejects_missing_confirmation_and_privileged_injection(): void
    {
        $report = $this->report();
        $admin = $this->admin();
        $this->actingAs($admin)->patch(route('admin.reports.claim', $report))->assertRedirect();

        $this->patch(route('admin.reports.resolve', $report), $this->decisionPayload([
            'confirmation' => null,
            'status' => ReportStatus::Rejected->value,
            'assigned_admin_id' => $this->admin()->id,
            'resolved_at' => now()->toDateTimeString(),
            'reporter_ip_hash' => hash('sha256', 'forged'),
            'path' => 'forged/private/path',
        ]))->assertSessionHasErrors(['confirmation', 'status', 'assigned_admin_id', 'resolved_at', 'reporter_ip_hash', 'path']);
        $this->assertSame(ReportStatus::Reviewing, $report->fresh()->status);
    }

    public function test_reporter_status_labels_follow_canonical_status_and_ignore_admin_note(): void
    {
        $reporter = User::factory()->create();
        $pending = $this->report($reporter);
        $reviewing = $this->report($reporter);
        $noteOnly = $this->report($reporter);
        $resolved = $this->report($reporter);
        $rejected = $this->report($reporter);

        foreach ([$reviewing, $noteOnly, $resolved, $rejected] as $report) {
            $admin = $this->admin();
            $this->actingAs($admin)->patch(route('admin.reports.claim', $report));

            if ($report->is($resolved)) {
                $this->patch(route('admin.reports.resolve', $report), $this->decisionPayload());
            } elseif ($report->is($rejected)) {
                $this->patch(route('admin.reports.reject', $report), $this->decisionPayload());
            }
        }

        $noteOnly->forceFill(['admin_note' => 'Catatan internal belum menyelesaikan laporan.'])->save();
        $response = $this->actingAs($reporter)->get(route('reports.index'));

        $response->assertOk()
            ->assertSee('Menunggu ditinjau')
            ->assertSee('Selesai ditinjau')
            ->assertSee('Ditolak');
        $this->assertSame(2, substr_count($response->getContent(), 'Sedang ditinjau'));
        $this->assertSame('danger', ReportStatus::Pending->badgeVariant());
        $this->assertSame('warning', ReportStatus::Reviewing->badgeVariant());
        $this->assertSame('success', ReportStatus::Resolved->badgeVariant());
        $this->assertSame('neutral', ReportStatus::Rejected->badgeVariant());
        $this->assertSame(ReportStatus::Pending, $pending->fresh()->status);
        $this->assertSame(ReportStatus::Reviewing, $noteOnly->fresh()->status);
        $this->assertNull($noteOnly->fresh()->resolved_at);
    }

    private function report(?User $reporter = null): Report
    {
        return app(CreateReportService::class)->create($this->createProduct($this->createSeller()), $reporter, ReportReason::IllegalItem, 'Deskripsi laporan untuk pemeriksaan admin.', null);
    }

    private function admin(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['role' => UserRole::Admin], $attributes));
    }

    private function decisionPayload(array $overrides = []): array
    {
        return array_merge(['confirmation' => '1', 'resolution' => 'Keputusan laporan telah dicatat secara aman.', 'admin_note' => 'Catatan internal admin.'], $overrides);
    }
}
