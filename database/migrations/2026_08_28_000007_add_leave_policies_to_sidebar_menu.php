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
            // Add 'Leave Policies' menu item under Employees
            MenuItem::updateOrCreate(
                ['route_name' => 'leave-policies.index'],
                [
                    'module_id' => $employeeModule->id,
                    'label' => 'Leave Policies',
                    'icon' => 'fas fa-book-reader',
                    'permission_slug' => 'employees.leave.approve',
                    'sort_order' => 5,
                    'is_active' => true,
                ]
            );

            // Re-order 'Leave Requests' to sort order 6
            MenuItem::where('route_name', 'leaves.manage')->update([
                'sort_order' => 6,
            ]);
        }
    }

    public function down(): void
    {
        MenuItem::where('route_name', 'leave-policies.index')->delete();
    }
};
