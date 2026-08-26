<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrefixIdSequence extends Model
{
    protected $fillable = [
        'prefix_id_config_id',
        'period_key',
        'current_number',
    ];

    protected function casts(): array
    {
        return [
            'current_number' => 'integer',
        ];
    }

    public function config(): BelongsTo
    {
        return $this->belongsTo(PrefixIdConfig::class, 'prefix_id_config_id');
    }
}
