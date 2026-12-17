<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('officers', 'sobat_id')) {
            Schema::table('officers', function (Blueprint $table) {
                $table->string('sobat_id', 50)->nullable()->after('name');
            });

            // Populate existing officers with default 3307XXXXXX SOBAT ID
            if (DB::getDriverName() === 'mysql') {
                DB::statement("UPDATE officers SET sobat_id = CONCAT('3307', LPAD(id, 6, '0')) WHERE sobat_id IS NULL");
            } else {
                $officers = DB::table('officers')->whereNull('sobat_id')->get();
                foreach ($officers as $officer) {
                    DB::table('officers')->where('id', $officer->id)->update([
                        'sobat_id' => '3307' . str_pad($officer->id, 6, '0', STR_PAD_LEFT)
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('officers', 'sobat_id')) {
            Schema::table('officers', function (Blueprint $table) {
                $table->dropColumn('sobat_id');
            });
        }
    }
};
