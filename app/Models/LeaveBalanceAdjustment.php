<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalanceAdjustment extends Model
{
    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'year',
        'previous_balance',
        'adjustment_amount',
        'new_balance',
        'reason',
        'adjusted_by',
    ];

    protected function casts(): array
    {
        return [
            'previous_balance' => 'float',
            'adjustment_amount' => 'float',
            'new_balance' => 'float',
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

    public function adjuster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }
}
