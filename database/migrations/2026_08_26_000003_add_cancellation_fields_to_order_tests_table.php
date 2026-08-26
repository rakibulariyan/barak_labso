<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Expand result_status ENUM to include 'cancelled'
        DB::statement("ALTER TABLE order_tests MODIFY COLUMN result_status ENUM('pending', 'entered', 'submitted', 'correction_required', 'verified', 'cancelled') NOT NULL DEFAULT 'pending'");

        // 2. Add audit and cancellation tracking columns safely
        Schema::table('order_tests', function (Blueprint $table) {
            if (!Schema::hasColumn('order_tests', 'cancellation_reason')) {
                $table->string('cancellation_reason')->nullable()->after('result_status');
            }
            if (!Schema::hasColumn('order_tests', 'cancellation_details')) {
                $table->text('cancellation_details')->nullable()->after('cancellation_reason');
            }
            if (!Schema::hasColumn('order_tests', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('cancellation_details');
            }
            if (!Schema::hasColumn('order_tests', 'cancelled_by')) {
                $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_tests', function (Blueprint $table) {
            if (Schema::hasColumn('order_tests', 'cancelled_by')) {
                $table->dropForeign(['cancelled_by']);
                $table->dropColumn('cancelled_by');
            }
            if (Schema::hasColumn('order_tests', 'cancelled_at')) {
                $table->dropColumn('cancelled_at');
            }
            if (Schema::hasColumn('order_tests', 'cancellation_details')) {
                $table->dropColumn('cancellation_details');
            }
            if (Schema::hasColumn('order_tests', 'cancellation_reason')) {
                $table->dropColumn('cancellation_reason');
            }
        });

        DB::statement("ALTER TABLE order_tests MODIFY COLUMN result_status ENUM('pending', 'entered', 'submitted', 'correction_required', 'verified') NOT NULL DEFAULT 'pending'");
    }
};
