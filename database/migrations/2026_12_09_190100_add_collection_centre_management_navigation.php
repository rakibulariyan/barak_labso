<?php

use App\Models\MenuItem;
use App\Models\Module;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $group = PermissionGroup::firstOrCreate(['slug' => 'collection_centres'], ['name' => 'Collection Centres']);
        foreach ([
            'collection_centres.view' => 'View collection centres',
            'collection_centres.manage' => 'Manage collection centres and users',
        ] as $slug => $name) {
            Permission::firstOrCreate(['slug' => $slug], ['name' => $name, 'permission_group_id' => $group->id]);
        }
        if ($admin = Role::where('slug', 'admin')->first()) {
            $admin->permissions()->syncWithoutDetaching(Permission::whereIn('slug', ['collection_centres.view', 'collection_centres.manage'])->pluck('id'));
        }

        $module = Module::updateOrCreate(['slug' => 'collection_centres'], ['name' => 'Collection Centres', 'icon' => 'fas fa-map-marker-alt', 'sort_order' => 6, 'is_active' => true]);
        MenuItem::updateOrCreate(['route_name' => 'collection-centres.dashboard'], ['module_id' => $module->id, 'label' => 'CC Dashboard', 'icon' => 'fas fa-tachometer-alt', 'permission_slug' => 'collection_centres.view', 'sort_order' => 1, 'is_active' => true]);
        MenuItem::updateOrCreate(['route_name' => 'collection-centres.index'], ['module_id' => $module->id, 'label' => 'Manage Centres', 'icon' => 'fas fa-clinic-medical', 'permission_slug' => 'collection_centres.manage', 'sort_order' => 2, 'is_active' => true]);

        $usersModule = Module::where('slug', 'users_access')->first() ?: Module::where('name', 'Users & Access')->first();
        if ($usersModule) {
            MenuItem::updateOrCreate(['route_name' => 'collection-centres.users.index'], ['module_id' => $usersModule->id, 'label' => 'CC Users', 'icon' => 'fas fa-user-friends', 'permission_slug' => 'collection_centres.manage', 'sort_order' => 50, 'is_active' => true]);
        }
    }
    public function down(): void
    {
        MenuItem::whereIn('route_name', ['collection-centres.dashboard', 'collection-centres.index', 'collection-centres.users.index'])->delete();
        Module::where('slug', 'collection_centres')->delete();
    }
};
