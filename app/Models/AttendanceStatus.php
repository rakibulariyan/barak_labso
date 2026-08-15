<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceStatus extends Model
{
    protected $fillable = ['name', 'code', 'color', 'counts_as_present', 'is_active'];

    protected function casts(): array
    {
        return [
            'counts_as_present' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'status_id');
    }
}
