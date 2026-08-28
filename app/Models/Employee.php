<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'department_id',
        'designation_id',
        'reporting_manager_id',
        'full_name',
        'photo',
        'gender',
        'dob',
        'mobile',
        'address',
        'city',
        'state',
        'pincode',
        'emergency_contact_name',
        'emergency_contact_mobile',
        'joining_date',
        'employment_type',
    ];

    protected function casts(): array
    {
        return [
            'dob' => 'date',
            'joining_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reporting_manager_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(Employee::class, 'reporting_manager_id');
    }

    public function salaryRecords(): HasMany
    {
        return $this->hasMany(SalaryRecord::class)->orderByDesc('effective_from');
    }

    public function currentSalary(): HasOne
    {
        return $this->hasOne(SalaryRecord::class)->where('is_current', true);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function leaveApplications(): HasMany
    {
        return $this->hasMany(LeaveApplication::class);
    }

    public function leavePolicies(): HasMany
    {
        return $this->hasMany(EmployeeLeavePolicy::class)->orderByDesc('effective_from');
    }

    public function currentLeavePolicy(): HasOne
    {
        return $this->hasOne(EmployeeLeavePolicy::class)->where('is_current', true);
    }

    public function idCards(): HasMany
    {
        return $this->hasMany(EmployeeIdCard::class)->orderByDesc('version');
    }

    public function activeIdCard(): HasOne
    {
        return $this->hasOne(EmployeeIdCard::class)->where('status', 'active');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }
}
