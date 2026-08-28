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
            // Delete / remove the standalone Attendance Settings item from sidebar menu
            MenuItem::where('route_name', 'attendance.settings')->delete();

            // Re-order the remaining items under HR & Employees:
            // 1. All Employees (employees.index)
            // 2. Add Employee (employees.create)
            // 3. Attendance (attendance.manage)
            // 4. Leave Policies (leave-policies.index)
            // 5. Leave Requests (leaves.manage)

            MenuItem::where('route_name', 'employees.index')->update(['sort_order' => 1]);
            MenuItem::where('route_name', 'employees.create')->update(['sort_order' => 2]);
            MenuItem::where('route_name', 'attendance.manage')->update(['sort_order' => 3]);
            MenuItem::where('route_name', 'leave-policies.index')->update(['sort_order' => 4]);
            MenuItem::where('route_name', 'leaves.manage')->update(['sort_order' => 5]);
        }
    }

    public function down(): void
    {
        $employeeModule = Module::where('slug', 'employees')->first();

        if ($employeeModule) {
            MenuItem::updateOrCreate(
                ['route_name' => 'attendance.settings'],
                [
                    'module_id' => $employeeModule->id,
                    'label' => 'Attendance Settings',
                    'icon' => 'fas fa-cogs',
                    'permission_slug' => 'employees.attendance.mark',
                    'sort_order' => 4,
                    'is_active' => true,
                ]
            );
        }
    }
};
