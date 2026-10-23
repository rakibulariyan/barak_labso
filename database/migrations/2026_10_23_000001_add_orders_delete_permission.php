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

        $group = PermissionGroup::where('name', 'Lab Orders')->first();
        $groupId = $group ? $group->id : 4;

        $permission = Permission::firstOrCreate(
            ['slug' => 'orders.delete'],
            [
                'name' => 'Delete test request registrations',
                'permission_group_id' => $groupId,
                'description' => 'Permanently delete unfinalized test requests and associated draft records',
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

        $permission = Permission::where('slug', 'orders.delete')->first();
        if ($permission) {
            $permission->roles()->detach();
            $permission->delete();
        }
    }
};
