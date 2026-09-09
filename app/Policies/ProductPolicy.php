<?php

namespace App\Policies;

use App\Enums\ProductModerationStatus;
use App\Enums\SellerOperationalStatus;
use App\Enums\UserStatus;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;

class ProductPolicy
{
    public function create(User $user): bool
    {
        $user = $this->activeUser($user);

        return $user !== null && SellerProfile::query()->where('user_id', $user->id)->exists();
    }

    public function viewManagement(User $user, Product $product): bool
    {
        return $this->isAdmin($user) || $this->owns($user, $product);
    }

    public function update(User $user, Product $product): bool
    {
        return $this->isAdmin($user)
            || ($this->owns($user, $product) && $product->moderation_status !== ProductModerationStatus::Rejected);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->update($user, $product);
    }

    public function archive(User $user, Product $product): bool
    {
        return $this->isAdminOrEligibleOwner($user, $product, false);
    }

    public function sell(User $user, Product $product): bool
    {
        return $this->isAdminOrEligibleOwner($user, $product, false);
    }

    public function renew(User $user, Product $product): bool
    {
        return $this->isAdminOrEligibleOwner($user, $product, true);
    }

    public function reactivate(User $user, Product $product): bool
    {
        return $this->isAdminOrEligibleOwner($user, $product, true);
    }

    public function publish(User $user, Product $product): bool
    {
        return $this->isAdminOrEligibleOwner($user, $product, true);
    }

    public function resubmit(User $user, Product $product): bool
    {
        return $this->owns($user, $product)
            && $product->moderation_status === ProductModerationStatus::RevisionRequired
            && $this->sellerIsOperational($product);
    }

    private function isAdminOrEligibleOwner(User $user, Product $product, bool $requiresOperationalSeller): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $this->owns($user, $product)
            && $product->moderation_status !== ProductModerationStatus::Rejected
            && (! $requiresOperationalSeller || $this->sellerIsOperational($product));
    }

    private function isAdmin(User $user): bool
    {
        $user = $this->activeUser($user);

        return $user !== null && $user->isAdminOperator();
    }

    private function owns(User $user, Product $product): bool
    {
        $user = $this->activeUser($user);
        if ($user === null) {
            return false;
        }

        return SellerProfile::query()
            ->whereKey($product->seller_profile_id)
            ->where('user_id', $user->id)
            ->exists();
    }

    private function sellerIsOperational(Product $product): bool
    {
        return SellerProfile::query()
            ->whereKey($product->seller_profile_id)
            ->where('operational_status', SellerOperationalStatus::Active)
            ->exists();
    }

    private function activeUser(User $user): ?User
    {
        $user = $user->fresh();

        return $user !== null && ! $user->trashed() && $user->status === UserStatus::Active ? $user : null;
    }
}
