<?php

namespace Tests\Feature;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ModerationAction;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;
use App\Services\TrustSafety\CreateReportService;
use App\Services\TrustSafety\ReportWorkflowService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class ReportWorkflowTest extends TestCase
{
    use CreatesCatalogRecords;
    use DatabaseMigrations;

    public function test_canonical_report_state_machine_allows_only_locked_transitions(): void
    {
        $this->assertSame([ReportStatus::Reviewing], ReportStatus::Pending->allowedTransitions());
        $this->assertSame(
            [ReportStatus::Resolved, ReportStatus::Rejected],
            ReportStatus::Reviewing->allowedTransitions(),
        );
        $this->assertTrue(ReportStatus::Pending->canTransitionTo(ReportStatus::Reviewing));
        $this->assertFalse(ReportStatus::Pending->canTransitionTo(ReportStatus::Resolved));
        $this->assertTrue(ReportStatus::Resolved->isTerminal());
        $this->assertTrue(ReportStatus::Rejected->isTerminal());
        $this->assertSame([], ReportStatus::Resolved->allowedTransitions());
        $this->assertSame([], ReportStatus::Rejected->allowedTransitions());
    }

    public function test_first_active_admin_claims_pending_report_atomically_with_history_and_audit(): void
    {
        $report = $this->pendingReport();
        $admin = $this->admin();

        $claimed = app(ReportWorkflowService::class)->claim($report, $admin);

        $this->assertSame(ReportStatus::Reviewing, $claimed->status);
        $this->assertSame($admin->id, $claimed->assigned_admin_id);
        $this->assertNull($claimed->resolution);
        $this->assertNull($claimed->resolved_at);
        $this->assertTrue($claimed->hasConsistentWorkflowState());
        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $report->id,
            'actor_user_id' => $admin->id,
            'from_status' => ReportStatus::Pending->value,
            'to_status' => ReportStatus::Reviewing->value,
        ]);
        $this->assertDatabaseHas('moderation_actions', [
            'admin_user_id' => $admin->id,
            'action' => ModerationAction::REPORT_REVIEW_STARTED,
            'report_id' => $report->id,
        ]);
        $this->assertDatabaseCount('report_status_histories', 2);
        $this->assertDatabaseCount('moderation_actions', 1);
    }

    public function test_claim_replay_preserves_first_reviewer_without_duplicate_records(): void
    {
        $report = $this->pendingReport();
        $firstAdmin = $this->admin();
        $otherAdmin = $this->admin();
        $workflow = app(ReportWorkflowService::class);

        $workflow->claim($report, $firstAdmin);
        $replayed = $workflow->claim($report, $firstAdmin);

        $this->assertSame($firstAdmin->id, $replayed->assigned_admin_id);
        $this->assertDatabaseCount('report_status_histories', 2);
        $this->assertDatabaseCount('moderation_actions', 1);

        $this->assertThrows(
            fn () => $workflow->claim($report, $otherAdmin),
            ValidationException::class,
        );
        $this->assertSame($firstAdmin->id, $report->fresh()->assigned_admin_id);
        $this->assertDatabaseCount('report_status_histories', 2);
        $this->assertDatabaseCount('moderation_actions', 1);
    }

    public function test_only_active_admin_can_claim_a_report(): void
    {
        $member = User::factory()->create();
        $suspended = $this->admin(['status' => UserStatus::Suspended]);
        $blocked = $this->admin(['status' => UserStatus::Blocked]);
        $deleted = $this->admin();
        $deleted->delete();

        foreach ([$member, $suspended, $blocked, $deleted] as $actor) {
            $this->assertThrows(
                fn () => app(ReportWorkflowService::class)->claim($this->pendingReport(), $actor),
                AuthorizationException::class,
            );
        }
    }

    public function test_terminal_and_inconsistent_reports_cannot_be_claimed(): void
    {
        $admin = $this->admin();
        $workflow = app(ReportWorkflowService::class);
        $terminal = $this->pendingReport();
        $terminal->forceFill([
            'status' => ReportStatus::Resolved,
            'assigned_admin_id' => $admin->id,
            'resolution' => 'Laporan telah ditangani.',
            'resolved_at' => now(),
        ])->save();

        $this->assertTrue($terminal->fresh()->hasConsistentWorkflowState());
        $this->assertThrows(fn () => $workflow->claim($terminal, $admin), ValidationException::class);

        $inconsistent = $this->pendingReport();
        $inconsistent->forceFill(['resolution' => 'Payload terminal tidak sah.'])->save();

        $this->assertFalse($inconsistent->fresh()->hasConsistentWorkflowState());
        $this->assertThrows(fn () => $workflow->claim($inconsistent, $admin), ValidationException::class);
    }

    public function test_target_and_history_models_enforce_domain_integrity(): void
    {
        $report = $this->pendingReport();
        $this->assertTrue($report->hasExactlyOneTarget());

        $report->seller_profile_id = $report->product->seller_profile_id;
        $this->assertFalse($report->hasExactlyOneTarget());

        $history = $report->histories()->firstOrFail();
        $history->note = 'Mutasi tidak sah';
        $this->assertThrows(fn () => $history->save(), LogicException::class);
        $history->refresh();
        $this->assertThrows(fn () => $history->delete(), LogicException::class);

        $impossible = new ReportStatusHistory;
        $impossible->forceFill([
            'from_status' => ReportStatus::Pending,
            'to_status' => ReportStatus::Resolved,
            'created_at' => now(),
        ]);
        $impossible->report()->associate($report);
        $this->assertThrows(fn () => $impossible->save(), LogicException::class);
    }

    private function pendingReport(): Report
    {
        return app(CreateReportService::class)->create(
            $this->createProduct($this->createSeller()),
            null,
            ReportReason::IllegalItem,
            'Produk ini perlu diperiksa oleh pengelola marketplace.',
            null,
        );
    }

    private function admin(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['role' => UserRole::Admin], $attributes));
    }
}
