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
        Schema::create('report_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('term_id')->constrained()->cascadeOnDelete();
            $table->enum('kind',['mid-term','junior','senior'])->default('mid-term');
            $table->enum('status',['draft','released'])->default('draft');
            $table->timestamp('released_at')->nullable();
            $table->text('form_master_comment')->nullable();
            $table->text('principal_comment')->nullable();
            $table->timestamps();
            $table->unique(['student_id','term_id','kind']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_cards');
    }
};
