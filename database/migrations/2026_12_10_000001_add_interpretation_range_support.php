<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reference_ranges', function (Blueprint $table) {
            if (!Schema::hasColumn('reference_ranges', 'min_operator')) {
                $table->string('min_operator', 4)->nullable()->after('normal_min');
            }
            if (!Schema::hasColumn('reference_ranges', 'max_operator')) {
                $table->string('max_operator', 4)->nullable()->after('normal_max');
            }
            if (!Schema::hasColumn('reference_ranges', 'interpretation_label')) {
                $table->string('interpretation_label', 255)->nullable()->after('text_reference');
            }
            if (!Schema::hasColumn('reference_ranges', 'interpretation_flag')) {
                $table->string('interpretation_flag', 30)->nullable()->after('interpretation_label');
            }
            if (!Schema::hasColumn('reference_ranges', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0)->after('interpretation_flag');
            }
        });

        Schema::table('tests', function (Blueprint $table) {
            if (!Schema::hasColumn('tests', 'auto_interpretation_enabled')) {
                $table->boolean('auto_interpretation_enabled')->default(true)->after('allow_custom_text');
            }
        });

        Schema::table('test_parameters', function (Blueprint $table) {
            if (!Schema::hasColumn('test_parameters', 'auto_interpretation_enabled')) {
                $table->boolean('auto_interpretation_enabled')->default(true)->after('allow_custom_text');
            }
        });

        Schema::table('results', function (Blueprint $table) {
            if (!Schema::hasColumn('results', 'interpretation')) {
                $table->string('interpretation', 255)->nullable()->after('normal_range');
            }
            if (!Schema::hasColumn('results', 'interpretation_conflict')) {
                $table->boolean('interpretation_conflict')->default(false)->after('interpretation');
            }
        });
    }

    public function down(): void
    {
        Schema::table('results', function (Blueprint $table) {
            $cols = array_filter(['interpretation', 'interpretation_conflict'], fn ($c) => Schema::hasColumn('results', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('test_parameters', function (Blueprint $table) {
            if (Schema::hasColumn('test_parameters', 'auto_interpretation_enabled')) {
                $table->dropColumn('auto_interpretation_enabled');
            }
        });

        Schema::table('tests', function (Blueprint $table) {
            if (Schema::hasColumn('tests', 'auto_interpretation_enabled')) {
                $table->dropColumn('auto_interpretation_enabled');
            }
        });

        Schema::table('reference_ranges', function (Blueprint $table) {
            $cols = array_filter(
                ['min_operator', 'max_operator', 'interpretation_label', 'interpretation_flag', 'sort_order'],
                fn ($c) => Schema::hasColumn('reference_ranges', $c)
            );
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
