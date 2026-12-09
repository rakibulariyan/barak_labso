<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'employee_id',
        'name',
        'email',
        'collection_centre_id',
        'account_type',
        'mobile',
        'password',
        'status',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Role relationship
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles');
    }

    // Employee HR profile relationship
    public function employee(): HasOne
    {
        return $table = $this->hasOne(Employee::class);
    }

    public function collectionCentre(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CollectionCentre::class);
    }

    public function isCollectionCentreUser(): bool
    {
        return $this->account_type === 'collection_centre';
    }

    /** @var array<string>|null */
    protected ?array $cachedRoleSlugs = null;

    /** @var array<string>|null */
    protected ?array $cachedPermissionSlugs = null;

    /**
     * Clear in-memory RBAC caches on this User instance.
     */
    public function flushRbacCache(): void
    {
        $this->cachedRoleSlugs = null;
        $this->cachedPermissionSlugs = null;
        $this->unsetRelation('roles');
    }

    /**
     * Get memoized role slugs for this user.
     *
     * @return array<string>
     */
    protected function getCachedRoleSlugs(): array
    {
        if ($this->cachedRoleSlugs === null) {
            $this->loadMissing('roles');
            $this->cachedRoleSlugs = $this->roles->pluck('slug')->filter()->values()->all();
        }

        return $this->cachedRoleSlugs;
    }

    // Check if user has a specific permission
    public function hasPermission(string $permissionSlug): bool
    {
        // Active/system check
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->isCollectionCentreUser()) {
            // CC access is account-type based, deliberately not role-configurable.
            if (in_array($permissionSlug, ['reports.verify', 'reports.release', 'results.enter', 'results.edit', 'results.submit'], true)) {
                return false;
            }
            foreach (['dashboard.view', 'portal.view'] as $exact) {
                if ($permissionSlug === $exact) {
                    return true;
                }
            }
            foreach (['patients.', 'orders.', 'billing.', 'reports.'] as $prefix) {
                if (str_starts_with($permissionSlug, $prefix)) {
                    return true;
                }
            }
            return false;
        }

        if ($this->hasRole('admin')) {
            return true;
        }

        if ($this->cachedPermissionSlugs === null) {
            $this->loadMissing('roles.permissions');
            $slugs = [];
            foreach ($this->roles as $role) {
                foreach ($role->permissions as $permission) {
                    $slugs[$permission->slug] = true;
                }
            }
            $this->cachedPermissionSlugs = array_keys($slugs);
        }

        return in_array($permissionSlug, $this->cachedPermissionSlugs, true);
    }

    // Check if user has any of these permissions
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }
        return false;
    }

    // Check if user has a role
    public function hasRole(string $roleSlug): bool
    {
        return in_array($roleSlug, $this->getCachedRoleSlugs(), true);
    }
}
