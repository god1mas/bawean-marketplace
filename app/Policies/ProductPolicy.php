<?php

namespace App\Policies;

use App\Enums\UserRole;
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
        return $this->mayMutate($user, $product);
    }

    public function update(User $user, Product $product): bool
    {
        return $this->mayMutate($user, $product);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->mayMutate($user, $product);
    }

    public function archive(User $user, Product $product): bool
    {
        return $this->mayMutate($user, $product);
    }

    public function sell(User $user, Product $product): bool
    {
        return $this->mayMutate($user, $product);
    }

    public function renew(User $user, Product $product): bool
    {
        return $this->mayMutate($user, $product);
    }

    public function publish(User $user, Product $product): bool
    {
        return $this->mayMutate($user, $product);
    }

    private function mayMutate(User $user, Product $product): bool
    {
        $user = $this->activeUser($user);

        if ($user === null) {
            return false;
        }

        if ($user->role === UserRole::Admin) {
            return true;
        }

        return SellerProfile::query()
            ->whereKey($product->seller_profile_id)
            ->where('user_id', $user->id)
            ->exists();
    }

    private function activeUser(User $user): ?User
    {
        $user = $user->fresh();

        return $user !== null && ! $user->trashed() && $user->status === UserStatus::Active ? $user : null;
    }
}
