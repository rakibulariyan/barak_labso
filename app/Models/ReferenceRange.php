<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferenceRange extends Model
{
    protected $fillable = [
        'test_parameter_id',
        'gender',
        'age_min',
        'age_max',
        'normal_min',
        'normal_max',
        'critical_low',
        'critical_high',
        'text_reference',
    ];

    protected function casts(): array
    {
        return [
            'normal_min' => 'decimal:3',
            'normal_max' => 'decimal:3',
            'critical_low' => 'decimal:3',
            'critical_high' => 'decimal:3',
        ];
    }

    public function parameter(): BelongsTo
    {
        return $this->belongsTo(TestParameter::class, 'test_parameter_id');
    }
}
