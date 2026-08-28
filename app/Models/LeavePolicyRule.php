<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeavePolicyRule extends Model
{
    protected $fillable = [
        'leave_policy_id',
        'leave_type_id',
        'annual_entitlement',
        'accrual_method',
        'carry_forward',
        'max_carry_forward',
        'allow_half_day',
        'requires_approval',
    ];

    protected function casts(): array
    {
        return [
            'annual_entitlement' => 'float',
            'carry_forward' => 'boolean',
            'max_carry_forward' => 'float',
            'allow_half_day' => 'boolean',
            'requires_approval' => 'boolean',
        ];
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(LeavePolicy::class, 'leave_policy_id');
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id');
    }
}
