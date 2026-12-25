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
        Schema::table('report_cards', function (Blueprint $table) {
            $table->json('attendance')->nullable()->after('principal_comment');
            $table->json('ratings')->nullable()->after('attendance');
            $table->string('promoted_to')->nullable()->after('ratings');
            $table->text('teacher_observation')->nullable()->after('promoted_to');
            $table->string('verification_code')->nullable()->unique()->after('teacher_observation');
            $table->timestamp('reprinted_at')->nullable()->after('released_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            $table->dropUnique(['verification_code']);
            $table->dropColumn([
                'attendance','ratings','promoted_to','teacher_observation','verification_code','reprinted_at'
            ]);
        });
    }
};
