<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Update menu items to reflect "Test Requests" terminology in the sidebar
        DB::table('menu_items')
            ->where('label', 'New Lab Order')
            ->update(['label' => 'New Test Request']);

        DB::table('menu_items')
            ->where('label', 'Order List')
            ->update(['label' => 'Test Requests List']);
    }

    public function down(): void
    {
        DB::table('menu_items')
            ->where('label', 'New Test Request')
            ->update(['label' => 'New Lab Order']);

        DB::table('menu_items')
            ->where('label', 'Test Requests List')
            ->update(['label' => 'Order List']);
    }
};
