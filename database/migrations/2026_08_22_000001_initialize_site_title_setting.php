<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Safely initializes site_title and branding configuration keys without modifying existing records.
     */
    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            // Only set site_title if not already present
            if (!Setting::where('key', 'site_title')->exists()) {
                $existingLabName = Setting::get('lab_name', 'Barak Pathology Lab');
                Setting::create([
                    'key' => 'site_title',
                    'value' => $existingLabName,
                    'group' => 'general',
                    'type' => 'text',
                    'description' => 'Web application and portal title for branding'
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-destructive down: preserve records
    }
};
