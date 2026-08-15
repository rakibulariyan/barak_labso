<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultVersion extends Model
{
    protected $fillable = ['result_id', 'old_value', 'new_value', 'correction_reason', 'corrected_by'];

    public function result(): BelongsTo
    {
        return $this->belongsTo(Result::class);
    }

    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }
}
