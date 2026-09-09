<?php

namespace App\Http\Controllers;

use App\Enums\CategoryMarketplaceScope;
use App\Enums\ProductListingSpace;
use App\Enums\ProductStatus;
use App\Enums\SellerType;
use App\Enums\SellerVerificationStatus;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\ModerationAction;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Services\Catalog\CreateProductService;
use App\Services\Catalog\ProductLifecycleService;
use App\Services\Catalog\UpdateProductService;
use App\Services\TrustSafety\GeneralProductModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

class SellerProductController extends Controller
{
    public function index(Request $request, ProductLifecycleService $lifecycle): View|RedirectResponse
    {
        $seller = $this->seller($request);
        if ($seller === null) {
            return $this->activationRedirect();
        }

        $search = $this->queryString($request, 'q');
        $status = ProductStatus::tryFrom($this->queryString($request, 'status') ?? '');
        $space = ProductListingSpace::tryFrom($this->queryString($request, 'space') ?? '');
        $categoryId = filter_var($request->query('category'), FILTER_VALIDATE_INT) ?: null;

        $products = $seller->products()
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
            ->when($search, fn ($query) => $query->where(
                fn ($query) => $query->where('title', 'like', '%'.$this->escapeLike($search).'%')
                    ->orWhere('description', 'like', '%'.$this->escapeLike($search).'%'),
            ))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($space, fn ($query) => $query->where('listing_space', $space))
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $products->getCollection()->each(
            fn (Product $product) => $product->setAttribute('seller_actions', $lifecycle->availableActions($product)),
        );

        return view('seller.products.index', [
            'seller' => $seller,
            'products' => $products,
            'categories' => $this->categoriesFor($seller),
            'search' => $search,
            'selectedStatus' => $status,
            'selectedSpace' => $space,
            'selectedCategory' => $categoryId,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $seller = $this->seller($request);
        if ($seller === null) {
            return $this->activationRedirect();
        }

        return view('seller.products.create', [
            'seller' => $seller,
            'categories' => $this->categoriesFor($seller),
            'spaces' => $this->spacesFor($seller),
        ]);
    }

    public function store(StoreProductRequest $request, CreateProductService $creator): RedirectResponse
    {
        if ($this->seller($request) === null) {
            return $this->activationRedirect();
        }

        try {
            $product = $creator->create(
                $request->user(),
                $request->safe()->except(['images']),
                $request->file('images', []),
            );
        } catch (RuntimeException) {
            return back()
                ->withInput($request->safe()->except(['images']))
                ->withErrors(['images' => 'Foto belum dapat disimpan. Silakan coba lagi.']);
        }

        return redirect()->route('seller.products.index')->with(
            'status',
            'Draft “'.$product->title.'” berhasil disimpan.',
        );
    }

    public function edit(Request $request, Product $product): View
    {
        Gate::forUser($request->user())->authorize('update', $product);
        $product->load(['category', 'images']);

        return view('seller.products.create', [
            'seller' => $product->sellerProfile,
            'product' => $product,
            'categories' => $this->categoriesForSpace($product->listing_space),
            'spaces' => [$product->listing_space],
        ]);
    }

    public function update(
        UpdateProductRequest $request,
        Product $product,
        UpdateProductService $updater,
    ): RedirectResponse {
        try {
            $updated = $updater->update(
                $product,
                $request->user(),
                $request->safe()->except(['images', 'remove_images', 'primary_image_id']),
                $request->file('images', []),
                $request->validated('remove_images', []),
                $request->validated('primary_image_id'),
            );
        } catch (RuntimeException) {
            return back()
                ->withInput($request->safe()->except(['images']))
                ->withErrors(['images' => 'Perubahan foto belum dapat disimpan. Silakan coba lagi.']);
        }

        return redirect()->route('seller.products.edit', $updated)->with('status', 'Perubahan produk berhasil disimpan.');
    }

    public function resubmit(Request $request, Product $product, GeneralProductModerationService $moderation): RedirectResponse
    {
        $moderation->resubmit($product, $request->user());

        return to_route('seller.products.index')->with('status', 'Produk dikirim ulang untuk diperiksa.');
    }

    private function seller(Request $request): ?SellerProfile
    {
        return SellerProfile::query()->where('user_id', $request->user()->id)->first();
    }

    /** @return array<int, ProductListingSpace> */
    private function spacesFor(SellerProfile $seller): array
    {
        $spaces = [ProductListingSpace::Pasar];

        if ($seller->seller_type === SellerType::Merchant
            && $seller->verification_status === SellerVerificationStatus::Verified) {
            $spaces[] = ProductListingSpace::Umkm;
        }

        return $spaces;
    }

    private function categoriesFor(SellerProfile $seller): Collection
    {
        $scopes = array_map(fn (ProductListingSpace $space) => $space->value, $this->spacesFor($seller));

        return Category::query()
            ->where('is_active', true)
            ->where(function ($query) use ($scopes): void {
                $query->where('marketplace_scope', CategoryMarketplaceScope::All)
                    ->orWhereIn('marketplace_scope', $scopes);
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'marketplace_scope']);
    }

    private function categoriesForSpace(ProductListingSpace $space): Collection
    {
        return Category::query()
            ->where('is_active', true)
            ->whereIn('marketplace_scope', [
                CategoryMarketplaceScope::All,
                CategoryMarketplaceScope::from($space->value),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'marketplace_scope']);
    }

    private function activationRedirect(): RedirectResponse
    {
        return redirect()->route('seller.profile.create')->with('status', 'Aktifkan profil penjual sebelum mengelola produk.');
    }

    private function queryString(Request $request, string $key): ?string
    {
        $value = $request->query($key);
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' && mb_strlen($value) <= 100 ? $value : null;
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
