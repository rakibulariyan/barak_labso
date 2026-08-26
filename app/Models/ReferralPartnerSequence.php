<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ReferralPartnerSequence extends Model
{
    protected $fillable = ['year', 'month', 'last_value'];

    /**
     * Safely generate the next monthly sequence number (e.g., RF/26/08/001)
     * using centralized PrefixIdService.
     */
    public static function generateNext(): string
    {
        return \App\Services\PrefixIdService::generate('referral_partner');
    }
}
