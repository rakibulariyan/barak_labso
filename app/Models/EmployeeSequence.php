<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EmployeeSequence extends Model
{
    protected $fillable = ['prefix', 'last_value'];

    /**
     * Safely generate the next sequential Employee ID (e.g. E0001, E0002, ..., E9999, E10000)
     * using database row locking to prevent race conditions and duplicate IDs.
     *
     * @return string
     */
    public static function generateNext(): string
    {
        return DB::transaction(function () {
            $sequence = self::lockForUpdate()->first();

            if (!$sequence) {
                // Determine current highest existing sequential number from database if any E-formatted users exist
                $maxNum = 0;
                $existingEids = DB::table('users')->pluck('employee_id');
                foreach ($existingEids as $eid) {
                    if (preg_match('/^E(\d+)$/i', $eid, $matches)) {
                        $val = (int)$matches[1];
                        if ($val > $maxNum) {
                            $maxNum = $val;
                        }
                    }
                }

                $sequence = self::create([
                    'prefix' => 'E',
                    'last_value' => $maxNum,
                ]);
            }

            $nextValue = $sequence->last_value + 1;

            // Ensure uniqueness and guard against any manual/imported collisions
            while (DB::table('users')->where('employee_id', sprintf('E%04d', $nextValue))->exists()) {
                $nextValue++;
            }

            $sequence->last_value = $nextValue;
            $sequence->save();

            return sprintf('E%04d', $nextValue);
        });
    }
}
