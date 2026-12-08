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

        $group = PermissionGroup::where('name', 'like', '%Report%')->first()
            ?? PermissionGroup::first();

        $permission = Permission::firstOrCreate(
            ['slug' => 'reports.share'],
            [
                'name' => 'Share released pathology reports',
                'permission_group_id' => $group ? $group->id : 1,
                'description' => 'Share verified and released pathology reports via WhatsApp or Email and manage share links',
            ]
        );

        $roles = Role::whereIn('slug', ['admin', 'pathologist', 'receptionist'])->get();
        foreach ($roles as $role) {
            $role->permissions()->syncWithoutDetaching([$permission->id]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('permissions')) {
            return;
        }

        $permission = Permission::where('slug', 'reports.share')->first();
        if ($permission) {
            $permission->roles()->detach();
            $permission->delete();
        }
    }
};
