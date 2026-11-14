<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('config_id')->nullable()->constrained()->nullOnDelete();
            $table->string('label');
            $table->enum('status', ['queued', 'processing', 'done', 'failed'])->default('queued');
            $table->timestamp('ai_consent_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('source_id');
            $table->index('config_id');
            $table->index('hidden_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analyses');
    }
};
