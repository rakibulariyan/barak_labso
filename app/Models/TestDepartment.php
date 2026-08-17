<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TestDepartment extends Model
{
    protected $table = 'test_departments';

    protected $fillable = ['name', 'code', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function tests(): HasMany
    {
        return $this->hasMany(Test::class, 'test_department_id');
    }
}
