<?php

use App\Models\MenuItem;
use App\Models\Module;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $employeeModule = Module::where('slug', 'employees')->first();

        if ($employeeModule) {
            // 1. Rename 'Attendance Management' label to 'Attendance'
            MenuItem::where('route_name', 'attendance.manage')->update([
                'label' => 'Attendance',
                'sort_order' => 3,
            ]);

            // 2. Add 'Attendance Settings' under Employees module
            MenuItem::updateOrCreate(
                ['route_name' => 'attendance.settings'],
                [
                    'module_id' => $employeeModule->id,
                    'label' => 'Attendance Settings',
                    'icon' => 'fas fa-user-cog',
                    'permission_slug' => 'employees.attendance.manage',
                    'sort_order' => 4,
                    'is_active' => true,
                ]
            );

            // 3. Ensure 'Leave Requests' is sorted after Attendance Settings
            MenuItem::where('route_name', 'leaves.manage')->update([
                'sort_order' => 5,
            ]);
        }
    }

    public function down(): void
    {
        MenuItem::where('route_name', 'attendance.settings')->delete();
    }
};
