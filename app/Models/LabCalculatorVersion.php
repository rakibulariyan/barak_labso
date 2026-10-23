<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabCalculatorVersion extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'calculator_id',
        'version',
        'formula_expression',
        'display_expression',
        'decimal_precision',
        'rounding_mode',
        'calculation_priority',
        'change_summary',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'decimal_precision' => 'integer',
            'calculation_priority' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function calculator(): BelongsTo
    {
        return $this->belongsTo(LabCalculator::class, 'calculator_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
