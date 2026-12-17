<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('officers', function (Blueprint $table) {
            if (!Schema::hasColumn('officers', 'grade')) {
                $table->string('grade', 5)->nullable()->after('recommendation_reason');
            }
            if (!Schema::hasColumn('officers', 'grade_notes')) {
                $table->text('grade_notes')->nullable()->after('grade');
            }
        });

        Schema::table('evaluations', function (Blueprint $table) {
            if (!Schema::hasColumn('evaluations', 'grade')) {
                $table->string('grade', 5)->nullable()->after('recommendation_reason');
            }
            if (!Schema::hasColumn('evaluations', 'grade_notes')) {
                $table->text('grade_notes')->nullable()->after('grade');
            }
        });
    }

    public function down(): void
    {
        Schema::table('officers', function (Blueprint $table) {
            foreach (['grade', 'grade_notes'] as $col) {
                if (Schema::hasColumn('officers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('evaluations', function (Blueprint $table) {
            foreach (['grade', 'grade_notes'] as $col) {
                if (Schema::hasColumn('evaluations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
