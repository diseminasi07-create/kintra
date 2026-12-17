<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('officers', function (Blueprint $table) {
            if (!Schema::hasColumn('officers', 'kepka_2027_flag')) {
                $table->string('kepka_2027_flag', 40)->nullable()->after('grade_notes');
            }
            if (!Schema::hasColumn('officers', 'kepka_2027_reason')) {
                $table->text('kepka_2027_reason')->nullable()->after('kepka_2027_flag');
            }
            if (!Schema::hasColumn('officers', 'kepka_2027_offered')) {
                $table->boolean('kepka_2027_offered')->default(false)->after('kepka_2027_reason');
            }
            if (!Schema::hasColumn('officers', 'kepka_2027_reserve')) {
                $table->boolean('kepka_2027_reserve')->default(false)->after('kepka_2027_offered');
            }
            if (!Schema::hasColumn('officers', 'kepka_2027_updated_by')) {
                $table->foreignId('kepka_2027_updated_by')->nullable()->after('kepka_2027_offered')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('officers', 'kepka_2027_updated_at')) {
                $table->timestamp('kepka_2027_updated_at')->nullable()->after('kepka_2027_updated_by');
            }
        });

        Schema::table('officers', function (Blueprint $table) {
            $table->index(['district', 'kepka_2027_offered', 'kepka_2027_flag'], 'officers_kepka2027_idx');
        });
    }

    public function down(): void
    {
        Schema::table('officers', function (Blueprint $table) {
            $table->dropIndex('officers_kepka2027_idx');
            if (Schema::hasColumn('officers', 'kepka_2027_updated_by')) {
                $table->dropConstrainedForeignId('kepka_2027_updated_by');
            }
            foreach (['kepka_2027_flag', 'kepka_2027_reason', 'kepka_2027_offered', 'kepka_2027_reserve', 'kepka_2027_updated_at'] as $col) {
                if (Schema::hasColumn('officers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
