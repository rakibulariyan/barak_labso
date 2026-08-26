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
        Schema::table('order_tests', function (Blueprint $table) {
            if (!Schema::hasColumn('order_tests', 'comments')) {
                $table->text('comments')->nullable()->after('result_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_tests', function (Blueprint $table) {
            if (Schema::hasColumn('order_tests', 'comments')) {
                $table->dropColumn('comments');
            }
        });
    }
};
