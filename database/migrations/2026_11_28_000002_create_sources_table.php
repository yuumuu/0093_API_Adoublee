<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['file', 'link']);
            $table->string('name');
            $table->string('original_name')->nullable();
            $table->string('storage_path')->nullable();
            $table->string('source_url')->nullable();
            $table->string('sheet_gid')->nullable();
            $table->json('columns')->nullable();
            $table->unsignedInteger('row_count')->default(0);
            $table->enum('status', ['new', 'ready', 'failed'])->default('new');
            $table->timestamps();

            $table->index(['user_id', 'type']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sources');
    }
};
