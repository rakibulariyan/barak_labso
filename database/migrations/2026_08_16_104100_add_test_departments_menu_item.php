<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Find SETTINGS module
        $settingsModule = DB::table('modules')->where('slug', 'settings')->first();

        if ($settingsModule) {
            DB::table('menu_items')->insert([
                'module_id' => $settingsModule->id,
                'label' => 'Test Departments',
                'route_name' => 'test-departments.index',
                'icon' => 'fas fa-network-wired',
                'permission_slug' => 'settings.view',
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('menu_items')
            ->where('route_name', 'test-departments.index')
            ->delete();
    }
};
