<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class TestRequestSequence extends Model
{
    protected $fillable = ['year', 'month', 'last_value'];

    /**
     * Safely generate the next monthly sequence number (e.g., BLS/26/08/00001)
     * using centralized PrefixIdService.
     */
    public static function generateNext(): string
    {
        return \App\Services\PrefixIdService::generate('test_request');
    }
}
