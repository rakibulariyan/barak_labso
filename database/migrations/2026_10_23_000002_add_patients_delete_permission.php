<?php

use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $group = PermissionGroup::where('name', 'Patient Management')->first();
        $groupId = $group ? $group->id : 3;

        $permission = Permission::firstOrCreate(
            ['slug' => 'patients.delete'],
            [
                'name' => 'Delete patient records',
                'permission_group_id' => $groupId,
                'description' => 'Permanently delete patient registration records with no dependent clinical history',
            ]
        );

        // Assign to Admin role
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole && $permission) {
            $adminRole->permissions()->syncWithoutDetaching([$permission->id]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $permission = Permission::where('slug', 'patients.delete')->first();
        if ($permission) {
            $permission->roles()->detach();
            $permission->delete();
        }
    }
};
