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
        Schema::create('cbt_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cbt_exam_id')->constrained()->cascadeOnDelete();
            $table->json('question_ids')->nullable();
            $table->json('answers')->nullable();
            $table->decimal('raw_score', 8, 2)->nullable();
            $table->decimal('scaled_score', 8, 2)->nullable();
            $table->enum('status', ['in_progress', 'submitted', 'reopened', 'marked'])->default('in_progress');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'cbt_exam_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cbt_attempts');
    }
};
