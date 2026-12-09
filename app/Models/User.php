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
                if ($permissionSlug === $exact) return true;
            }
            foreach (['patients.', 'orders.', 'billing.', 'reports.'] as $prefix) {
                if (str_starts_with($permissionSlug, $prefix)) return true;
            }
            return false;
        }

        // Cache-friendly checking (can be optimised later)
        foreach ($this->roles as $role) {
            foreach ($role->permissions as $permission) {
                if ($permission->slug === $permissionSlug) {
                    return true;
                }
            }
        }

        return false;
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
        return $this->roles()->where('slug', $roleSlug)->exists();
    }
}
