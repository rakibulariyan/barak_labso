<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Safely adds registered_at and sample_collected_at timestamps to lab_orders table.
     */
    public function up(): void
    {
        if (Schema::hasTable('lab_orders')) {
            Schema::table('lab_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('lab_orders', 'registered_at')) {
                    $table->timestamp('registered_at')->nullable()->after('collection_centre_id');
                }
                if (!Schema::hasColumn('lab_orders', 'sample_collected_at')) {
                    $table->timestamp('sample_collected_at')->nullable()->after('registered_at');
                }
            });

            // Backfill registered_at for historical records using created_at where null
            DB::table('lab_orders')
                ->whereNull('registered_at')
                ->update(['registered_at' => DB::raw('created_at')]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('lab_orders')) {
            Schema::table('lab_orders', function (Blueprint $table) {
                if (Schema::hasColumn('lab_orders', 'sample_collected_at')) {
                    $table->dropColumn('sample_collected_at');
                }
                if (Schema::hasColumn('lab_orders', 'registered_at')) {
                    $table->dropColumn('registered_at');
                }
            });
        }
    }
};
