<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceCorrection extends Model
{
    protected $fillable = [
        'attendance_id',
        'employee_id',
        'date',
        'changed_by',
        'old_status_id',
        'new_status_id',
        'old_check_in',
        'new_check_in',
        'old_check_out',
        'new_check_out',
        'old_work_minutes',
        'new_work_minutes',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function modifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function oldStatus(): BelongsTo
    {
        return $this->belongsTo(AttendanceStatus::class, 'old_status_id');
    }

    public function newStatus(): BelongsTo
    {
        return $this->belongsTo(AttendanceStatus::class, 'new_status_id');
    }
}
