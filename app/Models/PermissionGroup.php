<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermissionGroup extends Model
{
    protected $fillable = ['name', 'slug', 'sort_order'];

    public function permissions(): HasMany
    {
        return $this->hasMany(Permission::class, 'permission_group_id')->orderBy('slug');
    }
}
