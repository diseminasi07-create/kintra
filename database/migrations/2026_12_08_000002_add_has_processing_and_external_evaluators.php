<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            if (!Schema::hasColumn('activities', 'has_processing')) {
                $table->boolean('has_processing')->default(false)->after('is_active');
            }
        });

        if (!Schema::hasTable('activity_processing_officers')) {
            Schema::create('activity_processing_officers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
                $table->foreignId('officer_id')->constrained('officers')->cascadeOnDelete();
                $table->string('role_label', 50)->default('Petugas Pengolahan');
                $table->timestamps();

                $table->unique(['activity_id', 'officer_id'], 'act_proc_officer_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_processing_officers');

        Schema::table('activities', function (Blueprint $table) {
            if (Schema::hasColumn('activities', 'has_processing')) {
                $table->dropColumn('has_processing');
            }
        });
    }
};
