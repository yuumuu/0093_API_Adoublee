<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('analysis_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('notes')->nullable();
            $table->text('summary')->nullable();
            $table->unsignedInteger('duplicate_group_count')->default(0);
            $table->unsignedInteger('affected_row_count')->default(0);
            $table->string('ai_model')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('analysis_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
