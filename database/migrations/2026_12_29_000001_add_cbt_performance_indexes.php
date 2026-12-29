<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cbt_exams', function (Blueprint $table) {
            $table->index(['is_published','school_class_id','term_id'], 'cbt_exams_available_index');
        });
        Schema::table('cbt_attempts', function (Blueprint $table) {
            $table->index(['student_id','cbt_exam_id','status'], 'cbt_attempts_student_exam_status_index');
        });
        Schema::table('objective_questions', function (Blueprint $table) {
            $table->index(['cbt_exam_id','is_active'], 'objective_questions_exam_active_index');
        });
        Schema::table('subject_marks', function (Blueprint $table) {
            $table->index(['student_id','subject_id','term_id'], 'subject_marks_report_lookup_index');
        });
    }

    public function down(): void
    {
        Schema::table('cbt_exams', function (Blueprint $table) {
            $table->dropIndex('cbt_exams_available_index');
        });
        Schema::table('cbt_attempts', function (Blueprint $table) {
            $table->dropIndex('cbt_attempts_student_exam_status_index');
        });
        Schema::table('objective_questions', function (Blueprint $table) {
            $table->dropIndex('objective_questions_exam_active_index');
        });
        Schema::table('subject_marks', function (Blueprint $table) {
            $table->dropIndex('subject_marks_report_lookup_index');
        });
    }
};
