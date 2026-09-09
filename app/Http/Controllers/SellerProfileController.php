<?php

namespace App\Http\Controllers;

use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Http\Requests\ActivateSellerRequest;
use App\Models\ModerationAction;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Services\Catalog\ProductLifecycleService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SellerProfileController extends Controller
{
    public function create(Request $request, ProductLifecycleService $lifecycle): View
    {
        $profile = SellerProfile::withTrashed()->where('user_id', $request->user()->id)->first();

        if ($profile !== null && ! $profile->trashed()) {
            $groupedCounts = $profile->products()
                ->selectRaw('status, moderation_status, count(*) as aggregate')
                ->groupBy('status', 'moderation_status')
                ->get();
            $counts = [
                'total' => (int) $groupedCounts->sum('aggregate'),
                'draft' => (int) $groupedCounts->where('status', ProductStatus::Draft)->sum('aggregate'),
                'active' => (int) $groupedCounts
                    ->where('status', ProductStatus::Active)
                    ->where('moderation_status', ProductModerationStatus::None)
                    ->sum('aggregate'),
                'suspended' => (int) $groupedCounts
                    ->where('moderation_status', ProductModerationStatus::Suspended)
                    ->sum('aggregate'),
            ];
            $recentProducts = $profile->products()
                ->with([
                    'category:id,name',
                    'primaryImage:id,product_id,disk,path,alt_text,is_primary',
                    'moderationActions' => fn ($query) => $query
                        ->with('appeal')
                        ->whereIn('action', [
                            ModerationAction::REPORT_PRODUCT_SUSPENDED,
                            ModerationAction::REPORT_PRODUCT_RESTORED,
                            ModerationAction::PRODUCT_SUSPENDED,
                            ModerationAction::PRODUCT_RESTORED,
                            ModerationAction::PRODUCT_REVISION_REQUIRED,
                            ModerationAction::PRODUCT_REJECTED,
                            ModerationAction::PRODUCT_REOPENED,
                        ])
                        ->orderBy('id'),
                ])
                ->latest()
                ->limit(5)
                ->get();
            $recentProducts->each(
                fn (Product $product) => $product->setAttribute('seller_actions', $lifecycle->availableActions($product)),
            );

            $sellerSuspension = $profile->moderationActions()
                ->where('action', ModerationAction::SELLER_SUSPENDED)
                ->whereNotExists(fn ($query) => $query->selectRaw('1')
                    ->from('moderation_actions as reversals')
                    ->whereColumn('reversals.reverses_moderation_action_id', 'moderation_actions.id'))
                ->latest('id')
                ->first();
            $appealableSellerAction = $profile->moderationActions()->with('appeal')
                ->whereIn('action', [ModerationAction::SELLER_SUSPENDED, ModerationAction::MERCHANT_VERIFICATION_REVOKED])
                ->latest('id')->first();

            return view('seller.dashboard', compact('profile', 'counts', 'recentProducts', 'sellerSuspension', 'appealableSellerAction'));
        }

        return view('seller.profile', compact('profile'));
    }

    public function store(ActivateSellerRequest $request): RedirectResponse
    {
        $user = $request->user();
        $existing = SellerProfile::withTrashed()->where('user_id', $user->id)->first();

        if ($existing !== null) {
            return redirect()->route('seller.profile.create')->with(
                'status',
                $existing->trashed() ? 'Profil penjual tidak dapat diaktifkan saat ini.' : 'Profil penjual Anda sudah aktif.',
            );
        }

        $version = (string) config('seller.policy_version');
        if ($version === '' || mb_strlen($version) > 50) {
            throw new \LogicException('Seller policy version configuration is invalid.');
        }

        $profile = $user->sellerProfile()->make($request->safe()->only([
            'display_name',
            'bio',
            'whatsapp_number',
            'district',
            'village',
            'address_text',
        ]));
        $profile->slug = $this->uniqueSlug($profile->display_name);
        $profile->seller_type = SellerType::Personal;
        $profile->verification_status = SellerVerificationStatus::Unverified;
        $profile->seller_policy_accepted_at = now();
        $profile->seller_policy_version = $version;

        try {
            $profile->save();
        } catch (UniqueConstraintViolationException) {
            if (SellerProfile::withTrashed()->where('user_id', $user->id)->exists()) {
                return redirect()->route('seller.profile.create')->with('status', 'Profil penjual Anda sudah tersedia.');
            }

            $profile->slug = $this->uniqueSlug($profile->display_name, Str::lower(Str::random(6)));
            $profile->save();
        }

        return redirect()->route('seller.profile.create')->with('status', 'Profil penjual berhasil diaktifkan. Anda dapat mulai membuat produk.');
    }

    private function uniqueSlug(string $displayName, ?string $suffix = null): string
    {
        $base = Str::slug($displayName) ?: 'penjual';
        $candidate = $suffix === null ? $base : $base.'-'.$suffix;
        $number = 2;

        while (SellerProfile::withTrashed()->where('slug', $candidate)->exists()) {
            $candidate = $base.'-'.$number;
            $number++;
        }

        return $candidate;
    }
}
