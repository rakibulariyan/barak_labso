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
        Schema::table('patients', function (Blueprint $table) {
            $table->string('blood_group')->nullable()->after('email');
            $table->string('emergency_contact')->nullable()->after('blood_group');
        });

        // Update database-driven menu items
        \App\Models\MenuItem::where('route_name', 'patients.create')->delete();
        \App\Models\MenuItem::where('route_name', 'orders.create')->update([
            'label' => 'New Registration',
            'route_name' => 'registration.create'
        ]);
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn(['blood_group', 'emergency_contact']);
        });

        // Revert database-driven menu items
        $patientsModule = \App\Models\Module::where('slug', 'patients')->first();
        if ($patientsModule) {
            \App\Models\MenuItem::create([
                'module_id' => $patientsModule->id,
                'label' => 'Register Patient',
                'route_name' => 'patients.create',
                'icon' => 'fas fa-user-plus',
                'permission_slug' => 'patients.create',
                'sort_order' => 1
            ]);
        }

        \App\Models\MenuItem::where('route_name', 'registration.create')->update([
            'label' => 'New Lab Order',
            'route_name' => 'orders.create'
        ]);
    }
};
