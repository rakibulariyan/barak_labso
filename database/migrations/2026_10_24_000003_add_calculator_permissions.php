<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $group = PermissionGroup::firstOrCreate(
            ['slug' => 'calculators'],
            ['name' => 'Laboratory Calculators', 'sort_order' => 15]
        );

        $permissions = [
            'calculators.view' => 'View configured calculators and dependency graph',
            'calculators.create' => 'Create new dynamic test calculators',
            'calculators.edit' => 'Edit formulas, rounding rules and calculation priority',
            'calculators.test' => 'Test formulas with simulation values',
            'calculators.activate' => 'Activate or deactivate laboratory calculators',
            'calculators.history' => 'View formula version history and audit logs',
        ];

        $createdPermIds = [];
        foreach ($permissions as $slug => $name) {
            $perm = Permission::firstOrCreate(
                ['slug' => $slug],
                ['permission_group_id' => $group->id, 'name' => $name]
            );
            $createdPermIds[] = $perm->id;
        }

        // Assign to Admin role
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $adminRole->permissions()->syncWithoutDetaching($createdPermIds);
        }

        // Assign viewing & testing to Pathologist and Technician
        $pathologistRole = Role::where('slug', 'pathologist')->first();
        if ($pathologistRole) {
            $pathologistRole->permissions()->syncWithoutDetaching($createdPermIds);
        }

        $technicianRole = Role::where('slug', 'technician')->first();
        if ($technicianRole) {
            $techPerms = Permission::whereIn('slug', ['calculators.view', 'calculators.test'])->pluck('id');
            $technicianRole->permissions()->syncWithoutDetaching($techPerms);
        }
    }

    public function down(): void
    {
        $slugs = [
            'calculators.view',
            'calculators.create',
            'calculators.edit',
            'calculators.test',
            'calculators.activate',
            'calculators.history',
        ];

        Permission::whereIn('slug', $slugs)->delete();
        PermissionGroup::where('slug', 'calculators')->delete();
    }
};
