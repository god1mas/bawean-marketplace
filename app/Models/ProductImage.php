<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

#[Fillable(['alt_text', 'sort_order'])]
class ProductImage extends Model
{
    protected $attributes = [
        'disk' => 'public',
        'is_primary' => false,
        'sort_order' => 0,
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function markAsPrimary(): void
    {
        DB::transaction(function (): void {
            Product::query()->whereKey($this->product_id)->lockForUpdate()->firstOrFail();
            self::query()->where('product_id', $this->product_id)->update(['is_primary' => false]);

            $this->is_primary = true;
            $this->save();
        });

        $this->refresh();
    }

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
