<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrefixIdConfig extends Model
{
    protected $fillable = [
        'entity_key',
        'display_name',
        'prefix',
        'format',
        'padding',
        'reset_period',
        'starting_number',
        'is_active',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'padding' => 'integer',
            'starting_number' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function sequences(): HasMany
    {
        return $this->hasMany(PrefixIdSequence::class, 'prefix_id_config_id');
    }
}
