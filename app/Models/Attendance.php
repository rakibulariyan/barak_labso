<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    protected $fillable = [
        'employee_id',
        'date',
        'status_id',
        'check_in',
        'check_in_latitude',
        'check_in_longitude',
        'check_in_accuracy',
        'check_in_ip',
        'check_in_user_agent',
        'check_in_distance_meters',
        'check_in_is_within_radius',
        'check_out',
        'check_out_latitude',
        'check_out_longitude',
        'check_out_accuracy',
        'check_out_ip',
        'check_out_user_agent',
        'check_out_distance_meters',
        'check_out_is_within_radius',
        'work_minutes',
        'source',
        'remarks',
        'marked_by',
        'correction_reason',
        'corrected_by',
        'corrected_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'check_in_is_within_radius' => 'boolean',
            'check_out_is_within_radius' => 'boolean',
            'corrected_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(AttendanceStatus::class, 'status_id');
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class, 'attendance_id')->orderByDesc('created_at');
    }

    public function getFormattedWorkDurationAttribute(): string
    {
        if ($this->work_minutes <= 0) {
            if ($this->check_in && !$this->check_out && $this->date->isToday()) {
                // Running work duration
                $checkInTime = \Carbon\Carbon::parse($this->date->format('Y-m-d') . ' ' . $this->check_in);
                $diff = max(0, now()->diffInMinutes($checkInTime));
                $h = floor($diff / 60);
                $m = $diff % 60;
                return sprintf('%02dh %02dm (Running)', $h, $m);
            }
            return '—';
        }

        $h = floor($this->work_minutes / 60);
        $m = $this->work_minutes % 60;
        return sprintf('%02dh %02dm', $h, $m);
    }
}
