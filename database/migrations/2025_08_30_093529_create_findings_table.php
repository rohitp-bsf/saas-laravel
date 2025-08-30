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
        Schema::create('findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained()->onDelete('cascade');
            $table->string('file_path');
            $table->integer('line_number');
            $table->integer('column_number')->nullable();
            $table->string('rule_code'); // e.g., SF001, PF001, etc.
            $table->enum('severity', ['error', 'warning', 'info']);
            $table->text('message');
            $table->text('suggestion')->nullable();
            $table->timestamps();

            $table->index(['review_id', 'severity']);
            $table->index(['rule_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('findings');
    }
};
