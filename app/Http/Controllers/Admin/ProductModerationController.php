<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ModerationReasonCode;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use App\Enums\SellerOperationalStatus;
use App\Enums\SellerType;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductModerationRequest;
use App\Models\Product;
use App\Services\TrustSafety\GeneralProductModerationService;
use App\Services\TrustSafety\ProductSuspensionLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductModerationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'moderation_status' => ['nullable', Rule::enum(ProductModerationStatus::class)],
            'status' => ['nullable', Rule::enum(ProductStatus::class)],
            'seller_type' => ['nullable', Rule::enum(SellerType::class)],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));

        $products = Product::query()
            ->with(['sellerProfile:id,display_name,seller_type,operational_status', 'category:id,name'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
                $query->where('title', 'like', "%{$escaped}%")
                    ->orWhere('slug', 'like', "%{$escaped}%")
                    ->orWhereHas('sellerProfile', fn ($query) => $query->where('display_name', 'like', "%{$escaped}%"));
            }))
            ->when($filters['moderation_status'] ?? null, fn ($query, $status) => $query->where('moderation_status', $status))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['seller_type'] ?? null, fn ($query, $type) => $query->whereHas('sellerProfile', fn ($query) => $query->where('seller_type', $type)))
            ->orderByRaw("CASE moderation_status WHEN 'pending_review' THEN 0 WHEN 'revision_required' THEN 1 WHEN 'suspended' THEN 2 WHEN 'rejected' THEN 3 ELSE 4 END")
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.products.index', compact('products', 'filters'));
    }

    public function show(Product $product, ProductSuspensionLedger $suspensions): View
    {
        $product->load([
            'sellerProfile.user:id,name,status',
            'category:id,name',
            'images',
            'reports' => fn ($query) => $query->latest()->limit(10),
            'moderationActions.admin:id,name',
        ]);

        return view('admin.products.show', [
            'product' => $product,
            'reasonCodes' => ModerationReasonCode::cases(),
            'hasGeneralSuspension' => $suspensions->latestGeneral($product) !== null,
            'publiclyEligible' => in_array($product->status, [ProductStatus::Active, ProductStatus::OutOfStock, ProductStatus::Sold], true)
                && $product->moderation_status === ProductModerationStatus::None
                && $product->sellerProfile->operational_status === SellerOperationalStatus::Active
                && $product->sellerProfile->user?->status === UserStatus::Active,
        ]);
    }

    public function revision(ProductModerationRequest $request, Product $product, GeneralProductModerationService $service): RedirectResponse
    {
        return $this->apply($request, $product, fn (...$args) => $service->requestRevision(...$args), 'Produk ditandai perlu revisi.');
    }

    public function review(ProductModerationRequest $request, Product $product, GeneralProductModerationService $service): RedirectResponse
    {
        return $this->apply($request, $product, fn (...$args) => $service->markPending(...$args), 'Produk dimasukkan ke antrean pemeriksaan.');
    }

    public function clear(ProductModerationRequest $request, Product $product, GeneralProductModerationService $service): RedirectResponse
    {
        return $this->apply($request, $product, fn (...$args) => $service->clear(...$args), 'Status moderasi produk dibersihkan.');
    }

    public function suspend(ProductModerationRequest $request, Product $product, GeneralProductModerationService $service): RedirectResponse
    {
        return $this->apply($request, $product, fn (...$args) => $service->suspend(...$args), 'Produk ditangguhkan.');
    }

    public function restore(ProductModerationRequest $request, Product $product, GeneralProductModerationService $service): RedirectResponse
    {
        return $this->apply($request, $product, fn (...$args) => $service->restore(...$args), 'Penangguhan umum produk dipulihkan.');
    }

    public function reject(ProductModerationRequest $request, Product $product, GeneralProductModerationService $service): RedirectResponse
    {
        return $this->apply($request, $product, fn (...$args) => $service->reject(...$args), 'Produk ditolak.');
    }

    public function reopen(ProductModerationRequest $request, Product $product, GeneralProductModerationService $service): RedirectResponse
    {
        return $this->apply($request, $product, fn (...$args) => $service->reopen(...$args), 'Produk dibuka kembali untuk revisi.');
    }

    private function apply(ProductModerationRequest $request, Product $product, callable $action, string $message): RedirectResponse
    {
        $data = $request->validated();
        $action(
            $product,
            $request->user(),
            ModerationReasonCode::from($data['reason_code']),
            $data['subject_message'],
            $data['note'] ?? null,
        );

        return to_route('admin.products.show', $product)->with('status', $message);
    }
}
