<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModerationReasonCode;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerOperationalStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\SellerModerationRequest;
use App\Models\SellerProfile;
use App\Services\TrustSafety\SellerModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SellerModerationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'seller_type' => ['nullable', Rule::enum(SellerType::class)],
            'operational_status' => ['nullable', Rule::enum(SellerOperationalStatus::class)],
            'verification_status' => ['nullable', Rule::enum(SellerVerificationStatus::class)],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));

        $sellers = SellerProfile::query()
            ->with('user:id,name,status')
            ->withCount('products')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
                $query->where('display_name', 'like', "%{$escaped}%")
                    ->orWhere('slug', 'like', "%{$escaped}%")
                    ->orWhereHas('user', fn ($query) => $query->where('name', 'like', "%{$escaped}%"));
            }))
            ->when($filters['seller_type'] ?? null, fn ($query, $value) => $query->where('seller_type', $value))
            ->when($filters['operational_status'] ?? null, fn ($query, $value) => $query->where('operational_status', $value))
            ->when($filters['verification_status'] ?? null, fn ($query, $value) => $query->where('verification_status', $value))
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.sellers.index', compact('sellers', 'filters'));
    }

    public function show(SellerProfile $seller): View
    {
        $seller->load([
            'user:id,name,status',
            'reports' => fn ($query) => $query->latest()->limit(10),
            'moderationActions.admin:id,name',
        ])->loadCount([
            'products',
            'products as active_products_count' => fn ($query) => $query
                ->where('status', ProductStatus::Active)
                ->where('moderation_status', ProductModerationStatus::None),
        ]);

        return view('admin.sellers.show', [
            'seller' => $seller,
            'reasonCodes' => ModerationReasonCode::cases(),
        ]);
    }

    public function suspend(SellerModerationRequest $request, SellerProfile $seller, SellerModerationService $service): RedirectResponse
    {
        return $this->apply($request, $seller, fn (...$args) => $service->suspend(...$args), 'Profil penjual ditangguhkan.');
    }

    public function restore(SellerModerationRequest $request, SellerProfile $seller, SellerModerationService $service): RedirectResponse
    {
        return $this->apply($request, $seller, fn (...$args) => $service->restore(...$args), 'Profil penjual dipulihkan.');
    }

    private function apply(SellerModerationRequest $request, SellerProfile $seller, callable $action, string $message): RedirectResponse
    {
        $data = $request->validated();
        $action(
            $seller,
            $request->user(),
            ModerationReasonCode::from($data['reason_code']),
            $data['subject_message'],
            $data['note'] ?? null,
        );

        return to_route('admin.sellers.show', $seller)->with('status', $message);
    }
}
