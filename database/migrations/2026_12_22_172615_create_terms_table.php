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
        Schema::create('terms', function (Blueprint $table) {
            $table->id();
            $table->string('session');
            $table->enum('term', ['First Term', 'Second Term', 'Third Term']);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->date('next_term_begins')->nullable();
            $table->date('next_term_ends')->nullable();
            $table->unsignedInteger('times_school_opened')->default(0);
            $table->boolean('is_current')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('terms');
    }
};
