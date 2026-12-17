<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kepka_2027_objections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('officer_id')->constrained('officers')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('proposed_flag', 40);
            $table->boolean('proposed_offered')->default(false);
            $table->boolean('proposed_reserve')->default(false);
            $table->text('reason');
            $table->timestamps();

            $table->index(['officer_id', 'created_at'], 'kepka2027_objections_officer_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kepka_2027_objections');
    }
};
