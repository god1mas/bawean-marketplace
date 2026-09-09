<?php

namespace App\Services\TrustSafety;

use App\Enums\ModerationReasonCode;
use App\Enums\ProductModerationStatus;
use App\Models\ModerationAction;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class GeneralProductModerationService
{
    public function __construct(private ProductSuspensionLedger $suspensions) {}

    public function requestRevision(Product $product, User $admin, ModerationReasonCode $reason, string $message, ?string $note): Product
    {
        return $this->transition($product, $admin, ProductModerationStatus::RevisionRequired, [
            ProductModerationStatus::None,
            ProductModerationStatus::PendingReview,
            ProductModerationStatus::Suspended,
        ], ModerationAction::PRODUCT_REVISION_REQUIRED, $reason, $message, $note);
    }

    public function markPending(Product $product, User $admin, ModerationReasonCode $reason, string $message, ?string $note): Product
    {
        return $this->transition($product, $admin, ProductModerationStatus::PendingReview, [
            ProductModerationStatus::None,
            ProductModerationStatus::RevisionRequired,
        ], ModerationAction::PRODUCT_REVIEW_STARTED, $reason, $message, $note);
    }

    public function clear(Product $product, User $admin, ModerationReasonCode $reason, string $message, ?string $note): Product
    {
        return $this->transition($product, $admin, ProductModerationStatus::None, [
            ProductModerationStatus::PendingReview,
            ProductModerationStatus::RevisionRequired,
        ], ModerationAction::PRODUCT_REVIEW_CLEARED, $reason, $message, $note);
    }

    public function suspend(Product $product, User $admin, ModerationReasonCode $reason, string $message, ?string $note): Product
    {
        Gate::forUser($admin)->authorize('moderate-platform');

        return DB::transaction(function () use ($product, $admin, $reason, $message, $note): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($product->getKey());

            if ($this->suspensions->latestGeneral($product) !== null) {
                return $product;
            }

            if (! in_array($product->moderation_status, [
                ProductModerationStatus::None,
                ProductModerationStatus::PendingReview,
                ProductModerationStatus::RevisionRequired,
                ProductModerationStatus::Suspended,
            ], true)) {
                $this->invalidTransition();
            }

            $before = $product->moderation_status;
            $product->moderation_status = ProductModerationStatus::Suspended;
            $product->save();
            $this->record($product, $admin, ModerationAction::PRODUCT_SUSPENDED, $reason, $message, $note, $before, ProductModerationStatus::Suspended);

            return $product->refresh();
        });
    }

    public function restore(Product $product, User $admin, ModerationReasonCode $reason, string $message, ?string $note): Product
    {
        Gate::forUser($admin)->authorize('moderate-platform');

        return DB::transaction(function () use ($product, $admin, $reason, $message, $note): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($product->getKey());
            $suspension = $this->suspensions->latestGeneral($product);

            if ($suspension === null) {
                if ($product->moderation_status === ProductModerationStatus::None) {
                    return $product;
                }

                throw ValidationException::withMessages(['moderation' => 'Produk tidak memiliki penangguhan umum yang dapat dipulihkan.']);
            }

            if ($product->moderation_status !== ProductModerationStatus::Suspended) {
                $this->invalidTransition();
            }

            $after = $this->suspensions->hasOther($product, $suspension->getKey())
                ? ProductModerationStatus::Suspended
                : ProductModerationStatus::None;
            $product->moderation_status = $after;
            $product->save();
            $this->record($product, $admin, ModerationAction::PRODUCT_RESTORED, $reason, $message, $note, ProductModerationStatus::Suspended, $after, $suspension);

            return $product->refresh();
        });
    }

    public function reject(Product $product, User $admin, ModerationReasonCode $reason, string $message, ?string $note): Product
    {
        return $this->transition($product, $admin, ProductModerationStatus::Rejected, [
            ProductModerationStatus::None,
            ProductModerationStatus::PendingReview,
            ProductModerationStatus::RevisionRequired,
            ProductModerationStatus::Suspended,
        ], ModerationAction::PRODUCT_REJECTED, $reason, $message, $note);
    }

    public function reopen(Product $product, User $admin, ModerationReasonCode $reason, string $message, ?string $note): Product
    {
        return $this->transition($product, $admin, ProductModerationStatus::RevisionRequired, [
            ProductModerationStatus::Rejected,
        ], ModerationAction::PRODUCT_REOPENED, $reason, $message, $note);
    }

    public function resubmit(Product $product, User $seller): Product
    {
        return DB::transaction(function () use ($product, $seller): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($product->getKey());
            Gate::forUser($seller)->authorize('resubmit', $product);

            if ($product->moderation_status === ProductModerationStatus::PendingReview) {
                return $product;
            }

            if ($product->moderation_status !== ProductModerationStatus::RevisionRequired) {
                $this->invalidTransition();
            }

            $product->moderation_status = ProductModerationStatus::PendingReview;
            $product->save();

            return $product->refresh();
        });
    }

    /** @param list<ProductModerationStatus> $allowedFrom */
    private function transition(Product $product, User $admin, ProductModerationStatus $target, array $allowedFrom, string $action, ModerationReasonCode $reason, string $message, ?string $note): Product
    {
        Gate::forUser($admin)->authorize('moderate-platform');

        return DB::transaction(function () use ($product, $admin, $target, $allowedFrom, $action, $reason, $message, $note): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($product->getKey());
            if ($product->moderation_status === $target) {
                return $product;
            }
            if (! in_array($product->moderation_status, $allowedFrom, true)) {
                $this->invalidTransition();
            }

            $before = $product->moderation_status;
            $product->moderation_status = $target;
            $product->save();
            $this->record($product, $admin, $action, $reason, $message, $note, $before, $target);

            return $product->refresh();
        });
    }

    private function record(Product $product, User $admin, string $actionName, ModerationReasonCode $reason, string $message, ?string $note, ProductModerationStatus $before, ProductModerationStatus $after, ?ModerationAction $reverses = null): ModerationAction
    {
        $action = new ModerationAction;
        $action->forceFill([
            'action' => $actionName,
            'reason_code' => $reason,
            'subject_message' => trim($message),
            'note' => filled($note) ? trim((string) $note) : 'Tindakan moderasi produk dicatat.',
            'metadata' => ['moderation_status' => ['from' => $before->value, 'to' => $after->value]],
            'created_at' => now(),
        ]);
        $action->admin()->associate($admin);
        $action->product()->associate($product);
        if ($reverses !== null) {
            $action->reversedAction()->associate($reverses);
        }
        $action->save();

        return $action;
    }

    private function invalidTransition(): never
    {
        throw ValidationException::withMessages(['moderation' => 'Perubahan status moderasi produk tidak diizinkan.']);
    }
}
