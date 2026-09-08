<?php

namespace Tests\Feature;

use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\ReportReason;
use App\Enums\UserRole;
use App\Models\Report;
use App\Models\User;
use App\Services\TrustSafety\ReportEvidenceStorage;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class ReportEvidenceTest extends TestCase
{
    use CreatesCatalogRecords;
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->withoutVite();
    }

    public function test_report_accepts_zero_to_three_private_evidence_files(): void
    {
        $product = $this->publicProduct();
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->post(route('reports.store', $product), $this->payload())->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('report_evidences', 0);

        $files = [
            UploadedFile::fake()->image('foto-satu.jpg'),
            UploadedFile::fake()->image('foto-dua.png'),
            UploadedFile::fake()->createWithContent('dokumen.pdf', "%PDF-1.4\n%%EOF"),
        ];
        $this->actingAs($reporter)->post(route('reports.store', $product), $this->payload(['evidence_files' => $files]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $report = Report::query()->latest('id')->with('evidences')->firstOrFail();
        $this->assertCount(3, $report->evidences);
        foreach ($report->evidences as $evidence) {
            $this->assertSame('local', $evidence->disk);
            $this->assertStringStartsWith("report-evidence/{$report->id}/", $evidence->path);
            Storage::disk('local')->assertExists($evidence->path);
            Storage::disk('public')->assertMissing($evidence->path);
        }
    }

    public function test_invalid_or_more_than_three_evidences_are_rejected_without_files(): void
    {
        $product = $this->publicProduct();
        $reporter = User::factory()->create();
        $tooMany = array_map(fn ($index) => UploadedFile::fake()->image("foto-{$index}.jpg"), range(1, 4));

        $this->actingAs($reporter)->post(route('reports.store', $product), $this->payload(['evidence_files' => $tooMany]))
            ->assertSessionHasErrors('evidence_files');
        $this->assertDatabaseCount('reports', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('report-evidence'));
    }

    public function test_partial_storage_failure_rolls_back_database_and_removes_files(): void
    {
        $this->app->bind(ReportEvidenceStorage::class, fn () => new class extends ReportEvidenceStorage
        {
            private int $attempt = 0;

            public function store(UploadedFile $file, Report $report): array
            {
                if (++$this->attempt === 2) {
                    throw new RuntimeException('simulated failure');
                }
                $path = 'report-evidence/testing/written.jpg';
                Storage::disk(self::DISK)->put($path, 'private evidence');

                return ['disk' => self::DISK, 'path' => $path, 'original_filename' => 'safe.jpg', 'mime_type' => 'image/jpeg', 'size' => 16];
            }
        });

        $this->actingAs(User::factory()->create())->post(route('reports.store', $this->publicProduct()), $this->payload([
            'evidence_files' => [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.jpg')],
        ]))->assertSessionHasErrors('evidence_files');

        $this->assertDatabaseCount('reports', 0);
        $this->assertDatabaseCount('report_evidences', 0);
        Storage::disk('local')->assertMissing('report-evidence/testing/written.jpg');
    }

    public function test_evidence_download_enforces_reporter_and_admin_authorization(): void
    {
        $reporter = User::factory()->create();
        $seller = $this->createSeller();
        $product = $this->publicProduct($seller);
        $this->actingAs($reporter)->post(route('reports.store', $product), $this->payload([
            'evidence_files' => [UploadedFile::fake()->image('proof.jpg')],
        ]))->assertSessionHasNoErrors();
        $evidence = Report::query()->sole()->evidences()->sole();

        $this->get(route('reports.evidence', $evidence))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('reports.evidence', $evidence))->assertForbidden();
        $this->actingAs($seller->user)->get(route('reports.evidence', $evidence))->assertForbidden();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->get(route('admin.reports.evidence', $evidence))->assertOk();
        $this->actingAs($reporter)->get(route('admin.reports.evidence', $evidence))->assertForbidden();
    }

    private function publicProduct($seller = null)
    {
        $product = $this->createProduct($seller ?? $this->createSeller());
        $product->forceFill(['status' => ProductStatus::Active, 'moderation_status' => ProductModerationStatus::None, 'published_at' => now(), 'expires_at' => now()->addDays(20)])->save();

        return $product;
    }

    private function payload(array $overrides = []): array
    {
        return array_merge(['reason' => ReportReason::IllegalItem->value, 'description' => 'Produk ini perlu diperiksa karena informasi yang berisiko.', 'report_accuracy' => '1'], $overrides);
    }
}
