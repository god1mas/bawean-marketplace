<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_number', 24)->unique();
            $table->foreignId('reporter_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reporter_contact', 150)->nullable();
            $table->char('reporter_ip_hash', 64)->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('seller_profile_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('reason', 30);
            $table->text('description');
            $table->string('evidence_path')->nullable();
            $table->string('priority', 15)->default('normal');
            $table->string('status', 20)->default('pending');
            $table->foreignId('assigned_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'priority', 'created_at']);
            $table->index('product_id');
            $table->index('seller_profile_id');
        });

        DB::statement('ALTER TABLE reports ADD CONSTRAINT reports_single_target_check CHECK ((product_id IS NOT NULL) + (seller_profile_id IS NOT NULL) = 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
