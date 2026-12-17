<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->index(['activity_id', 'evaluatee_officer_id'], 'eval_act_evaluatee_idx');
            $table->index(['activity_id', 'evaluation_type'], 'eval_act_type_idx');
        });

        Schema::table('officers', function (Blueprint $table) {
            $table->index('district', 'officers_district_idx');
            $table->index('grade', 'officers_grade_idx');
        });
    }

    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropIndex('eval_act_evaluatee_idx');
            $table->dropIndex('eval_act_type_idx');
        });

        Schema::table('officers', function (Blueprint $table) {
            $table->dropIndex('officers_district_idx');
            $table->dropIndex('officers_grade_idx');
        });
    }
};
