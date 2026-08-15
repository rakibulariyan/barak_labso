<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Report extends Model
{
    protected $fillable = [
        'lab_order_id',
        'version',
        'status',
        'file_path',
        'verified_by',
        'verified_at',
        'released_by',
        'released_at',
        'pathologist_comment',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function labOrder(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }
}
