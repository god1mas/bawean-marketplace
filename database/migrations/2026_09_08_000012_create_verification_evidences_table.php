<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('verification_request_id')->constrained()->cascadeOnDelete();
            $table->string('category', 40);
            $table->string('disk', 30)->default('local');
            $table->string('path')->unique();
            $table->string('original_filename', 180);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->timestamps();

            $table->index(['verification_request_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_evidences');
    }
};
