<?php

namespace App\Models;

use App\Enums\CategoryMarketplaceScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['parent_id', 'name', 'slug', 'marketplace_scope', 'icon', 'sort_order', 'is_active'])]
class Category extends Model
{
    protected $attributes = [
        'marketplace_scope' => CategoryMarketplaceScope::All->value,
        'sort_order' => 0,
        'is_active' => true,
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    protected function casts(): array
    {
        return [
            'marketplace_scope' => CategoryMarketplaceScope::class,
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
