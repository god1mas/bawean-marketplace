<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('seller_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->char('session_hash', 64)->nullable();
            $table->string('source', 30)->nullable();
            $table->timestamp('clicked_at');

            $table->index(['product_id', 'clicked_at']);
            $table->index(['seller_profile_id', 'clicked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_clicks');
    }
};
