<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabCalculatorSource extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'calculator_id',
        'source_parameter_id',
        'parameter_token',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function calculator(): BelongsTo
    {
        return $this->belongsTo(LabCalculator::class, 'calculator_id');
    }

    public function sourceParameter(): BelongsTo
    {
        return $this->belongsTo(TestParameter::class, 'source_parameter_id');
    }
}
