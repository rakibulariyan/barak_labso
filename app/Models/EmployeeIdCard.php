<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeIdCard extends Model
{
    protected $fillable = [
        'employee_id',
        'card_number',
        'issue_date',
        'expiry_date',
        'version',
        'status',
        'verification_token',
        'created_by',
        'replaced_at',
        'revoked_at',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'expiry_date' => 'date',
            'version' => 'integer',
            'replaced_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && ($this->expiry_date === null || $this->expiry_date->isFuture());
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'active' => 'badge-success',
            'expired' => 'badge-warning',
            'replaced' => 'badge-secondary',
            'revoked' => 'badge-danger',
            default => 'badge-secondary',
        };
    }
}
