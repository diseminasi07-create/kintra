<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_team_members', function (Blueprint $table) {
            if (!Schema::hasColumn('activity_team_members', 'member_role')) {
                $table->string('member_role', 30)->default('PPL')->after('ppl_officer_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('activity_team_members', function (Blueprint $table) {
            if (Schema::hasColumn('activity_team_members', 'member_role')) {
                $table->dropColumn('member_role');
            }
        });
    }
};
