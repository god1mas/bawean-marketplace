<?php

namespace Database\Seeders;

use App\Enums\CategoryMarketplaceScope;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /** @var list<string> */
    private const CATEGORIES = [
        'Kuliner',
        'Oleh-oleh',
        'Kerajinan',
        'Hasil Laut',
        'Pertanian',
        'Jasa',
        'Elektronik',
        'Kendaraan',
        'Rumah Tangga',
        'Fashion',
        'Lainnya',
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $index => $name) {
            Category::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'parent_id' => null,
                    'name' => $name,
                    'marketplace_scope' => CategoryMarketplaceScope::All,
                    'icon' => null,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }
    }
}
