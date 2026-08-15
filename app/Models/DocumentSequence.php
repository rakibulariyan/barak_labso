<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DocumentSequence extends Model
{
    protected $fillable = ['type', 'prefix', 'year', 'last_value'];

    // Safely generate the next sequence number (e.g., PAT-2026-000001)
    public static function generateNext(string $type, string $prefix): string
    {
        $year = date('Y');
        
        return DB::transaction(function () use ($type, $prefix, $year) {
            $sequence = self::where('type', $type)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (!$sequence) {
                $sequence = self::create([
                    'type' => $type,
                    'prefix' => $prefix,
                    'year' => $year,
                    'last_value' => 0
                ]);
            }

            $nextValue = $sequence->last_value + 1;
            $sequence->last_value = $nextValue;
            $sequence->save();

            return sprintf('%s-%d-%06d', $prefix, $year, $nextValue);
        });
    }
}
