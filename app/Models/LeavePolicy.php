<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeavePolicy extends Model
{
    protected $fillable = [
        'name',
        'description',
        'leave_year',
        'is_pro_rata',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_pro_rata' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rules(): HasMany
    {
        return $this->hasMany(LeavePolicyRule::class);
    }

    public function employeeAssignments(): HasMany
    {
        return $this->hasMany(EmployeeLeavePolicy::class);
    }

    public function currentEmployees(): HasMany
    {
        return $this->hasMany(EmployeeLeavePolicy::class)->where('is_current', true);
    }
}
