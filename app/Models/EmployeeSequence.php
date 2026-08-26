<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EmployeeSequence extends Model
{
    protected $fillable = ['prefix', 'last_value'];

    /**
     * Safely generate the next sequential Employee ID (e.g. E0001, E0002, ..., E9999, E10000)
     * using centralized PrefixIdService.
     *
     * @return string
     */
    public static function generateNext(): string
    {
        return \App\Services\PrefixIdService::generate('employee');
    }
}
