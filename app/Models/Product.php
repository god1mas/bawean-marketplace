<?php

namespace App\Models;

use App\Enums\ProductCondition;
use App\Enums\ProductListingSpace;
use App\Enums\ProductModerationStatus;
use App\Enums\ProductStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'category_id',
    'listing_space',
    'title',
    'description',
    'price',
    'condition',
    'stock_quantity',
    'unit',
    'district',
    'village',
    'fulfillment_modes',
])]
class Product extends Model
{
    use SoftDeletes;

    protected $attributes = [
        'status' => ProductStatus::Draft->value,
        'moderation_status' => ProductModerationStatus::None->value,
        'is_featured' => false,
        'view_count' => 0,
    ];

    public function sellerProfile(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function contactClicks(): HasMany
    {
        return $this->hasMany(ContactClick::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function moderationActions(): HasMany
    {
        return $this->hasMany(ModerationAction::class);
    }

    public function activeReportSuspensionAction(?int $reportId = null): ?ModerationAction
    {
        $actions = $this->relationLoaded('moderationActions')
            ? $this->moderationActions
            : $this->moderationActions()
                ->whereIn('action', [
                    ModerationAction::REPORT_PRODUCT_SUSPENDED,
                    ModerationAction::REPORT_PRODUCT_RESTORED,
                ])
                ->get();

        $restorations = $actions->where('action', ModerationAction::REPORT_PRODUCT_RESTORED);

        return $actions
            ->where('action', ModerationAction::REPORT_PRODUCT_SUSPENDED)
            ->when($reportId !== null, fn ($items) => $items->where('report_id', $reportId))
            ->sortByDesc('id')
            ->first(fn (ModerationAction $suspension): bool => ! $restorations->contains(
                fn (ModerationAction $restoration): bool => $restoration->reverses_moderation_action_id === $suspension->id
                    || ($restoration->reverses_moderation_action_id === null
                        && $restoration->report_id === $suspension->report_id
                        && $restoration->id > $suspension->id),
            ));
    }

    protected function casts(): array
    {
        return [
            'listing_space' => ProductListingSpace::class,
            'condition' => ProductCondition::class,
            'status' => ProductStatus::class,
            'moderation_status' => ProductModerationStatus::class,
            'fulfillment_modes' => 'array',
            'price' => 'integer',
            'stock_quantity' => 'integer',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'renewed_at' => 'datetime',
            'is_featured' => 'boolean',
            'view_count' => 'integer',
        ];
    }
}
