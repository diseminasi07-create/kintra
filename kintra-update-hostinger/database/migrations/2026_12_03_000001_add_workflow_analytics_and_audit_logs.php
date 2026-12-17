<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            if (!Schema::hasColumn('evaluations', 'status')) {
                $table->string('status', 20)->default('final')->after('recommendation_reason');
            }
            if (!Schema::hasColumn('evaluations', 'finalized_at')) {
                $table->timestamp('finalized_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('evaluations', 'finalized_by')) {
                $table->foreignId('finalized_by')->nullable()->after('finalized_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('evaluations', 'quick_tags')) {
                $table->json('quick_tags')->nullable()->after('comments');
            }
        });

        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 80)->index();
                $table->string('auditable_type', 100)->nullable();
                $table->unsignedBigInteger('auditable_id')->nullable();
                $table->string('description', 500);
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();

                $table->index(['auditable_type', 'auditable_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');

        Schema::table('evaluations', function (Blueprint $table) {
            if (Schema::hasColumn('evaluations', 'finalized_by')) {
                $table->dropConstrainedForeignId('finalized_by');
            }
            foreach (['status', 'finalized_at', 'quick_tags'] as $col) {
                if (Schema::hasColumn('evaluations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
