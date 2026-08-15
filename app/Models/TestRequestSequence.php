<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class TestRequestSequence extends Model
{
    protected $fillable = ['year', 'month', 'last_value'];

    /**
     * Safely generate the next monthly sequence number (e.g., BLS/26/08/00001)
     * using database locking to prevent duplicates under concurrency.
     */
    public static function generateNext(): string
    {
        // Resolve target timezone from config
        $tz = config('app.timezone', 'Asia/Kolkata');
        $now = new \DateTime('now', new \DateTimeZone($tz));
        
        $yearFull = (int)$now->format('Y');
        $yearShort = (int)$now->format('y');
        $month = (int)$now->format('m');

        return DB::transaction(function () use ($yearFull, $yearShort, $month) {
            $sequence = self::where('year', $yearFull)
                ->where('month', $month)
                ->lockForUpdate()
                ->first();

            if (!$sequence) {
                $sequence = self::create([
                    'year' => $yearFull,
                    'month' => $month,
                    'last_value' => 0
                ]);
            }

            $nextValue = $sequence->last_value + 1;
            $sequence->last_value = $nextValue;
            $sequence->save();

            return sprintf('BLS/%02d/%02d/%05d', $yearShort, $month, $nextValue);
        });
    }
}
