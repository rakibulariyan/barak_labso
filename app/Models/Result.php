<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Result extends Model
{
    protected $fillable = [
        'order_test_id',
        'test_parameter_id',
        'value',
        'unit',
        'flag',
        'normal_range',
        'comment',
        'entered_by',
        'entered_at',
    ];

    protected function casts(): array
    {
        return [
            'entered_at' => 'datetime',
        ];
    }

    public function orderTest(): BelongsTo
    {
        return $this->belongsTo(OrderTest::class);
    }

    public function parameter(): BelongsTo
    {
        return $this->belongsTo(TestParameter::class, 'test_parameter_id');
    }

    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ResultVersion::class)->orderByDesc('created_at');
    }
}
