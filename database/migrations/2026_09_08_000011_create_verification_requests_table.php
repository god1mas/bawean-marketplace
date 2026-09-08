<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 24)->unique();
            $table->foreignId('seller_profile_id')->constrained()->restrictOnDelete();
            $table->foreignId('active_seller_profile_id')->nullable()->unique()
                ->constrained('seller_profiles')->restrictOnDelete();
            $table->string('business_name', 150);
            $table->string('owner_name', 120);
            $table->string('business_category', 100);
            $table->text('business_description');
            $table->string('business_number', 100)->nullable();
            $table->string('district', 30);
            $table->string('village', 100);
            $table->string('address');
            $table->string('whatsapp_number', 20);
            $table->string('status', 20)->default('pending');
            $table->timestamp('submitted_at');
            $table->timestamp('reviewing_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'submitted_at']);
        });

        DB::statement('ALTER TABLE verification_requests ADD CONSTRAINT verification_requests_active_owner_check CHECK (active_seller_profile_id IS NULL OR active_seller_profile_id = seller_profile_id)');
        DB::statement("ALTER TABLE verification_requests ADD CONSTRAINT verification_requests_status_check CHECK (status IN ('pending', 'reviewing', 'revision_required', 'approved', 'rejected'))");
        DB::statement("ALTER TABLE verification_requests ADD CONSTRAINT verification_requests_active_state_check CHECK ((status IN ('pending', 'reviewing', 'revision_required') AND active_seller_profile_id = seller_profile_id) OR (status IN ('approved', 'rejected') AND active_seller_profile_id IS NULL))");
        DB::statement("ALTER TABLE verification_requests ADD CONSTRAINT verification_requests_revision_reason_check CHECK (status <> 'revision_required' OR (admin_note IS NOT NULL AND CHAR_LENGTH(TRIM(admin_note)) > 0))");
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_requests');
    }
};
