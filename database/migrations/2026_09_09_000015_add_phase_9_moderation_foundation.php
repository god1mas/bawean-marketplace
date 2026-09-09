<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('admin_level', 20)->nullable()->after('role')->index();
        });

        // All administrators predating capability tiers retain full access.
        DB::table('users')->where('role', 'admin')->update(['admin_level' => 'super_admin']);

        Schema::table('seller_profiles', function (Blueprint $table) {
            $table->string('operational_status', 20)->default('active')
                ->after('verification_status')->index();
        });

        Schema::table('moderation_actions', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('seller_profile_id')
                ->constrained()->restrictOnDelete();
            $table->string('reason_code', 50)->nullable()->after('report_id')->index();
            $table->string('subject_message', 600)->nullable()->after('note');
            $table->foreignId('reverses_moderation_action_id')->nullable()->unique()
                ->after('subject_message')->constrained('moderation_actions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('moderation_actions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reverses_moderation_action_id');
            $table->dropIndex(['reason_code']);
            $table->dropColumn(['reason_code', 'subject_message']);
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('seller_profiles', function (Blueprint $table) {
            $table->dropIndex(['operational_status']);
            $table->dropColumn('operational_status');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['admin_level']);
            $table->dropColumn('admin_level');
        });
    }
};
