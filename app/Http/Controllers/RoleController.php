<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    /**
     * Display all roles, their assigned user counts, and permission statistics.
     */
    public function index()
    {
        $this->authorize('roles.view');

        $roles = Role::withCount(['users', 'permissions'])
            ->orderBy('id')
            ->get();

        $totalPermissions = Permission::count();
        $permissionGroups = PermissionGroup::with('permissions')->orderBy('id')->get();

        return view('roles.index', compact('roles', 'totalPermissions', 'permissionGroups'));
    }

    /**
     * Create a new custom role with optional initial permissions.
     */
    public function store(Request $request)
    {
        $this->authorize('roles.create');

        $request->validate([
            'name' => 'required|string|max:100|unique:roles,name',
            'slug' => 'nullable|string|max:100|unique:roles,slug|regex:/^[a-z0-9_\-]+$/',
            'description' => 'nullable|string|max:500',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ], [
            'slug.regex' => 'The slug may only contain lowercase alphanumeric characters, dashes, and underscores.',
        ]);

        if ($request->filled('permissions') && !auth()->user()?->hasRole('admin')) {
            $hasRoleMgmtPerms = Permission::whereIn('id', $request->permissions)
                ->where('slug', 'like', 'roles.%')
                ->exists();
            if ($hasRoleMgmtPerms) {
                abort(403, 'Only administrators can assign role management permissions.');
            }
        }

        $slug = $request->filled('slug')
            ? Str::slug($request->slug, '_')
            : Str::slug($request->name, '_');

        // Ensure unique slug
        if (Role::where('slug', $slug)->exists()) {
            return redirect()->back()->withInput()->withErrors(['slug' => 'The generated or entered slug already exists.']);
        }

        $role = DB::transaction(function () use ($request, $slug) {
            $newRole = Role::create([
                'name' => trim($request->name),
                'slug' => $slug,
                'description' => $request->description,
                'is_system' => false,
            ]);

            if ($request->filled('permissions')) {
                $newRole->permissions()->sync($request->permissions);
            }

            return $newRole;
        });

        // Audit Trail Logging
        if (function_exists('activity')) {
            activity('roles')
                ->performedOn($role)
                ->causedBy(auth()->user())
                ->withProperties([
                    'role_name' => $role->name,
                    'role_slug' => $role->slug,
                    'permissions_count' => count($request->permissions ?: []),
                    'permissions' => Permission::whereIn('id', $request->permissions ?: [])->pluck('slug')->toArray(),
                ])
                ->log("Created custom role: {$role->name} ({$role->slug})");
        }

        return redirect()->route('roles.index')->with('success', "Role '{$role->name}' created successfully.");
    }

    /**
     * Edit a specific role and manage its granular permissions.
     */
    public function edit($id)
    {
        $this->authorize('roles.edit');

        $role = Role::with('permissions')->findOrFail($id);

        if ($role->slug === 'admin' && !auth()->user()?->hasRole('admin')) {
            abort(403, 'Only administrators can modify the Administrator role.');
        }

        if ($request->filled('permissions') && !auth()->user()?->hasRole('admin')) {
            $hasRoleMgmtPerms = Permission::whereIn('id', $request->permissions)
                ->where('slug', 'like', 'roles.%')
                ->exists();
            if ($hasRoleMgmtPerms) {
                abort(403, 'Only administrators can assign role management permissions.');
            }
        }
        $permissionGroups = PermissionGroup::with('permissions')->orderBy('id')->get();
        $totalPermissions = Permission::count();
        $rolePermissionIds = $role->permissions->pluck('id')->toArray();

        return view('roles.edit', compact('role', 'permissionGroups', 'totalPermissions', 'rolePermissionIds'));
    }

    /**
     * Update role details and sync permissions.
     */
    public function update(Request $request, $id)
    {
        $this->authorize('roles.edit');

        $role = Role::with('permissions')->findOrFail($id);

        if ($role->slug === 'admin' && !auth()->user()?->hasRole('admin')) {
            abort(403, 'Only administrators can modify the Administrator role.');
        }

        if ($request->filled('permissions') && !auth()->user()?->hasRole('admin')) {
            $hasRoleMgmtPerms = Permission::whereIn('id', $request->permissions)
                ->where('slug', 'like', 'roles.%')
                ->exists();
            if ($hasRoleMgmtPerms) {
                abort(403, 'Only administrators can assign role management permissions.');
            }
        }

        $rules = [
            'name' => 'required|string|max:100|unique:roles,name,' . $role->id,
            'description' => 'nullable|string|max:500',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ];

        // Custom roles allow slug modifications
        if (!$role->is_system && $role->slug !== 'admin') {
            $rules['slug'] = 'required|string|max:100|regex:/^[a-z0-9_\-]+$/|unique:roles,slug,' . $role->id;
        }

        $request->validate($rules);

        $oldAttributes = $role->only(['name', 'slug', 'description']);
        $oldPermIds = $role->permissions->pluck('id')->toArray();
        $newPermIds = array_map('intval', $request->permissions ?: []);

        $addedPermIds = array_values(array_diff($newPermIds, $oldPermIds));
        $removedPermIds = array_values(array_diff($oldPermIds, $newPermIds));

        DB::transaction(function () use ($request, $role, $newPermIds) {
            $updateData = [
                'name' => trim($request->name),
                'description' => $request->description,
            ];

            if (!$role->is_system && $role->slug !== 'admin' && $request->filled('slug')) {
                $updateData['slug'] = Str::slug($request->slug, '_');
            }

            $role->update($updateData);
            if ($role->slug !== 'admin') {
                $role->permissions()->sync($newPermIds);
            }
        });

        // Audit Trail Logging
        if (function_exists('activity')) {
            $addedSlugs = Permission::whereIn('id', $addedPermIds)->pluck('slug')->toArray();
            $removedSlugs = Permission::whereIn('id', $removedPermIds)->pluck('slug')->toArray();

            $summaryDesc = "{$role->name} role permissions updated: " . count($addedSlugs) . " permission(s) added, " . count($removedSlugs) . " permission(s) removed.";

            activity('roles')
                ->performedOn($role)
                ->causedBy(auth()->user())
                ->withProperties([
                    'old_attributes' => $oldAttributes,
                    'new_attributes' => $role->only(['name', 'slug', 'description']),
                    'permissions_added' => $addedSlugs,
                    'permissions_removed' => $removedSlugs,
                    'total_assigned' => count($newPermIds),
                ])
                ->log($summaryDesc);
        }

        return redirect()->route('roles.index')->with('success', "Role '{$role->name}' permissions updated successfully.");
    }

    /**
     * Delete a custom role. System protected roles and roles with users cannot be deleted.
     */
    public function destroy($id)
    {
        $this->authorize('roles.delete');

        $role = Role::withCount('users')->findOrFail($id);

        if ($role->is_system || $role->slug === 'admin') {
            return redirect()->route('roles.index')->with('error', "System role '{$role->name}' is protected and cannot be deleted.");
        }

        if ($role->users_count > 0) {
            return redirect()->route('roles.index')->with('error', "Cannot delete role '{$role->name}' because it is currently assigned to {$role->users_count} user(s). Reassign them first.");
        }

        $roleName = $role->name;
        $roleSlug = $role->slug;

        DB::transaction(function () use ($role) {
            $role->permissions()->detach();
            $role->delete();
        });

        if (function_exists('activity')) {
            activity('roles')
                ->causedBy(auth()->user())
                ->withProperties(['role_name' => $roleName, 'role_slug' => $roleSlug])
                ->log("Deleted custom role: {$roleName} ({$roleSlug})");
        }

        return redirect()->route('roles.index')->with('success', "Custom role '{$roleName}' deleted successfully.");
    }

    /**
     * Interactive full Role-Permission Matrix across all configurable roles.
     */
    public function matrix()
    {
        $this->authorize('roles.view');

        $roles = Role::with('permissions')->orderBy('id')->get();
        $permissionGroups = PermissionGroup::with('permissions')->orderBy('id')->get();
        $totalPermissions = Permission::count();

        return view('roles.matrix', compact('roles', 'permissionGroups', 'totalPermissions'));
    }

    /**
     * Batch save the Role-Permission matrix across roles with safety diff calculation.
     */
    public function updateMatrix(Request $request)
    {
        $this->authorize('roles.edit');

        $matrixInput = $request->input('matrix', []);
        $roles = Role::with('permissions')->get();
        $auditChanges = [];

        DB::transaction(function () use ($matrixInput, $roles, &$auditChanges) {
            foreach ($roles as $role) {
                // Admin super role keeps all permissions or is untouched
                if ($role->slug === 'admin') {
                    continue;
                }

                $oldPermIds = $role->permissions->pluck('id')->toArray();
                $newPermIds = isset($matrixInput[$role->id]) ? array_map('intval', array_keys($matrixInput[$role->id])) : [];

                $added = array_values(array_diff($newPermIds, $oldPermIds));
                $removed = array_values(array_diff($oldPermIds, $newPermIds));

                if (!empty($added) || !empty($removed)) {
                    $role->permissions()->sync($newPermIds);

                    $auditChanges[] = [
                        'role' => $role->name,
                        'added_count' => count($added),
                        'removed_count' => count($removed),
                    ];
                }
            }
        });

        if (function_exists('activity') && !empty($auditChanges)) {
            activity('roles')
                ->causedBy(auth()->user())
                ->withProperties(['matrix_updates' => $auditChanges])
                ->log("Updated Role-Permission Matrix (" . count($auditChanges) . " roles modified)");
        }

        return redirect()->route('roles.matrix')->with('success', 'Role-Permission Matrix updated successfully.');
    }
}
