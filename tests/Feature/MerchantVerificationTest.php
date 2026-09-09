<?php

namespace Tests\Feature;

use App\Enums\CategoryMarketplaceScope;
use App\Enums\ModerationReasonCode;
use App\Enums\ProductListingSpace;
use App\Enums\ProductStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationEvidenceType;
use App\Enums\VerificationRequestStatus;
use App\Models\ModerationAction;
use App\Models\SellerProfile;
use App\Models\User;
use App\Models\VerificationEvidence;
use App\Models\VerificationRequest;
use App\Services\Catalog\PublishProductService;
use App\Services\Merchant\MerchantEvidenceStorage;
use App\Services\Merchant\RevokeMerchantVerification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class MerchantVerificationTest extends TestCase
{
    use CreatesCatalogRecords, DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    public function test_schema_models_relationships_and_privileged_boundaries_match_the_workflow(): void
    {
        $this->assertTrue(Schema::hasColumns('verification_requests', [
            'request_number', 'seller_profile_id', 'active_seller_profile_id',
            'business_name', 'owner_name', 'business_category', 'business_description',
            'business_number', 'district', 'village', 'address', 'whatsapp_number',
            'status', 'submitted_at', 'reviewing_at', 'reviewed_by', 'reviewed_at', 'admin_note',
        ]));
        $this->assertTrue(Schema::hasColumns('verification_evidences', [
            'verification_request_id', 'category', 'disk', 'path',
            'original_filename', 'mime_type', 'size',
        ]));
        $this->assertTrue(Schema::hasColumns('moderation_actions', [
            'admin_user_id', 'action', 'verification_request_id', 'product_id',
            'seller_profile_id', 'report_id', 'note', 'metadata', 'created_at',
        ]));
        $this->assertTrue(Schema::hasIndex('verification_requests', ['request_number'], 'unique'));
        $this->assertTrue(Schema::hasIndex('verification_requests', ['active_seller_profile_id'], 'unique'));
        $this->assertTrue(Schema::hasIndex('verification_requests', ['status', 'submitted_at']));
        $this->assertSame(
            ['pending', 'reviewing', 'revision_required', 'approved', 'rejected'],
            array_column(VerificationRequestStatus::cases(), 'value'),
        );
        $this->assertSame(['member', 'admin'], array_column(UserRole::cases(), 'value'));

        $seller = $this->createSeller();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $request = $this->verificationRequest($seller->id);
        $evidence = $this->evidence($request);

        $action = new ModerationAction;
        $action->forceFill([
            'action' => 'merchant_review_started',
            'note' => 'Pengajuan mulai diperiksa.',
            'metadata' => ['from' => 'pending', 'to' => 'reviewing'],
            'created_at' => now(),
        ]);
        $action->admin()->associate($admin);
        $action->verificationRequest()->associate($request);
        $action->sellerProfile()->associate($seller);
        $action->save();

        $this->assertSame(VerificationRequestStatus::Pending, $request->fresh()->status);
        $this->assertSame(VerificationEvidenceType::BusinessPermit, $evidence->fresh()->category);
        $this->assertTrue($seller->verificationRequests->contains($request));
        $this->assertTrue($request->evidences->contains($evidence));
        $this->assertTrue($request->moderationActions->contains($action));
        $this->assertTrue($admin->moderationActions->contains($action));
        $this->assertSame($admin->id, $action->admin->id);
        $this->assertSame(['from' => 'pending', 'to' => 'reviewing'], $action->metadata);

        $unsafeRequest = new VerificationRequest([
            'business_name' => 'Usaha aman',
            'status' => VerificationRequestStatus::Approved,
            'reviewed_by' => $admin->id,
            'active_seller_profile_id' => $seller->id,
        ]);
        $this->assertSame(VerificationRequestStatus::Pending, $unsafeRequest->status);
        $this->assertNull($unsafeRequest->reviewed_by);
        $this->assertNull($unsafeRequest->active_seller_profile_id);

        foreach ([
            fn () => new VerificationEvidence(['path' => '../../public/document.pdf']),
            fn () => new ModerationAction(['admin_user_id' => $admin->id, 'action' => 'approve']),
        ] as $unsafeAssignment) {
            try {
                $unsafeAssignment();
                $this->fail('A privileged model accepted mass assignment.');
            } catch (MassAssignmentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_database_prevents_competing_active_requests_for_one_seller(): void
    {
        $seller = $this->createSeller();
        $this->verificationRequest($seller->id);

        $this->expectException(QueryException::class);
        $this->verificationRequest($seller->id, 'VM-2026-SECOND');
    }

    public function test_revision_requires_reason_and_terminal_state_releases_the_database_active_marker(): void
    {
        $seller = $this->createSeller();
        $first = $this->verificationRequest($seller->id);

        try {
            $first->forceFill(['status' => VerificationRequestStatus::RevisionRequired])->save();
            $this->fail('A revision request without an admin reason was persisted.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }

        $this->assertSame(VerificationRequestStatus::Pending, $first->fresh()->status);

        $first->forceFill([
            'status' => VerificationRequestStatus::Rejected,
            'active_seller_profile_id' => null,
            'reviewed_at' => now(),
        ])->save();
        $second = $this->verificationRequest($seller->id, 'VM-2026-SECOND');

        $this->assertSame(VerificationRequestStatus::Rejected, $first->fresh()->status);
        $this->assertSame(VerificationRequestStatus::Pending, $second->status);
        $this->assertDatabaseCount('verification_requests', 2);
    }

    public function test_access_requires_an_active_seller_and_application_uses_human_status_labels(): void
    {
        $this->get(route('seller.merchant-verification.create'))->assertRedirect('/masuk');

        $member = User::factory()->create();
        $this->actingAs($member)->get(route('seller.merchant-verification.create'))
            ->assertRedirect(route('seller.profile.create'));

        $seller = $this->createSeller($member);
        $this->get(route('seller.merchant-verification.create'))
            ->assertOk()
            ->assertSee('Upgrade merchant')
            ->assertSee('NIB tidak wajib')
            ->assertSee('kami tidak meminta KTP')
            ->assertSee('name="evidence_files[]"', false);

        $verificationRequest = $this->verificationRequest($seller->id);
        $this->evidence($verificationRequest);
        $verificationRequest->forceFill([
            'status' => VerificationRequestStatus::RevisionRequired,
            'admin_note' => 'Perjelas foto tempat usaha.',
        ])->save();
        $this->get(route('seller.merchant-verification.create'))
            ->assertOk()
            ->assertSee('Perlu diperbaiki')
            ->assertSee('Perjelas foto tempat usaha.')
            ->assertSee('pengajuan yang sama')
            ->assertSee('Simpan perbaikan')
            ->assertSee('Kirim ulang untuk diperiksa');

        $verificationRequest->forceFill([
            'status' => VerificationRequestStatus::Rejected,
            'active_seller_profile_id' => null,
            'admin_note' => 'Informasi usaha tidak dapat diverifikasi.',
        ])->save();
        $seller->verification_status = SellerVerificationStatus::Rejected;
        $seller->save();
        $this->get(route('seller.merchant-verification.create'))
            ->assertOk()
            ->assertSee('Ditolak')
            ->assertSee('Informasi usaha tidak dapat diverifikasi.')
            ->assertSee('surat-usaha.pdf')
            ->assertSee('Pengajuan ini telah ditolak dan tidak dapat dikirim ulang.')
            ->assertDontSee('Kirim ulang untuk diperiksa')
            ->assertDontSee('Kirim pengajuan merchant');
        $this->post(route('seller.merchant-verification.store'), $this->validPayload())
            ->assertSessionHasErrors('business_name');
        $this->assertDatabaseCount('verification_requests', 1);

        $member->status = UserStatus::Suspended;
        $member->save();
        $this->get(route('seller.merchant-verification.create'))->assertRedirect('/masuk');
        $this->assertGuest();
        $this->assertSame(SellerType::Personal, $seller->fresh()->seller_type);
    }

    public function test_valid_application_accepts_jpeg_png_and_pdf_without_requiring_nib(): void
    {
        $user = User::factory()->create();
        $seller = $this->createSeller($user);
        $pdf = UploadedFile::fake()->createWithContent('surat-usaha.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
        $payload = $this->validPayload([
            'business_number' => null,
            'whatsapp_number' => '081234567890',
            'evidence_category' => VerificationEvidenceType::BusinessActivity->value,
            'evidence_files' => [
                UploadedFile::fake()->image('tempat-usaha.jpg', 800, 600),
                UploadedFile::fake()->image('produksi.png', 800, 600),
                $pdf,
            ],
        ]);

        $this->actingAs($user)->post(route('seller.merchant-verification.store'), $payload)
            ->assertRedirect(route('seller.merchant-verification.create'))
            ->assertSessionHas('status');

        $request = VerificationRequest::with('evidences')->sole();
        $this->assertSame($seller->id, $request->seller_profile_id);
        $this->assertSame($seller->id, $request->active_seller_profile_id);
        $this->assertSame(VerificationRequestStatus::Pending, $request->status);
        $this->assertNull($request->business_number);
        $this->assertNull($request->reviewed_by);
        $this->assertNull($request->reviewed_at);
        $this->assertCount(3, $request->evidences);
        $this->assertEqualsCanonicalizing(
            ['image/jpeg', 'image/png', 'application/pdf'],
            $request->evidences->pluck('mime_type')->all(),
        );

        foreach ($request->evidences as $evidence) {
            $this->assertSame('local', $evidence->disk);
            $this->assertStringStartsWith("merchant-evidence/{$seller->id}/{$request->id}/", $evidence->path);
            $this->assertDoesNotMatchRegularExpression('/\.\.\/|\\\\|tempat-usaha|produksi|surat-usaha/', $evidence->path);
            Storage::disk('local')->assertExists($evidence->path);
            Storage::disk('public')->assertMissing($evidence->path);
        }

        $seller->refresh();
        $this->assertSame(SellerType::Personal, $seller->seller_type);
        $this->assertSame(SellerVerificationStatus::Pending, $seller->verification_status);
        $this->assertNull($seller->verified_by);
        $this->assertNull($seller->verified_at);

        $this->assertSame(UserRole::Member, $user->fresh()->role);

        $this->get(route('seller.merchant-verification.create'))
            ->assertOk()
            ->assertSee('Menunggu pemeriksaan')
            ->assertDontSee(VerificationRequestStatus::Pending->value);
    }

    public function test_duplicate_and_privileged_submission_are_rejected_without_unlocking_umkm(): void
    {
        $user = User::factory()->create();
        $seller = $this->createSeller($user);

        $this->actingAs($user)->post(route('seller.merchant-verification.store'), $this->validPayload())
            ->assertRedirect(route('seller.merchant-verification.create'));

        $this->post(route('seller.merchant-verification.store'), $this->validPayload())
            ->assertSessionHasErrors('business_name');
        $this->assertDatabaseCount('verification_requests', 1);

        $category = $this->createCategory(CategoryMarketplaceScope::Umkm);
        $product = $this->createProduct($seller, $category, ProductListingSpace::Umkm);
        $this->createProductImage($product, primary: true);

        try {
            app(PublishProductService::class)->publish($product, $user);
            $this->fail('Submitting verification unlocked UMKM publishing.');
        } catch (AuthorizationException) {
            $this->assertSame(ProductStatus::Draft, $product->fresh()->status);
        }

        $other = $this->createSeller(User::factory()->create());
        $this->actingAs($other->user)->post(route('seller.merchant-verification.store'), $this->validPayload([
            'seller_profile_id' => $seller->id,
            'status' => 'approved',
            'reviewed_by' => $user->id,
            'verified_by' => $user->id,
            'seller_type' => 'merchant',
            'verification_status' => 'verified',
            'path' => '../../public/bukti.pdf',
        ]))->assertSessionHasErrors([
            'seller_profile_id', 'status', 'reviewed_by', 'verified_by',
            'seller_type', 'verification_status', 'path',
        ]);
        $this->assertDatabaseCount('verification_requests', 1);
        $this->assertSame(SellerType::Personal, $other->fresh()->seller_type);

        $inconsistentUser = User::factory()->create();
        $inconsistentSeller = $this->createSeller($inconsistentUser);
        $inconsistentSeller->seller_type = SellerType::Merchant;
        $inconsistentSeller->save();
        $this->actingAs($inconsistentUser)
            ->post(route('seller.merchant-verification.store'), $this->validPayload())
            ->assertSessionHasErrors('business_name');
        $this->assertDatabaseCount('verification_requests', 1);
    }

    public function test_evidence_validation_rejects_missing_executable_and_oversized_files(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $user = User::factory()->create();
        $this->createSeller($user);
        $this->actingAs($user);

        $this->post(route('seller.merchant-verification.store'), $this->validPayload(['evidence_files' => []]))
            ->assertSessionHasErrors('evidence_files');
        $spoofedPath = tempnam(sys_get_temp_dir(), 'merchant-evidence-test-');
        file_put_contents($spoofedPath, '<?php echo "unsafe";');
        $spoofed = new UploadedFile($spoofedPath, 'bukti.jpg', null, null, true);
        try {
            $this->post(route('seller.merchant-verification.store'), $this->validPayload([
                'evidence_files' => [$spoofed],
            ]))->assertSessionHasErrors('evidence_files.0');
        } finally {
            @unlink($spoofedPath);
        }
        $this->post(route('seller.merchant-verification.store'), $this->validPayload([
            'evidence_files' => [UploadedFile::fake()->image('besar.png')->size(5121)],
        ]))->assertSessionHasErrors('evidence_files.0');

        $this->assertDatabaseCount('verification_requests', 0);
        $this->assertDatabaseCount('verification_evidences', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('merchant-evidence'));
    }

    public function test_private_evidence_download_enforces_owner_and_hides_storage_path(): void
    {
        $owner = User::factory()->create();
        $seller = $this->createSeller($owner);
        $request = $this->verificationRequest($seller->id);
        $evidence = $this->evidence($request);
        Storage::disk('local')->put($evidence->path, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");

        $this->actingAs($owner)->get(route('seller.merchant-verification.evidence', $evidence))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->get(route('seller.merchant-verification.evidence', $evidence))
            ->assertOk();

        $other = User::factory()->create();
        $this->actingAs($other)->get(route('seller.merchant-verification.evidence', $evidence))
            ->assertForbidden();

        Storage::disk('public')->assertMissing($evidence->path);
        $this->assertFalse((bool) config('filesystems.disks.local.serve'));
        $this->get('/storage/'.$evidence->path)->assertNotFound();
        $this->get(route('seller.merchant-verification.evidence', 999999))->assertNotFound();
    }

    public function test_storage_failure_rolls_back_application_and_cleans_files_already_written(): void
    {
        $user = User::factory()->create();
        $this->createSeller($user);
        $storage = new class extends MerchantEvidenceStorage
        {
            private int $calls = 0;

            public function store(UploadedFile $file, SellerProfile $seller, VerificationRequest $request): array
            {
                $this->calls++;

                if ($this->calls > 1) {
                    throw new RuntimeException('Simulated private storage failure.');
                }

                $path = 'merchant-evidence/testing/already-written.jpg';
                Storage::disk(self::DISK)->put($path, 'private evidence');

                return [
                    'disk' => self::DISK,
                    'path' => $path,
                    'original_filename' => 'first.jpg',
                    'mime_type' => 'image/jpeg',
                    'size' => 128,
                ];
            }
        };
        $this->app->instance(MerchantEvidenceStorage::class, $storage);

        $this->actingAs($user)
            ->from(route('seller.merchant-verification.create'))
            ->post(route('seller.merchant-verification.store'), $this->validPayload([
                'evidence_files' => [
                    UploadedFile::fake()->image('first.jpg'),
                    UploadedFile::fake()->image('second.jpg'),
                ],
            ]))
            ->assertRedirect(route('seller.merchant-verification.create'))
            ->assertSessionHasErrors('evidence_files')
            ->assertSessionHasInput('business_name', 'Dapur Bawean');

        $this->assertDatabaseCount('verification_requests', 0);
        $this->assertDatabaseCount('verification_evidences', 0);
        Storage::disk('local')->assertMissing('merchant-evidence/testing/already-written.jpg');
    }

    public function test_revision_owner_can_update_data_add_and_remove_only_own_evidence(): void
    {
        $owner = User::factory()->create();
        $seller = $this->createSeller($owner);
        $request = $this->revisionRequest($seller);
        $existing = $this->evidence($request);
        $existing->forceFill([
            'path' => "merchant-evidence/{$seller->id}/{$request->id}/existing.pdf",
        ])->save();
        Storage::disk('local')->put($existing->path, "%PDF-1.4\n%%EOF");

        $otherOwner = User::factory()->create();
        $otherRequest = $this->revisionRequest($this->createSeller($otherOwner), 'VM-2026-OTHERREV');
        $otherEvidence = $this->evidence($otherRequest);

        $payload = array_merge($this->businessData(), [
            'business_name' => 'Dapur Bawean Diperbarui',
            'evidence_category' => VerificationEvidenceType::BusinessActivity->value,
            'evidence_files' => [UploadedFile::fake()->image('aktivitas-baru.png', 800, 600)],
        ]);
        $this->actingAs($owner)->patch(route('seller.merchant-verification.update'), $payload)
            ->assertRedirect(route('seller.merchant-verification.create'))
            ->assertSessionHas('status');

        $request->refresh()->load('evidences');
        $this->assertSame('Dapur Bawean Diperbarui', $request->business_name);
        $this->assertSame(VerificationRequestStatus::RevisionRequired, $request->status);
        $this->assertCount(2, $request->evidences);
        $added = $request->evidences->firstWhere('id', '!=', $existing->id);
        $this->assertSame(VerificationEvidenceType::BusinessActivity, $added->category);
        Storage::disk('local')->assertExists($added->path);

        $this->delete(route('seller.merchant-verification.evidence.destroy', $otherEvidence))->assertForbidden();
        $this->assertDatabaseHas('verification_evidences', ['id' => $otherEvidence->id]);

        $this->delete(route('seller.merchant-verification.evidence.destroy', $existing))
            ->assertRedirect(route('seller.merchant-verification.create'));
        $this->assertDatabaseMissing('verification_evidences', ['id' => $existing->id]);
        Storage::disk('local')->assertMissing($existing->path);
        $this->assertDatabaseHas('verification_evidences', ['id' => $added->id]);

        $this->patch(route('seller.merchant-verification.update'), array_merge($this->businessData(), [
            'evidence_category' => VerificationEvidenceType::BusinessActivity->value,
            'evidence_files' => array_map(
                fn (int $index) => UploadedFile::fake()->image("tambahan-{$index}.jpg"),
                range(1, 6),
            ),
        ]))->assertSessionHasErrors('evidence_files');
        $this->assertSame(1, $request->evidences()->count());
        $this->assertCount(1, Storage::disk('local')->allFiles("merchant-evidence/{$seller->id}/{$request->id}"));
    }

    public function test_valid_resubmission_reuses_request_preserves_history_and_stays_unverified(): void
    {
        $owner = User::factory()->create();
        $seller = $this->createSeller($owner);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $request = $this->revisionRequest($seller);
        $evidence = $this->evidence($request);
        $oldSubmittedAt = $request->submitted_at;

        $action = new ModerationAction;
        $action->forceFill([
            'action' => ModerationAction::MERCHANT_REVISION_REQUESTED,
            'note' => $request->admin_note,
            'metadata' => ['request_status' => ['from' => 'reviewing', 'to' => 'revision_required']],
            'created_at' => now()->subMinute(),
        ]);
        $action->admin()->associate($admin);
        $action->verificationRequest()->associate($request);
        $action->sellerProfile()->associate($seller);
        $action->save();

        $this->travel(2)->minutes();
        $this->actingAs($owner)->post(route('seller.merchant-verification.resubmit'), [
            'resubmit_confirmation' => '1',
        ])->assertRedirect(route('seller.merchant-verification.create'))
            ->assertSessionHas('status');

        $request->refresh();
        $seller->refresh();
        $this->assertSame(VerificationRequestStatus::Pending, $request->status);
        $this->assertTrue($request->submitted_at->greaterThan($oldSubmittedAt));
        $this->assertNull($request->reviewed_by);
        $this->assertNull($request->reviewing_at);
        $this->assertNull($request->reviewed_at);
        $this->assertSame('Perjelas bukti kegiatan usaha.', $request->admin_note);
        $this->assertDatabaseCount('verification_requests', 1);
        $this->assertDatabaseHas('verification_evidences', ['id' => $evidence->id]);
        $this->assertDatabaseHas('moderation_actions', ['id' => $action->id]);
        $this->assertSame(SellerType::Personal, $seller->seller_type);
        $this->assertSame(SellerVerificationStatus::Pending, $seller->verification_status);
        $this->assertNull($seller->verified_by);
        $this->assertNull($seller->verified_at);

        $category = $this->createCategory(CategoryMarketplaceScope::Umkm);
        $product = $this->createProduct($seller, $category, ProductListingSpace::Umkm);
        $this->createProductImage($product, primary: true);
        try {
            app(PublishProductService::class)->publish($product, $owner);
            $this->fail('A resubmitted unverified seller published an UMKM listing.');
        } catch (AuthorizationException) {
            $this->assertSame(ProductStatus::Draft, $product->fresh()->status);
        }
    }

    public function test_resubmission_requires_confirmation_evidence_valid_request_and_revision_state(): void
    {
        $owner = User::factory()->create();
        $seller = $this->createSeller($owner);
        $request = $this->revisionRequest($seller);

        $this->actingAs($owner)->post(route('seller.merchant-verification.resubmit'))
            ->assertSessionHasErrors('resubmit_confirmation');
        $this->post(route('seller.merchant-verification.resubmit'), ['resubmit_confirmation' => '1'])
            ->assertSessionHasErrors('evidence_files');
        $this->assertSame(VerificationRequestStatus::RevisionRequired, $request->fresh()->status);

        $this->patch(route('seller.merchant-verification.update'), array_merge($this->businessData(), [
            'business_name' => '',
        ]))->assertSessionHasErrors('business_name');
        $this->assertSame('Dapur Bawean', $request->fresh()->business_name);

        $this->patch(route('seller.merchant-verification.update'), array_merge($this->businessData(), [
            'status' => VerificationRequestStatus::Approved->value,
            'seller_type' => SellerType::Merchant->value,
            'verification_status' => SellerVerificationStatus::Verified->value,
            'verified_by' => $owner->id,
            'active_seller_profile_id' => $seller->id,
            'path' => '../../private.pdf',
        ]))->assertSessionHasErrors([
            'status', 'seller_type', 'verification_status', 'verified_by',
            'active_seller_profile_id', 'path',
        ]);
        $this->assertSame(VerificationRequestStatus::RevisionRequired, $request->fresh()->status);

        $this->evidence($request);
        $request->forceFill([
            'status' => VerificationRequestStatus::Rejected,
            'active_seller_profile_id' => null,
        ])->save();
        $seller->verification_status = SellerVerificationStatus::Rejected;
        $seller->save();
        $this->post(route('seller.merchant-verification.resubmit'), ['resubmit_confirmation' => '1'])
            ->assertSessionHasErrors('revision');
        $this->assertSame(VerificationRequestStatus::Rejected, $request->fresh()->status);

        $approvedOwner = User::factory()->create();
        $approvedSeller = $this->createSeller($approvedOwner);
        $approvedRequest = $this->revisionRequest($approvedSeller, 'VM-2026-APPROVEDREV');
        $this->evidence($approvedRequest);
        $approvedRequest->forceFill([
            'status' => VerificationRequestStatus::Approved,
            'active_seller_profile_id' => null,
        ])->save();
        $approvedSeller->forceFill([
            'seller_type' => SellerType::Merchant,
            'verification_status' => SellerVerificationStatus::Verified,
            'verified_by' => User::factory()->create(['role' => UserRole::Admin])->id,
            'verified_at' => now(),
        ])->save();
        $this->actingAs($approvedOwner)->post(route('seller.merchant-verification.resubmit'), [
            'resubmit_confirmation' => '1',
        ])->assertSessionHasErrors('revision');
        $this->assertSame(VerificationRequestStatus::Approved, $approvedRequest->fresh()->status);
    }

    public function test_revoked_merchant_can_start_a_fresh_manual_verification_without_losing_history(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->superAdmin()->create();
        $seller = $this->createSeller($owner);
        $previousRequest = $this->verificationRequest($seller->id, 'VM-2026-PREVIOUS');
        $previousRequest->forceFill([
            'status' => VerificationRequestStatus::Approved,
            'active_seller_profile_id' => null,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ])->save();
        $seller->forceFill([
            'seller_type' => SellerType::Merchant,
            'verification_status' => SellerVerificationStatus::Verified,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ])->save();

        app(RevokeMerchantVerification::class)->execute(
            $seller,
            $admin,
            ModerationReasonCode::OtherPolicy,
            'Verifikasi merchant perlu diajukan kembali.',
            'Catatan revokasi pengujian.',
        );

        $this->actingAs($owner)
            ->get(route('seller.merchant-verification.create'))
            ->assertOk()
            ->assertSee('Kirim pengajuan merchant');

        $this->post(route('seller.merchant-verification.store'), $this->validPayload())
            ->assertRedirect(route('seller.merchant-verification.create'))
            ->assertSessionHasNoErrors();

        $newRequest = $seller->verificationRequests()->latest('id')->firstOrFail();
        $this->assertNotSame($previousRequest->id, $newRequest->id);
        $this->assertSame(VerificationRequestStatus::Pending, $newRequest->status);
        $this->assertSame(VerificationRequestStatus::Approved, $previousRequest->fresh()->status);
        $this->assertSame(SellerType::Merchant, $seller->fresh()->seller_type);
        $this->assertSame(SellerVerificationStatus::Pending, $seller->fresh()->verification_status);
        $this->assertDatabaseHas('moderation_actions', [
            'seller_profile_id' => $seller->id,
            'action' => ModerationAction::MERCHANT_VERIFICATION_REVOKED,
        ]);
        $this->assertDatabaseCount('verification_requests', 2);
    }

    public function test_failed_revision_upload_keeps_existing_evidence_and_cleans_new_file(): void
    {
        $owner = User::factory()->create();
        $seller = $this->createSeller($owner);
        $request = $this->revisionRequest($seller);
        $existing = $this->evidence($request);
        Storage::disk('local')->put($existing->path, 'existing private evidence');

        $storage = new class extends MerchantEvidenceStorage
        {
            public function store(UploadedFile $file, SellerProfile $seller, VerificationRequest $request): array
            {
                $path = 'merchant-evidence/testing/revision-new.jpg';
                Storage::disk(self::DISK)->put($path, 'new private evidence');

                return [
                    'disk' => self::DISK,
                    'path' => $path,
                    'original_filename' => 'replacement.jpg',
                    'mime_type' => 'image/jpeg',
                    'size' => 128,
                ];
            }
        };
        $this->app->instance(MerchantEvidenceStorage::class, $storage);
        VerificationEvidence::creating(fn () => throw new RuntimeException('Simulated DB failure.'));

        $this->actingAs($owner)->patch(route('seller.merchant-verification.update'), array_merge($this->businessData(), [
            'evidence_category' => VerificationEvidenceType::BusinessActivity->value,
            'evidence_files' => [UploadedFile::fake()->image('replacement.jpg')],
        ]))->assertSessionHasErrors('evidence_files');

        $this->assertDatabaseHas('verification_evidences', ['id' => $existing->id]);
        Storage::disk('local')->assertExists($existing->path);
        Storage::disk('local')->assertMissing('merchant-evidence/testing/revision-new.jpg');
        $this->assertSame('Dapur Bawean', $request->fresh()->business_name);
    }

    private function verificationRequest(int $sellerId, string $number = 'VM-2026-TESTREQUEST'): VerificationRequest
    {
        $request = new VerificationRequest($this->businessData());
        $request->forceFill([
            'request_number' => $number,
            'seller_profile_id' => $sellerId,
            'active_seller_profile_id' => $sellerId,
            'status' => VerificationRequestStatus::Pending,
            'submitted_at' => now(),
        ]);
        $request->save();

        return $request;
    }

    private function revisionRequest(SellerProfile $seller, string $number = 'VM-2026-REVISION'): VerificationRequest
    {
        $request = $this->verificationRequest($seller->id, $number);
        $request->forceFill([
            'status' => VerificationRequestStatus::RevisionRequired,
            'admin_note' => 'Perjelas bukti kegiatan usaha.',
            'reviewing_at' => now()->subHour(),
            'reviewed_at' => now()->subMinute(),
        ])->save();
        $seller->verification_status = SellerVerificationStatus::Pending;
        $seller->save();

        return $request->refresh();
    }

    private function evidence(VerificationRequest $request): VerificationEvidence
    {
        $evidence = new VerificationEvidence;
        $evidence->forceFill([
            'category' => VerificationEvidenceType::BusinessPermit,
            'disk' => 'local',
            'path' => 'merchant-evidence/test/'.uniqid().'.pdf',
            'original_filename' => 'surat-usaha.pdf',
            'mime_type' => 'application/pdf',
            'size' => 128,
        ]);
        $evidence->verificationRequest()->associate($request);
        $evidence->save();

        return $evidence;
    }

    /** @return array<string, mixed> */
    private function validPayload(array $overrides = []): array
    {
        return array_merge($this->businessData(), [
            'evidence_category' => VerificationEvidenceType::BusinessPermit->value,
            'evidence_files' => [UploadedFile::fake()->image('bukti-usaha.jpg', 800, 600)],
        ], $overrides);
    }

    /** @return array<string, mixed> */
    private function businessData(): array
    {
        return [
            'business_name' => 'Dapur Bawean',
            'owner_name' => 'Pemilik Usaha',
            'business_category' => 'Kuliner',
            'business_description' => 'Memproduksi makanan lokal Bawean untuk pelanggan sekitar.',
            'business_number' => null,
            'district' => 'Sangkapura',
            'village' => 'Sawahmulya',
            'address' => 'Dekat pasar desa',
            'whatsapp_number' => '+6281234567890',
        ];
    }
}
