<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->index(['school_class_id','is_active'],'students_class_active_index');
        });
        Schema::table('school_classes', function (Blueprint $table) {
            $table->index(['stage','name','wing','is_active'],'school_classes_lookup_index');
        });
        Schema::table('subjects', function (Blueprint $table) {
            $table->index(['stage','is_active'],'subjects_stage_active_index');
        });
        Schema::table('report_cards', function (Blueprint $table) {
            $table->index(['student_id','term_id','status'],'report_cards_lookup_index');
            $table->index(['review_status','status'],'report_cards_workflow_index');
        });
        Schema::table('terms', function (Blueprint $table) {
            $table->index(['is_current','is_locked'],'terms_current_locked_index');
        });
        Schema::table('staff_users', function (Blueprint $table) {
            $table->index(['role','is_active'],'staff_users_role_active_index');
        });
    }

    public function down(): void
    {
        Schema::table('students', fn(Blueprint $table)=>$table->dropIndex('students_class_active_index'));
        Schema::table('school_classes', fn(Blueprint $table)=>$table->dropIndex('school_classes_lookup_index'));
        Schema::table('subjects', fn(Blueprint $table)=>$table->dropIndex('subjects_stage_active_index'));
        Schema::table('report_cards', fn(Blueprint $table)=>$table->dropIndex('report_cards_lookup_index'));
        Schema::table('report_cards', fn(Blueprint $table)=>$table->dropIndex('report_cards_workflow_index'));
        Schema::table('terms', fn(Blueprint $table)=>$table->dropIndex('terms_current_locked_index'));
        Schema::table('staff_users', fn(Blueprint $table)=>$table->dropIndex('staff_users_role_active_index'));
    }
};
