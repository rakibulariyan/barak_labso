<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatrixColumn extends Model
{
    protected $fillable = [
        'test_id',
        'header_name',
        'display_order',
        'status',
    ];

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class);
    }
}
