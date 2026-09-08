<?php

namespace Tests\Feature;

use App\Enums\CategoryMarketplaceScope;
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
use App\Services\Merchant\AppendMerchantModerationAction;
use App\Services\Merchant\ReviewMerchantVerification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class AdminMerchantVerificationTest extends TestCase
{
    use CreatesCatalogRecords, DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    public function test_queue_requires_active_admin_and_eager_loads_filtered_paginated_requests(): void
    {
        $admin = $this->admin();
        $member = User::factory()->create();
        $pending = $this->verificationRequest($this->createSeller());
        $reviewing = $this->verificationRequest($this->createSeller(), VerificationRequestStatus::Reviewing, $admin);
        $approved = $this->verificationRequest($this->createSeller(), VerificationRequestStatus::Approved, $admin);
        foreach (range(1, 18) as $position) {
            $this->verificationRequest($this->createSeller())->forceFill([
                'business_name' => "Usaha antrean {$position}",
            ])->save();
        }

        $this->get(route('admin.verifications.index'))->assertRedirect('/masuk');
        $this->actingAs($member)->get(route('admin.verifications.index'))->assertForbidden();

        $inactiveAdmin = $this->admin(UserStatus::Suspended);
        $this->actingAs($inactiveAdmin)->get(route('admin.verifications.index'))->assertRedirect('/masuk');
        $this->assertGuest();

        $response = $this->actingAs($admin)->get(route('admin.verifications.index'));
        $response->assertOk()
            ->assertSee($pending->business_name)
            ->assertSee($reviewing->status->label())
            ->assertSee($approved->status->label())
            ->assertDontSee('merchant-evidence/');

        $response->assertViewHas('requests', function ($requests): bool {
            return $requests->perPage() === 20
                && $requests->total() === 21
                && $requests->hasPages()
                && $requests->every(fn (VerificationRequest $request) => $request->relationLoaded('sellerProfile')
                    && $request->sellerProfile?->relationLoaded('user')
                    && $request->relationLoaded('reviewer'));
        });

        $this->get(route('admin.verifications.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee($pending->business_name)
            ->assertDontSee($reviewing->business_name)
            ->assertDontSee($approved->business_name);
        $this->get(route('admin.verifications.index', ['status' => 'not-a-status']))
            ->assertSessionHasErrors('status');
        $this->get(route('admin.verifications.index', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('requests', fn ($requests): bool => $requests->currentPage() === 2 && $requests->count() === 1);
    }

    public function test_admin_detail_and_private_evidence_access_resist_idor_and_path_exposure(): void
    {
        $admin = $this->admin();
        $member = User::factory()->create();
        $request = $this->verificationRequest($this->createSeller());
        $evidence = $this->evidence($request, 'surat-usaha.pdf');

        $this->get(route('admin.verifications.show', $request))->assertRedirect('/masuk');
        $this->get(route('admin.verifications.evidence', $evidence))->assertRedirect('/masuk');
        $this->actingAs($member)->get(route('admin.verifications.show', $request))->assertForbidden();
        $this->get(route('admin.verifications.evidence', $evidence))->assertForbidden();
        $this->patch(route('admin.verifications.start', $request))->assertForbidden();
        $this->patch(route('admin.verifications.approve', $request), ['confirmation' => '1'])->assertForbidden();

        $detail = $this->actingAs($admin)->get(route('admin.verifications.show', $request));
        $detail->assertOk()
            ->assertSee($request->business_name)
            ->assertSee($evidence->original_filename)
            ->assertDontSee($evidence->path);

        $download = $this->get(route('admin.verifications.evidence', $evidence));
        $download->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('attachment;', (string) $download->headers->get('Content-Disposition'));

        $this->get('/admin/verifikasi/bukti/999999')->assertNotFound();
        $this->get('/admin/verifikasi/bukti/..%2F..%2Fsecret')->assertNotFound();
        $this->get('/admin/verifikasi/999999')->assertNotFound();
    }

    public function test_start_review_records_actor_and_audit_without_allowing_claim_overwrite(): void
    {
        $firstAdmin = $this->admin();
        $secondAdmin = $this->admin();
        $request = $this->verificationRequest($this->createSeller());
        $this->evidence($request);

        $this->actingAs($firstAdmin)
            ->patch(route('admin.verifications.start', $request))
            ->assertRedirect(route('admin.verifications.show', $request))
            ->assertSessionHas('status');

        $request->refresh();
        $this->assertSame(VerificationRequestStatus::Reviewing, $request->status);
        $this->assertSame($firstAdmin->id, $request->reviewed_by);
        $this->assertNotNull($request->reviewing_at);
        $this->assertDatabaseHas('moderation_actions', [
            'admin_user_id' => $firstAdmin->id,
            'verification_request_id' => $request->id,
            'seller_profile_id' => $request->seller_profile_id,
            'action' => ModerationAction::MERCHANT_REVIEW_STARTED,
        ]);

        $this->actingAs($secondAdmin)
            ->patch(route('admin.verifications.start', $request))
            ->assertSessionHasErrors('review');
        $this->assertSame($firstAdmin->id, $request->fresh()->reviewed_by);
        $this->assertDatabaseCount('moderation_actions', 1);

        $approved = $this->verificationRequest($this->createSeller(), VerificationRequestStatus::Approved, $firstAdmin);
        $this->patch(route('admin.verifications.start', $approved))->assertSessionHasErrors('review');

        $inconsistentSeller = $this->createSeller();
        $inconsistent = $this->verificationRequest($inconsistentSeller);
        $inconsistentSeller->verification_status = SellerVerificationStatus::Unverified;
        $inconsistentSeller->save();
        $this->patch(route('admin.verifications.start', $inconsistent))->assertSessionHasErrors('review');
        $this->assertSame(VerificationRequestStatus::Pending, $inconsistent->fresh()->status);
        $this->assertDatabaseMissing('moderation_actions', [
            'verification_request_id' => $inconsistent->id,
            'action' => ModerationAction::MERCHANT_REVIEW_STARTED,
        ]);
    }

    public function test_start_review_rejects_privileged_input_without_changing_state(): void
    {
        $admin = $this->admin();
        $request = $this->verificationRequest($this->createSeller());

        $this->actingAs($admin)->patch(route('admin.verifications.start', $request), [
            'status' => 'approved',
            'reviewed_by' => 999,
            'reviewed_at' => now()->toDateTimeString(),
            'seller_type' => 'merchant',
            'path' => '../../private/document.pdf',
        ])->assertSessionHasErrors(['status', 'reviewed_by', 'reviewed_at', 'seller_type', 'path']);

        $request->refresh();
        $this->assertSame(VerificationRequestStatus::Pending, $request->status);
        $this->assertNull($request->reviewed_by);
        $this->assertDatabaseCount('moderation_actions', 0);
    }

    public function test_reviewer_can_approve_atomically_and_unlock_umkm_publishing(): void
    {
        $admin = $this->admin();
        $seller = $this->createSeller();
        $seller->verification_status = SellerVerificationStatus::Pending;
        $seller->save();
        $request = $this->verificationRequest($seller, VerificationRequestStatus::Reviewing, $admin);
        $this->evidence($request);

        $category = $this->createCategory(CategoryMarketplaceScope::Umkm);
        $product = $this->createProduct($seller, $category, ProductListingSpace::Umkm);
        $this->createProductImage($product, primary: true);

        try {
            app(PublishProductService::class)->publish($product, $seller->user);
            $this->fail('A reviewing seller published an UMKM listing.');
        } catch (AuthorizationException) {
            $this->assertSame(ProductStatus::Draft, $product->fresh()->status);
        }

        $this->actingAs($admin)
            ->patch(route('admin.verifications.approve', $request), $this->approvalPayload())
            ->assertRedirect(route('admin.verifications.show', $request))
            ->assertSessionHas('status');

        $request->refresh();
        $seller->refresh();
        $this->assertSame(VerificationRequestStatus::Approved, $request->status);
        $this->assertNull($request->active_seller_profile_id);
        $this->assertNotNull($request->reviewed_at);
        $this->assertSame(SellerType::Merchant, $seller->seller_type);
        $this->assertSame(SellerVerificationStatus::Verified, $seller->verification_status);
        $this->assertSame($admin->id, $seller->verified_by);
        $this->assertNotNull($seller->verified_at);
        $this->assertDatabaseHas('moderation_actions', [
            'admin_user_id' => $admin->id,
            'verification_request_id' => $request->id,
            'action' => ModerationAction::MERCHANT_APPROVED,
            'note' => 'Data dan bukti usaha telah diperiksa.',
        ]);

        $published = app(PublishProductService::class)->publish($product->fresh(), $seller->user);
        $this->assertSame(ProductStatus::Active, $published->status);
    }

    public function test_approval_enforces_confirmation_state_reviewer_evidence_and_injection_boundaries(): void
    {
        $reviewer = $this->admin();
        $otherAdmin = $this->admin();
        $pending = $this->verificationRequest($this->createSeller());
        $this->evidence($pending);

        $this->actingAs($reviewer)
            ->patch(route('admin.verifications.approve', $pending), $this->approvalPayload())
            ->assertSessionHasErrors('approval');
        $this->assertSame(VerificationRequestStatus::Pending, $pending->fresh()->status);

        $reviewing = $this->verificationRequest($this->createSeller(), VerificationRequestStatus::Reviewing, $reviewer);
        $this->evidence($reviewing);
        $this->actingAs($otherAdmin)
            ->patch(route('admin.verifications.approve', $reviewing), $this->approvalPayload())
            ->assertSessionHasErrors('approval');
        $this->assertSame($reviewer->id, $reviewing->fresh()->reviewed_by);

        $this->actingAs($reviewer)
            ->patch(route('admin.verifications.approve', $reviewing), $this->approvalPayload([
                'status' => 'approved',
                'verified_by' => $otherAdmin->id,
                'reviewed_at' => now()->toDateTimeString(),
                'seller_type' => 'merchant',
                'verification_status' => 'verified',
                'path' => '../../private/document.pdf',
            ]))->assertSessionHasErrors(['status', 'verified_by', 'reviewed_at', 'seller_type', 'verification_status', 'path']);
        $this->assertSame(VerificationRequestStatus::Reviewing, $reviewing->fresh()->status);

        $withoutEvidence = $this->verificationRequest($this->createSeller(), VerificationRequestStatus::Reviewing, $reviewer);
        $this->patch(route('admin.verifications.approve', $withoutEvidence), $this->approvalPayload())
            ->assertSessionHasErrors('approval');
        $this->assertSame(VerificationRequestStatus::Reviewing, $withoutEvidence->fresh()->status);

        $this->patch(route('admin.verifications.approve', $reviewing), ['note' => 'Bukti usaha sudah sesuai.'])
            ->assertSessionHasErrors('confirmation');
        $this->patch(route('admin.verifications.approve', $reviewing), ['confirmation' => '1'])
            ->assertSessionHasErrors('note');
    }

    public function test_repeated_approval_is_idempotent_and_preserves_original_verifier(): void
    {
        $admin = $this->admin();
        $seller = $this->createSeller();
        $request = $this->verificationRequest($seller, VerificationRequestStatus::Reviewing, $admin);
        $this->evidence($request);
        $this->actingAs($admin)->patch(route('admin.verifications.approve', $request), $this->approvalPayload());

        $verifiedAt = $seller->fresh()->verified_at;
        $reviewedAt = $request->fresh()->reviewed_at;
        $auditCount = ModerationAction::query()->where('action', ModerationAction::MERCHANT_APPROVED)->count();

        $this->patch(route('admin.verifications.approve', $request), $this->approvalPayload())
            ->assertRedirect(route('admin.verifications.show', $request));

        $this->assertSame($admin->id, $seller->fresh()->verified_by);
        $this->assertTrue($verifiedAt->equalTo($seller->fresh()->verified_at));
        $this->assertTrue($reviewedAt->equalTo($request->fresh()->reviewed_at));
        $this->assertSame($auditCount, ModerationAction::query()->where('action', ModerationAction::MERCHANT_APPROVED)->count());

        $otherAdmin = $this->admin();
        $this->actingAs($otherAdmin)->patch(route('admin.verifications.approve', $request), $this->approvalPayload())
            ->assertSessionHasErrors('approval');
        $this->assertSame($admin->id, $request->fresh()->reviewed_by);
        $this->assertSame($auditCount, ModerationAction::query()->where('action', ModerationAction::MERCHANT_APPROVED)->count());
    }

    public function test_approval_failure_rolls_back_request_seller_and_audit(): void
    {
        $admin = $this->admin();
        $seller = $this->createSeller();
        $request = $this->verificationRequest($seller, VerificationRequestStatus::Reviewing, $admin);
        $this->evidence($request);

        $this->app->instance(AppendMerchantModerationAction::class, new class extends AppendMerchantModerationAction
        {
            public function record(
                User $admin,
                VerificationRequest $verificationRequest,
                string $action,
                string $note,
                array $metadata,
            ): ModerationAction {
                throw new RuntimeException('Simulated audit persistence failure.');
            }
        });

        try {
            app(ReviewMerchantVerification::class)->approve($request, $admin, 'Bukti usaha sudah sesuai.');
            $this->fail('Approval unexpectedly committed without its audit record.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated audit persistence failure.', $exception->getMessage());
        }

        $request->refresh();
        $seller->refresh();
        $this->assertSame(VerificationRequestStatus::Reviewing, $request->status);
        $this->assertSame($seller->id, $request->active_seller_profile_id);
        $this->assertNull($request->reviewed_at);
        $this->assertSame(SellerType::Personal, $seller->seller_type);
        $this->assertSame(SellerVerificationStatus::Pending, $seller->verification_status);
        $this->assertNull($seller->verified_by);
        $this->assertNull($seller->verified_at);
        $this->assertDatabaseMissing('moderation_actions', [
            'verification_request_id' => $request->id,
            'action' => ModerationAction::MERCHANT_APPROVED,
        ]);
    }

    public function test_recorded_reviewer_can_request_revision_once_with_an_actionable_reason(): void
    {
        $admin = $this->admin();
        $seller = $this->createSeller();
        $request = $this->verificationRequest($seller, VerificationRequestStatus::Reviewing, $admin);
        $this->evidence($request);

        $payload = [
            'revision_confirmation' => '1',
            'revision_reason' => 'Unggah foto kegiatan usaha yang lebih jelas.',
        ];
        $this->actingAs($admin)->get(route('admin.verifications.show', $request))
            ->assertOk()
            ->assertSee('Setujui sebagai Merchant')
            ->assertSee('Minta perbaikan')
            ->assertSee('Tolak pengajuan');
        $this->actingAs($admin)->patch(route('admin.verifications.request-revision', $request), $payload)
            ->assertRedirect(route('admin.verifications.show', $request))
            ->assertSessionHas('status');

        $request->refresh();
        $seller->refresh();
        $this->assertSame(VerificationRequestStatus::RevisionRequired, $request->status);
        $this->assertSame($seller->id, $request->active_seller_profile_id);
        $this->assertSame($payload['revision_reason'], $request->admin_note);
        $this->assertNotNull($request->reviewed_at);
        $this->assertSame(SellerType::Personal, $seller->seller_type);
        $this->assertSame(SellerVerificationStatus::Pending, $seller->verification_status);
        $this->assertNull($seller->verified_by);
        $this->assertNull($seller->verified_at);
        $this->assertDatabaseHas('moderation_actions', [
            'admin_user_id' => $admin->id,
            'verification_request_id' => $request->id,
            'seller_profile_id' => $seller->id,
            'action' => ModerationAction::MERCHANT_REVISION_REQUESTED,
            'note' => $payload['revision_reason'],
        ]);
        $this->assertUmkmPublishingBlocked($seller);

        $auditCount = ModerationAction::query()->where('action', ModerationAction::MERCHANT_REVISION_REQUESTED)->count();
        $this->patch(route('admin.verifications.request-revision', $request), $payload)
            ->assertRedirect(route('admin.verifications.show', $request));
        $this->assertSame($auditCount, ModerationAction::query()->where('action', ModerationAction::MERCHANT_REVISION_REQUESTED)->count());
    }

    public function test_revision_requires_confirmation_reason_recorded_reviewer_and_reviewing_state(): void
    {
        $reviewer = $this->admin();
        $otherAdmin = $this->admin();
        $request = $this->verificationRequest($this->createSeller(), VerificationRequestStatus::Reviewing, $reviewer);
        $this->evidence($request);

        $this->actingAs($reviewer)->patch(route('admin.verifications.request-revision', $request), [
            'revision_reason' => 'Perjelas bukti.',
        ])->assertSessionHasErrors('revision_confirmation');
        $this->patch(route('admin.verifications.request-revision', $request), [
            'revision_confirmation' => '1',
        ])->assertSessionHasErrors('revision_reason');

        $this->actingAs($otherAdmin)->patch(route('admin.verifications.request-revision', $request), [
            'revision_confirmation' => '1',
            'revision_reason' => 'Perjelas bukti.',
        ])->assertSessionHasErrors('decision');
        $this->assertSame(VerificationRequestStatus::Reviewing, $request->fresh()->status);

        foreach ([VerificationRequestStatus::Pending, VerificationRequestStatus::Approved, VerificationRequestStatus::Rejected] as $status) {
            $candidate = $this->verificationRequest($this->createSeller(), $status, $reviewer);
            $this->actingAs($reviewer)->patch(route('admin.verifications.request-revision', $candidate), [
                'revision_confirmation' => '1',
                'revision_reason' => 'Perjelas bukti.',
            ])->assertSessionHasErrors('decision');
        }

        $this->assertDatabaseMissing('moderation_actions', ['action' => ModerationAction::MERCHANT_REVISION_REQUESTED]);
    }

    public function test_recorded_reviewer_can_reject_once_without_verifying_seller(): void
    {
        $admin = $this->admin();
        $seller = $this->createSeller();
        $request = $this->verificationRequest($seller, VerificationRequestStatus::Reviewing, $admin);
        $this->evidence($request);
        $payload = [
            'rejection_confirmation' => '1',
            'rejection_reason' => 'Bukti tidak mendukung informasi usaha yang diajukan.',
        ];

        $this->actingAs($admin)->patch(route('admin.verifications.reject', $request), $payload)
            ->assertRedirect(route('admin.verifications.show', $request))
            ->assertSessionHas('status');

        $request->refresh();
        $seller->refresh();
        $this->assertSame(VerificationRequestStatus::Rejected, $request->status);
        $this->assertNull($request->active_seller_profile_id);
        $this->assertSame($payload['rejection_reason'], $request->admin_note);
        $this->assertSame(SellerType::Personal, $seller->seller_type);
        $this->assertSame(SellerVerificationStatus::Rejected, $seller->verification_status);
        $this->assertNull($seller->verified_by);
        $this->assertNull($seller->verified_at);
        $this->assertDatabaseHas('moderation_actions', [
            'admin_user_id' => $admin->id,
            'verification_request_id' => $request->id,
            'action' => ModerationAction::MERCHANT_REJECTED,
            'note' => $payload['rejection_reason'],
        ]);
        $this->assertUmkmPublishingBlocked($seller);

        $auditCount = ModerationAction::query()->where('action', ModerationAction::MERCHANT_REJECTED)->count();
        $this->patch(route('admin.verifications.reject', $request), $payload)
            ->assertRedirect(route('admin.verifications.show', $request));
        $this->assertSame($auditCount, ModerationAction::query()->where('action', ModerationAction::MERCHANT_REJECTED)->count());
    }

    public function test_rejection_rejects_invalid_states_other_reviewer_and_privileged_payload(): void
    {
        $reviewer = $this->admin();
        $otherAdmin = $this->admin();
        $request = $this->verificationRequest($this->createSeller(), VerificationRequestStatus::Reviewing, $reviewer);

        $this->actingAs($otherAdmin)->patch(route('admin.verifications.reject', $request), [
            'rejection_confirmation' => '1',
            'rejection_reason' => 'Tidak sesuai.',
        ])->assertSessionHasErrors('decision');

        $this->actingAs($reviewer)->patch(route('admin.verifications.reject', $request), [
            'rejection_confirmation' => '1',
            'rejection_reason' => 'Tidak sesuai.',
            'status' => 'approved',
            'verified_by' => $otherAdmin->id,
            'actor_id' => $otherAdmin->id,
            'path' => '../../private.pdf',
        ])->assertSessionHasErrors(['status', 'verified_by', 'actor_id', 'path']);

        foreach ([VerificationRequestStatus::Pending, VerificationRequestStatus::RevisionRequired, VerificationRequestStatus::Approved] as $status) {
            $candidate = $this->verificationRequest($this->createSeller(), $status, $reviewer);
            $this->actingAs($reviewer)->patch(route('admin.verifications.reject', $candidate), [
                'rejection_confirmation' => '1',
                'rejection_reason' => 'Tidak sesuai.',
            ])->assertSessionHasErrors('decision');
        }

        $this->assertDatabaseMissing('moderation_actions', ['action' => ModerationAction::MERCHANT_REJECTED]);
    }

    private function admin(UserStatus $status = UserStatus::Active): User
    {
        return User::factory()->create(['role' => UserRole::Admin, 'status' => $status]);
    }

    /** @return array<string, mixed> */
    private function approvalPayload(array $overrides = []): array
    {
        return array_merge([
            'confirmation' => '1',
            'note' => 'Data dan bukti usaha telah diperiksa.',
        ], $overrides);
    }

    private function verificationRequest(
        SellerProfile $seller,
        VerificationRequestStatus $status = VerificationRequestStatus::Pending,
        ?User $reviewer = null,
    ): VerificationRequest {
        $seller->verification_status = $status === VerificationRequestStatus::Approved
            ? SellerVerificationStatus::Verified
            : SellerVerificationStatus::Pending;
        if ($status === VerificationRequestStatus::Approved) {
            $seller->seller_type = SellerType::Merchant;
            $seller->verified_by = $reviewer?->id;
            $seller->verified_at = now();
        }
        $seller->save();

        $request = new VerificationRequest([
            'business_name' => 'Dapur Bawean '.Str::random(5),
            'owner_name' => 'Pemilik Usaha',
            'business_category' => 'Kuliner',
            'business_description' => 'Memproduksi makanan lokal Bawean untuk pelanggan sekitar.',
            'district' => 'Sangkapura',
            'village' => 'Sawahmulya',
            'address' => 'Dekat pasar desa',
            'whatsapp_number' => '+6281234567890',
        ]);
        $request->forceFill([
            'request_number' => 'VM-2026-'.Str::upper(Str::random(12)),
            'seller_profile_id' => $seller->id,
            'active_seller_profile_id' => $status->isActive() ? $seller->id : null,
            'status' => $status,
            'submitted_at' => now()->subDay(),
            'reviewing_at' => $status === VerificationRequestStatus::Pending ? null : now()->subHour(),
            'reviewed_by' => $reviewer?->id,
            'reviewed_at' => in_array($status, [VerificationRequestStatus::Approved, VerificationRequestStatus::Rejected, VerificationRequestStatus::RevisionRequired], true) ? now() : null,
            'admin_note' => $status === VerificationRequestStatus::RevisionRequired ? 'Perbaiki bukti usaha.' : null,
        ]);
        $request->save();

        return $request;
    }

    private function evidence(VerificationRequest $request, string $originalFilename = 'bukti-usaha.pdf'): VerificationEvidence
    {
        $path = "merchant-evidence/{$request->seller_profile_id}/{$request->id}/".Str::uuid().'.pdf';
        Storage::disk('local')->put($path, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");

        $evidence = new VerificationEvidence;
        $evidence->forceFill([
            'category' => VerificationEvidenceType::BusinessPermit,
            'disk' => 'local',
            'path' => $path,
            'original_filename' => $originalFilename,
            'mime_type' => 'application/pdf',
            'size' => Storage::disk('local')->size($path),
        ]);
        $evidence->verificationRequest()->associate($request);
        $evidence->save();

        return $evidence;
    }

    private function assertUmkmPublishingBlocked(SellerProfile $seller): void
    {
        $category = $this->createCategory(CategoryMarketplaceScope::Umkm);
        $product = $this->createProduct($seller, $category, ProductListingSpace::Umkm);
        $this->createProductImage($product, primary: true);

        try {
            app(PublishProductService::class)->publish($product, $seller->user);
            $this->fail('An unverified seller published an UMKM listing.');
        } catch (AuthorizationException) {
            $this->assertSame(ProductStatus::Draft, $product->fresh()->status);
        }
    }
}
