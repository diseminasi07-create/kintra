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
        // 1. Kegiatan Sensus / Survei BPS
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
            $table->integer('year')->default(2026);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('organik_weight')->default(50); // Bobot Organik (%)
            $table->integer('team_weight')->default(50);    // Bobot Tim (%)
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 2. Master Biodata Petugas Mitra
        Schema::create('officers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('district')->nullable(); // Kecamatan
            $table->string('village')->nullable();  // Desa
            $table->timestamps();
        });

        // 3. Tim Penugasan Lapangan per Kegiatan (PML sebagai koordinator tim)
        Schema::create('activity_teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->string('district'); // Kecamatan penugasan
            $table->string('team_name')->nullable();
            $table->foreignId('pml_officer_id')->constrained('officers')->cascadeOnDelete();
            $table->timestamps();
        });

        // 4. Anggota Tim Lapangan (PPL dalam tim PML tersebut)
        Schema::create('activity_team_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_team_id')->constrained('activity_teams')->cascadeOnDelete();
            $table->foreignId('ppl_officer_id')->constrained('officers')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['activity_team_id', 'ppl_officer_id'], 'team_ppl_unique');
        });

        // 5. Penilaian Kinerja (Evaluations)
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->foreignId('evaluator_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('evaluator_officer_id')->nullable()->constrained('officers')->nullOnDelete();
            $table->foreignId('evaluatee_officer_id')->constrained('officers')->cascadeOnDelete();
            $table->string('evaluation_type'); // 'pml_to_ppl', 'ppl_to_pml', 'ppl_to_ppl', 'organik_review'
            
            // 5 Kriteria Penilaian (Skala 70 - 100)
            $table->decimal('c1_score', 5, 2); // Kualitas dan Akurasi Data
            $table->decimal('c2_score', 5, 2); // Ketepatan Waktu dan Pencapaian Target
            $table->decimal('c3_score', 5, 2); // Kepatuhan pada SOP
            $table->decimal('c4_score', 5, 2); // Sikap Kerja, Etika, dan Komunikasi
            $table->decimal('c5_score', 5, 2); // Keaktifan Koordinasi dan Pemecahan Masalah
            $table->decimal('average_score', 5, 2); // Rata-rata 5 Kriteria
            
            $table->text('comments'); // Alasan / Catatan Penilai
            $table->timestamps();

            $table->unique(['activity_id', 'evaluator_user_id', 'evaluatee_officer_id', 'evaluation_type'], 'eval_activity_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluations');
        Schema::dropIfExists('activity_team_members');
        Schema::dropIfExists('activity_teams');
        Schema::dropIfExists('officers');
        Schema::dropIfExists('activities');
    }
};
