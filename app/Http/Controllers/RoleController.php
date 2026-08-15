<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\PermissionGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public function index()
    {
        $this->authorize('settings.manage');

        $roles = Role::with('permissions')->get();
        $permissionGroups = PermissionGroup::with('permissions')->get();

        return view('roles.index', compact('roles', 'permissionGroups'));
    }

    public function update(Request $request, $id)
    {
        $this->authorize('settings.manage');

        $role = Role::findOrFail($id);

        $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        DB::transaction(function () use ($request, $role) {
            // Sync role permissions in pivot table
            $role->permissions()->sync($request->permissions ?: []);
        });

        // Clear permissions cache if there is any
        // Cache::forget('rbac_gates');

        return redirect()->route('roles.index')->with('success', 'Role permissions updated successfully.');
    }
}
