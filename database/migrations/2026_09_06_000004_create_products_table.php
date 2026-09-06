<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('listing_space', 20);
            $table->string('title', 160);
            $table->string('slug', 190)->unique();
            $table->text('description');
            $table->unsignedBigInteger('price');
            $table->string('condition', 20);
            $table->unsignedInteger('stock_quantity')->nullable();
            $table->string('unit', 30)->nullable();
            $table->string('district', 30);
            $table->string('village', 100);
            $table->json('fulfillment_modes');
            $table->string('status', 25)->default('draft');
            $table->string('moderation_status', 25)->default('none')->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('renewed_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedBigInteger('view_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'listing_space', 'category_id']);
            $table->index(['district', 'village']);
            $table->index('price');
            $table->fullText(['title', 'description']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
