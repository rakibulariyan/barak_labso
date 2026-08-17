<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add columns to tests table
        Schema::table('tests', function (Blueprint $table) {
            $table->string('test_type', 30)->default('single')->after('test_name');
            $table->string('result_type', 50)->nullable()->after('test_type');
            $table->string('unit', 50)->nullable()->after('result_type');
        });

        // 2. Add parameter_test_id column to test_parameters table
        Schema::table('test_parameters', function (Blueprint $table) {
            $table->foreignId('parameter_test_id')->nullable()->after('test_id')->constrained('tests')->nullOnDelete();
        });

        // 3. Add test_id and modify test_parameter_id on reference_ranges table
        Schema::table('reference_ranges', function (Blueprint $table) {
            $table->foreignId('test_id')->nullable()->after('id')->constrained('tests')->nullOnDelete();
            $table->unsignedBigInteger('test_parameter_id')->nullable()->change();
        });

        // 4. Data Migration & Cleanup: Convert existing tests with exactly 1 parameter to Single Tests
        $singleTests = DB::table('tests')
            ->select('tests.id', 'test_parameters.id as param_id', 'test_parameters.result_type', 'test_parameters.unit')
            ->join('test_parameters', 'tests.id', '=', 'test_parameters.test_id')
            ->whereIn('tests.id', function ($query) {
                $query->select('test_id')
                      ->from('test_parameters')
                      ->groupBy('test_id')
                      ->havingRaw('COUNT(*) = 1');
            })
            ->get();

        foreach ($singleTests as $st) {
            // Update tests table
            DB::table('tests')->where('id', $st->id)->update([
                'test_type' => 'single',
                'result_type' => $st->result_type,
                'unit' => $st->unit,
            ]);

            // Update reference_ranges table
            DB::table('reference_ranges')
                ->where('test_parameter_id', $st->param_id)
                ->update([
                    'test_id' => $st->id,
                    'test_parameter_id' => null,
                ]);

            // Delete the single fake parameter
            DB::table('test_parameters')->where('id', $st->param_id)->delete();
        }

        // 5. Convert existing tests with multiple parameters to Parameterized Tests
        DB::table('tests')
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                      ->from('test_parameters')
                      ->whereColumn('test_parameters.test_id', 'tests.id');
            })
            ->update(['test_type' => 'parameterized']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reference_ranges', function (Blueprint $table) {
            $table->dropForeign(['test_id']);
            $table->dropColumn('test_id');
            $table->unsignedBigInteger('test_parameter_id')->nullable(false)->change();
        });

        Schema::table('test_parameters', function (Blueprint $table) {
            $table->dropForeign(['parameter_test_id']);
            $table->dropColumn('parameter_test_id');
        });

        Schema::table('tests', function (Blueprint $table) {
            $table->dropColumn(['test_type', 'result_type', 'unit']);
        });
    }
};
