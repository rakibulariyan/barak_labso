<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_batches', function (Blueprint $table) {
            $table->date('expiry_date')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Keep nullable to avoid truncating existing records without expiry dates.
    }
};
