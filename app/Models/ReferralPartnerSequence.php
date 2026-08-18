<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ReferralPartnerSequence extends Model
{
    protected $fillable = ['year', 'month', 'last_value'];

    /**
     * Safely generate the next monthly sequence number (e.g., RF/26/08/001)
     * using database row locking to prevent race conditions and duplicate IDs.
     * Sequences reset monthly to 001.
     *
     * @return string
     */
    public static function generateNext(): string
    {
        $tz = config('app.timezone', 'Asia/Kolkata');
        $now = new \DateTime('now', new \DateTimeZone($tz));

        $yearFull = (int) $now->format('Y');
        $yearShort = (int) $now->format('y');
        $month = (int) $now->format('m');

        return DB::transaction(function () use ($yearFull, $yearShort, $month) {
            $sequence = self::where('year', $yearFull)
                ->where('month', $month)
                ->lockForUpdate()
                ->first();

            if (!$sequence) {
                // Initialize sequence checking existing partners for RF/YY/MM/ pattern
                $prefixPattern = sprintf('RF/%02d/%02d/', $yearShort, $month);
                $maxExistingNum = 0;
                $existingIds = DB::table('referral_partners')
                    ->where('partner_id', 'like', $prefixPattern . '%')
                    ->pluck('partner_id');

                foreach ($existingIds as $pid) {
                    $numPart = substr($pid, strlen($prefixPattern));
                    if (is_numeric($numPart)) {
                        $val = (int)$numPart;
                        if ($val > $maxExistingNum) {
                            $maxExistingNum = $val;
                        }
                    }
                }

                $sequence = self::create([
                    'year' => $yearFull,
                    'month' => $month,
                    'last_value' => $maxExistingNum,
                ]);
            }

            $nextValue = $sequence->last_value + 1;

            // Ensure collision safety against manual/imported records
            while (DB::table('referral_partners')->where('partner_id', sprintf('RF/%02d/%02d/%03d', $yearShort, $month, $nextValue))->exists()) {
                $nextValue++;
            }

            $sequence->last_value = $nextValue;
            $sequence->save();

            return sprintf('RF/%02d/%02d/%03d', $yearShort, $month, $nextValue);
        });
    }
}
