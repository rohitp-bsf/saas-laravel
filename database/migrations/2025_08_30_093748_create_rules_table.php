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
        Schema::create('rules', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // e.g., SF001, PF001
            $table->string('name');
            $table->string('category'); // style, performance, security, best_practices
            $table->enum('default_severity', ['error', 'warning', 'info']);
            $table->text('description');
            $table->json('parameters')->nullable(); // rule-specific parameters
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['category', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rules');
    }
};
