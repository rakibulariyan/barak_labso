<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportSection extends Model
{
    protected $fillable = [
        'test_id',
        'name',
        'code',
        'display_order',
        'status',
    ];

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class);
    }

    public function parameters(): HasMany
    {
        return $this->hasMany(TestParameter::class, 'report_section_id')->orderBy('sort_order');
    }
}
