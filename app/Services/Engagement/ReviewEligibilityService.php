<?php

namespace App\Services\Engagement;

use App\Enums\UserStatus;
use App\Models\ContactClick;
use App\Models\Product;
use App\Models\Review;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Carbon;

class ReviewEligibilityService
{
    public function eligible(User $user, SellerProfile $seller, ?Product $product = null): bool
    {
        if (Review::query()
            ->where('reviewer_user_id', $user->getKey())
            ->where('seller_profile_id', $seller->getKey())
            ->exists()) {
            return false;
        }

        return $this->availableAt($user, $seller, $product)?->lessThanOrEqualTo(now()) ?? false;
    }

    public function availableAt(User $user, SellerProfile $seller, ?Product $product = null): ?Carbon
    {
        if ($user->status !== UserStatus::Active || $user->trashed() || $seller->trashed()) {
            return null;
        }

        if ($product !== null && $product->seller_profile_id !== $seller->getKey()) {
            return null;
        }

        $contact = ContactClick::query()
            ->where('user_id', $user->getKey())
            ->where('seller_profile_id', $seller->getKey())
            ->when($product, fn ($query) => $query->where('product_id', $product->getKey()))
            ->oldest('clicked_at')
            ->first(['clicked_at']);

        return $contact?->clicked_at->addDay();
    }
}
