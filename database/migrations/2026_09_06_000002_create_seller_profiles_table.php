<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seller_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('display_name', 120);
            $table->string('slug', 150)->unique();
            $table->string('seller_type', 20)->default('personal');
            $table->text('bio')->nullable();
            $table->string('whatsapp_number', 20);
            $table->string('district', 30);
            $table->string('village', 100);
            $table->string('address_text')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('verification_status', 20)->default('unverified');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->decimal('rating_average', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->timestamp('last_active_at')->nullable();
            $table->timestamp('seller_policy_accepted_at')->nullable();
            $table->string('seller_policy_version', 50)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['verification_status', 'district']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seller_profiles');
    }
};
