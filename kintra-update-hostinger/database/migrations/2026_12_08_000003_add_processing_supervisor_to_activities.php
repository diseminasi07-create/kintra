<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            if (!Schema::hasColumn('activities', 'processing_supervisor_officer_id')) {
                $table->foreignId('processing_supervisor_officer_id')
                    ->nullable()
                    ->after('has_processing')
                    ->constrained('officers')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            if (Schema::hasColumn('activities', 'processing_supervisor_officer_id')) {
                $table->dropConstrainedForeignId('processing_supervisor_officer_id');
            }
        });
    }
};
