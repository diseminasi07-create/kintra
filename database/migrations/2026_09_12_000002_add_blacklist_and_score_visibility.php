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
        Schema::table('activities', function (Blueprint $table) {
            $table->boolean('show_scores_to_mitra')->default(false)->after('is_active');
        });

        Schema::table('officers', function (Blueprint $table) {
            $table->boolean('is_blacklisted')->default(false)->after('village');
            $table->text('blacklist_reason')->nullable()->after('is_blacklisted');
        });

        Schema::table('evaluations', function (Blueprint $table) {
            $table->boolean('is_blacklist_recommendation')->default(false)->after('comments');
            $table->text('blacklist_reason')->nullable()->after('is_blacklist_recommendation');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropColumn(['is_blacklist_recommendation', 'blacklist_reason']);
        });

        Schema::table('officers', function (Blueprint $table) {
            $table->dropColumn(['is_blacklisted', 'blacklist_reason']);
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn('show_scores_to_mitra');
        });
    }
};
