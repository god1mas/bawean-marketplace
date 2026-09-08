<?php

namespace App\Services\Engagement;

use App\Enums\ReviewModerationStatus;
use App\Models\Product;
use App\Models\Review;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ReviewService
{
    public function create(User $reviewer, SellerProfile $seller, int $rating, ?string $comment, ?Product $product): Review
    {
        return DB::transaction(function () use ($reviewer, $seller, $rating, $comment, $product): Review {
            $seller = SellerProfile::query()->lockForUpdate()->findOrFail($seller->getKey());

            $review = new Review([
                'rating' => $rating,
                'comment' => $comment,
                'product_id' => $product?->getKey(),
            ]);
            $review->reviewer()->associate($reviewer);
            $review->sellerProfile()->associate($seller);
            $review->save();

            $aggregate = Review::query()
                ->where('seller_profile_id', $seller->getKey())
                ->where('moderation_status', ReviewModerationStatus::Visible)
                ->selectRaw('COUNT(*) as review_count, AVG(rating) as review_average')
                ->first();

            $seller->forceFill([
                'rating_count' => (int) $aggregate->review_count,
                'rating_average' => round((float) $aggregate->review_average, 2),
            ])->save();

            return $review;
        });
    }
}
