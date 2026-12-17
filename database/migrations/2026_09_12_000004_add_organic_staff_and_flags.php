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
        Schema::table('users', function (Blueprint $table) {
            $table->string('nip', 30)->nullable()->after('email');
            $table->string('position', 100)->nullable()->after('role'); // Jabatan / Fungsi / Tim Kerja
        });

        Schema::table('officers', function (Blueprint $table) {
            $table->boolean('is_recommended')->default(false)->after('blacklist_reason');
            $table->text('recommendation_reason')->nullable()->after('is_recommended');
        });

        Schema::table('evaluations', function (Blueprint $table) {
            $table->string('flag_type', 30)->default('netral')->after('blacklist_reason'); // 'netral', 'rekomendasi_baik', 'blacklist'
            $table->boolean('is_recommended')->default(false)->after('flag_type');
            $table->text('recommendation_reason')->nullable()->after('is_recommended');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropColumn(['flag_type', 'is_recommended', 'recommendation_reason']);
        });

        Schema::table('officers', function (Blueprint $table) {
            $table->dropColumn(['is_recommended', 'recommendation_reason']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['nip', 'position']);
        });
    }
};
