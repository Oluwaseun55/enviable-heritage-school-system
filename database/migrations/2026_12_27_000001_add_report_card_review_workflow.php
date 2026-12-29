<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            $table->string('review_status')->default('draft')->after('status');
            $table->timestamp('class_teacher_saved_at')->nullable()->after('released_at');
            $table->timestamp('principal_reviewed_at')->nullable()->after('class_teacher_saved_at');
        });
    }

    public function down(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            $table->dropColumn(['review_status','class_teacher_saved_at','principal_reviewed_at']);
        });
    }
};
