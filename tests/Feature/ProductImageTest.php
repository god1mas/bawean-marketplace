<?php

namespace Tests\Feature;

use App\Models\ProductImage;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesCatalogRecords;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use CreatesCatalogRecords, DatabaseMigrations;

    public function test_product_images_schema_index_and_cascade_match_database_design(): void
    {
        $this->assertTrue(Schema::hasTable('product_images'));
        foreach (['product_id', 'disk', 'path', 'alt_text', 'is_primary', 'sort_order', 'created_at', 'updated_at'] as $column) {
            $this->assertTrue(Schema::hasColumn('product_images', $column));
        }
        $this->assertTrue(Schema::hasIndex('product_images', ['product_id', 'sort_order']));

        $rule = DB::selectOne(
            'SELECT DELETE_RULE AS delete_rule FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?',
            ['product_images', 'product_images_product_id_foreign'],
        );
        $this->assertSame('CASCADE', $rule->delete_rule);

        $product = $this->createProduct($this->createSeller());
        $image = $this->createProductImage($product);
        $product->forceDelete();
        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
    }

    public function test_image_relationship_is_ordered_and_primary_helper_keeps_one_cover(): void
    {
        $product = $this->createProduct($this->createSeller());
        $third = $this->createProductImage($product, 'products/testing/third.webp', false, 30);
        $first = $this->createProductImage($product, 'products/testing/first.webp', true, 10);
        $second = $this->createProductImage($product, 'products/testing/second.webp', false, 20);

        $this->assertSame([$first->id, $second->id, $third->id], $product->fresh()->images->pluck('id')->all());
        $this->assertTrue($product->primaryImage->is($first));

        $second->markAsPrimary();
        $this->assertTrue($second->is_primary);
        $this->assertFalse($first->fresh()->is_primary);
        $this->assertSame(1, ProductImage::where('product_id', $product->id)->where('is_primary', true)->count());
        $this->assertTrue($product->fresh()->primaryImage->is($second));
    }

    public function test_storage_identity_and_primary_state_are_not_mass_assignable(): void
    {
        $image = new ProductImage([
            'product_id' => 999,
            'disk' => 'private',
            'path' => 'C:\\private\\secret.jpg',
            'is_primary' => true,
            'alt_text' => 'Aman',
            'sort_order' => 2,
        ]);

        $this->assertNull($image->product_id);
        $this->assertSame('public', $image->disk);
        $this->assertNull($image->path);
        $this->assertFalse($image->is_primary);
        $this->assertSame('Aman', $image->alt_text);
        $this->assertSame(2, $image->sort_order);
    }
}
