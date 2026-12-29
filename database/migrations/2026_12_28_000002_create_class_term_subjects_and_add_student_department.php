<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('students', 'department')) {
            Schema::table('students', function (Blueprint $table) {
                $table->string('department')->nullable()->after('gender');
            });
        }

        if (!Schema::hasTable('class_term_subject')) {
            Schema::create('class_term_subject', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
                $table->foreignId('term_id')->constrained()->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
                $table->string('department')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('class_term_subject');
        if (Schema::hasColumn('students', 'department')) {
            Schema::table('students', function (Blueprint $table) {
                $table->dropColumn('department');
            });
        }
    }
};
