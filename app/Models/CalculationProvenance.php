<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalculationProvenance extends Model
{
    protected $fillable = [
        'result_id',
        'calculator_id',
        'calculator_version',
        'formula_snapshot',
        'input_snapshots',
        'calculated_value',
        'status',
        'error_message',
        'executed_by',
        'executed_at',
    ];

    protected function casts(): array
    {
        return [
            'input_snapshots' => 'array',
            'calculator_version' => 'integer',
            'executed_at' => 'datetime',
        ];
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(Result::class, 'result_id');
    }

    public function calculator(): BelongsTo
    {
        return $this->belongsTo(LabCalculator::class, 'calculator_id');
    }

    public function executedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }
}
