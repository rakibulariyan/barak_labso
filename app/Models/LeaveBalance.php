<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalance extends Model
{
    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'year',
        'allocated',
        'accrued',
        'used',
        'pending',
        'adjusted',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'allocated' => 'float',
            'accrued' => 'float',
            'used' => 'float',
            'pending' => 'float',
            'adjusted' => 'float',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    /**
     * Calculated available remaining days: Accrued + Adjusted - Used - Pending
     */
    public function getRemainingAttribute(): float
    {
        $base = ($this->accrued > 0) ? $this->accrued : $this->allocated;
        $rem = ($base + $this->adjusted) - ($this->used + $this->pending);
        return max(0.0, round($rem, 1));
    }
}
