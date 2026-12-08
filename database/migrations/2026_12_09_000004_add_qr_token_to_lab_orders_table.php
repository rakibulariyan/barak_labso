<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lab_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('lab_orders', 'qr_token')) {
                $table->text('qr_token')->nullable()->after('notes');
            }
            if (!Schema::hasColumn('lab_orders', 'qr_token_hash')) {
                $table->string('qr_token_hash', 64)->nullable()->unique()->after('qr_token');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lab_orders', function (Blueprint $table) {
            if (Schema::hasColumn('lab_orders', 'qr_token_hash')) {
                $table->dropUnique(['qr_token_hash']);
                $table->dropColumn('qr_token_hash');
            }
            if (Schema::hasColumn('lab_orders', 'qr_token')) {
                $table->dropColumn('qr_token');
            }
        });
    }
};
