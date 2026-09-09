<?php

namespace Tests\Feature;

use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\ReportPriority;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Enums\UserStatus;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class ReportingTest extends TestCase
{
    use CreatesCatalogRecords;
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_reporting_schema_and_initial_history_match_the_database_design(): void
    {
        $this->assertTrue(Schema::hasColumns('reports', [
            'report_number', 'reporter_user_id', 'reporter_contact', 'reporter_ip_hash',
            'product_id', 'seller_profile_id', 'reason', 'description', 'evidence_path',
            'priority', 'status', 'assigned_admin_id', 'resolution', 'admin_note', 'resolved_at',
        ]));
        $this->assertTrue(Schema::hasColumns('report_status_histories', [
            'report_id', 'actor_user_id', 'from_status', 'to_status', 'note', 'created_at',
        ]));

        $product = $this->publicProduct();
        $this->submitGuestReport($product)->assertSessionHas('status');
        $report = Report::query()->sole();

        $this->assertSame(ReportReason::IllegalItem, $report->reason);
        $this->assertSame(ReportPriority::Urgent, $report->priority);
        $this->assertSame(ReportStatus::Pending, $report->status);
        $this->assertNull($report->reporter_user_id);
        $this->assertNull($report->reporter_ip_hash);
        $this->assertMatchesRegularExpression('/\ALB-\d{4}-[A-Z0-9]{12}\z/', $report->report_number);
        $this->assertDatabaseHas('report_status_histories', [
            'report_id' => $report->id,
            'actor_user_id' => null,
            'from_status' => null,
            'to_status' => ReportStatus::Pending->value,
        ]);
    }

    public function test_guest_form_and_submission_only_allow_illegal_item_without_identity_fingerprinting(): void
    {
        $product = $this->publicProduct();

        $this->get(route('reports.create', $product))
            ->assertOk()
            ->assertSee(ReportReason::IllegalItem->label())
            ->assertDontSee(ReportReason::Fraud->label())
            ->assertSee('Pelaporan tanpa akun');

        $this->withSession(['guest_report_challenge' => hash('sha256', '8')])
            ->post(route('reports.store', $product), $this->validPayload([
                'reason' => ReportReason::Fraud->value,
                'challenge_answer' => 8,
            ]))
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_guest_cannot_forge_reporter_target_or_privileged_state(): void
    {
        $product = $this->publicProduct();

        $this->withSession(['guest_report_challenge' => hash('sha256', '8')])
            ->post(route('reports.store', $product), $this->validPayload([
                'challenge_answer' => 8,
                'reporter_user_id' => User::factory()->create()->id,
                'reporter_ip_hash' => hash('sha256', 'forged'),
                'product_id' => 999,
                'seller_profile_id' => $product->seller_profile_id,
                'evidence_path' => 'reports/forged.jpg',
                'priority' => ReportPriority::Normal->value,
                'status' => ReportStatus::Resolved->value,
                'assigned_admin_id' => 1,
                'resolution' => 'Tidak boleh masuk',
                'admin_note' => 'Tidak boleh masuk',
                'resolved_at' => now()->toDateTimeString(),
            ]))
            ->assertSessionHasErrors([
                'reporter_user_id', 'reporter_ip_hash', 'product_id', 'seller_profile_id',
                'evidence_path', 'priority', 'status', 'assigned_admin_id', 'resolution',
                'admin_note', 'resolved_at',
            ]);

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_authenticated_active_user_can_submit_all_supported_reasons_with_server_identity(): void
    {
        $product = $this->publicProduct();
        $user = User::factory()->create();

        foreach (ReportReason::cases() as $reason) {
            $this->actingAs($user)->post(route('reports.store', $product), $this->validPayload([
                'reason' => $reason->value,
                'reporter_contact' => 'forged@example.test',
            ]))->assertSessionHasErrors('reporter_contact');

            $this->actingAs($user)->post(route('reports.store', $product), $this->validPayload([
                'reason' => $reason->value,
            ]))->assertSessionHas('status');
        }

        $this->assertDatabaseCount('reports', count(ReportReason::cases()));
        $this->assertSame([$user->id], Report::query()->distinct()->pluck('reporter_user_id')->all());
        $this->assertSame(
            [ReportPriority::Normal->value, ReportPriority::Urgent->value],
            Report::query()
                ->distinct()
                ->pluck('priority')
                ->map(fn (ReportPriority $priority): string => $priority->value)
                ->sort()
                ->values()
                ->all(),
        );
    }

    public function test_inactive_actor_invalid_reason_private_target_and_bad_detail_are_denied(): void
    {
        $product = $this->publicProduct();
        $inactive = User::factory()->create(['status' => UserStatus::Suspended]);

        $this->actingAs($inactive)->post(route('reports.store', $product), $this->validPayload())->assertForbidden();

        $user = User::factory()->create();
        $this->actingAs($user)->post(route('reports.store', $product), $this->validPayload(['reason' => 'invented']))
            ->assertSessionHasErrors('reason');
        $this->actingAs($user)->post(route('reports.store', $product), $this->validPayload(['description' => 'terlalu singkat']))
            ->assertSessionHasErrors('description');

        $product->forceFill(['moderation_status' => ProductModerationStatus::Suspended])->save();
        $this->actingAs($user)->get(route('reports.create', $product))->assertNotFound();
        $this->actingAs($user)->post(route('reports.store', $product), $this->validPayload())->assertNotFound();
        $this->assertDatabaseCount('reports', 0);
    }

    public function test_report_submission_is_rate_limited_for_guest_and_authenticated_actor(): void
    {
        $product = $this->publicProduct();

        foreach (range(1, 5) as $attempt) {
            $this->withSession(['guest_report_challenge' => hash('sha256', '8')])
                ->post(route('reports.store', $product), $this->validPayload(['challenge_answer' => 8]))
                ->assertRedirect();
        }
        $this->withSession(['guest_report_challenge' => hash('sha256', '8')])
            ->post(route('reports.store', $product), $this->validPayload(['challenge_answer' => 8]))
            ->assertTooManyRequests()
            ->assertSeeText('Terlalu banyak permintaan. Coba lagi sebentar.');
    }

    public function test_reports_page_is_private_bounded_and_excludes_internal_metadata(): void
    {
        $product = $this->publicProduct();
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->get(route('reports.index'))->assertRedirect(route('login'));

        foreach (range(1, 16) as $index) {
            $this->createReport($owner, $product, 'Laporan aman '.$index);
        }
        $foreign = $this->createReport($other, $product, 'RAHASIA-PELAPOR-LAIN');
        $foreign->forceFill([
            'admin_note' => 'RAHASIA-ADMIN',
            'resolution' => 'RESOLUSI-INTERNAL',
            'reporter_contact' => 'private@example.test',
        ])->save();

        $response = $this->actingAs($owner)->get(route('reports.index'));
        $response->assertOk()
            ->assertSee('Laporan Saya')
            ->assertSee(ReportStatus::Pending->label())
            ->assertSee(ReportReason::FalseInfo->label())
            ->assertDontSee('RAHASIA-PELAPOR-LAIN')
            ->assertDontSee('RAHASIA-ADMIN')
            ->assertDontSee('RESOLUSI-INTERNAL')
            ->assertDontSee('private@example.test');
        $this->assertCount(15, $response->viewData('reports'));
        $this->assertSame(16, $response->viewData('reports')->total());
    }

    public function test_report_description_is_escaped_and_history_is_not_exposed(): void
    {
        $product = $this->publicProduct();
        $owner = User::factory()->create();
        $report = $this->createReport($owner, $product, '<script>alert(1)</script> description');
        $history = new ReportStatusHistory;
        $history->forceFill([
            'from_status' => ReportStatus::Pending,
            'to_status' => ReportStatus::Reviewing,
            'note' => 'CATATAN-HISTORY-PRIVATE',
            'created_at' => now(),
        ]);
        $history->report()->associate($report);
        $history->save();

        $this->actingAs($owner)->get(route('reports.index'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('CATATAN-HISTORY-PRIVATE');
    }

    private function publicProduct()
    {
        $product = $this->createProduct($this->createSeller());
        $product->forceFill([
            'status' => ProductStatus::Active,
            'moderation_status' => ProductModerationStatus::None,
            'published_at' => now()->subDay(),
            'expires_at' => now()->addDays(20),
        ])->save();

        return $product;
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'reason' => ReportReason::IllegalItem->value,
            'description' => 'Produk ini diduga berisiko dan perlu diperiksa oleh pengelola.',
            'report_accuracy' => '1',
        ], $overrides);
    }

    private function submitGuestReport($product)
    {
        return $this->withSession(['guest_report_challenge' => hash('sha256', '8')])
            ->post(route('reports.store', $product), $this->validPayload([
                'challenge_answer' => 8,
                'reporter_contact' => 'guest@example.test',
            ]));
    }

    private function createReport(User $user, $product, string $description): Report
    {
        $report = new Report;
        $report->forceFill([
            'report_number' => 'LB-2026-'.str_pad((string) (Report::query()->count() + 1), 12, '0', STR_PAD_LEFT),
            'reason' => ReportReason::FalseInfo,
            'description' => $description,
            'priority' => ReportPriority::Normal,
            'status' => ReportStatus::Pending,
        ]);
        $report->reporter()->associate($user);
        $report->product()->associate($product);
        $report->save();

        return $report;
    }
}
