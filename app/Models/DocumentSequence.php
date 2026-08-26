<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DocumentSequence extends Model
{
    protected $fillable = ['type', 'prefix', 'year', 'last_value'];

    // Safely generate the next sequence number via centralized PrefixIdService
    public static function generateNext(string $type, string $prefix): string
    {
        return \App\Services\PrefixIdService::generate($type);
    }
}
