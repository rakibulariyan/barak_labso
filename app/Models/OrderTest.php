<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderTest extends Model
{
    protected $fillable = ['lab_order_id', 'test_id', 'price', 'result_status', 'comments'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    public function labOrder(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class);
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }
}
