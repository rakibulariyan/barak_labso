<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $mojibakeResults = DB::table('results')
            ->where('normal_range', 'LIKE', '%â%')
            ->get();

        foreach ($mojibakeResults as $res) {
            $val = $res->normal_range;
            if (str_contains($val, 'â€“') || str_contains($val, "\xC3\xA2\xE2\x82\xAC\xE2\x80\x9C")) {
                $cleaned = @mb_convert_encoding($val, 'Windows-1252', 'UTF-8');
                if (!$cleaned || !mb_check_encoding($cleaned, 'UTF-8')) {
                    $cleaned = str_replace(['â€“', "\xC3\xA2\xE2\x82\xAC\xE2\x80\x9C"], '–', $val);
                }
                DB::table('results')->where('id', $res->id)->update(['normal_range' => $cleaned]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Safe data normalization, irreversible
    }
};
