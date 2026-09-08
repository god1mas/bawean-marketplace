<?php

namespace App\Http\Controllers;

use App\Enums\UserStatus;
use App\Http\Requests\StoreReviewRequest;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Services\Engagement\ReviewEligibilityService;
use App\Services\Engagement\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function store(
        StoreReviewRequest $request,
        SellerProfile $sellerProfile,
        ReviewEligibilityService $eligibility,
        ReviewService $reviews,
    ): RedirectResponse {
        abort_unless($sellerProfile->user()->where('status', UserStatus::Active)->exists(), 404);

        $product = $request->integer('product_id')
            ? Product::query()->findOrFail($request->integer('product_id'))
            : null;

        if (! $eligibility->eligible($request->user(), $sellerProfile, $product)) {
            throw ValidationException::withMessages([
                'rating' => 'Ulasan belum dapat diberikan untuk penjual ini.',
            ]);
        }

        $reviews->create(
            $request->user(),
            $sellerProfile,
            $request->integer('rating'),
            trim((string) $request->input('comment')) ?: null,
            $product,
        );

        return back()->with('status', 'Ulasan berhasil dikirim.');
    }
}
