<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('repository_id')->constrained()->onDelete('cascade');
            $table->integer('pull_request_number');
            $table->string('commit_sha');
            $table->string('base_branch')->default('main');
            $table->string('head_branch')->nullable();
            $table->enum('status', ['pending', 'in_progress', 'completed', 'failed'])->default('pending');
            $table->enum('overall_result', ['passed', 'failed', 'warning'])->nullable();
            $table->json('summary')->nullable(); // stores counts and metrics
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->integer('stored_duration')->nullable();
            $table->timestamps();

            $table->unique(['repository_id', 'pull_request_number', 'commit_sha']);
            $table->index(['repository_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
