<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            $table->string('class_teacher_saved_by')->nullable()->after('class_teacher_saved_at');
            $table->string('reviewed_by')->nullable()->after('principal_reviewed_at');
            $table->string('released_by')->nullable()->after('reprinted_at');
        });
    }

    public function down(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            $table->dropColumn(['class_teacher_saved_by','reviewed_by','released_by']);
        });
    }
};
