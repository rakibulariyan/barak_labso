<?php

namespace Database\Seeders;

use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\TestPrice;
use App\Models\ReportSection;
use App\Models\TestParameter;
use App\Models\MatrixColumn;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WidalTestSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // Find or create Microbiology / Serology department
            $dept = TestDepartment::firstOrCreate(
                ['name' => 'Microbiology'],
                ['is_active' => true]
            );

            // Create or update the Widal Test
            $test = Test::updateOrCreate(
                ['test_code' => 'WIDAL-SM'],
                [
                    'test_name'          => 'Widal Test',
                    'test_type'          => 'parameterized',
                    'report_type'        => 'matrix',
                    'test_department_id' => $dept->id,
                    'result_type'        => null,
                    'unit'               => null,
                    'sample_type'        => 'Serum',
                    'tat_hours'          => 2,
                    'price'              => 100,
                    'is_active'          => true,
                ]
            );

            // Seed an initial price if not exists
            if ($test->prices()->count() === 0) {
                TestPrice::create([
                    'test_id'        => $test->id,
                    'price'          => 100,
                    'effective_from' => now()->toDateString(),
                    'is_current'     => true,
                ]);
            }

            // Create report section
            $section = ReportSection::updateOrCreate(
                ['test_id' => $test->id, 'code' => 'WIDAL_SLIDE_AGGLUTINATION'],
                [
                    'name'          => 'WIDAL SLIDE AGGLUTINATION',
                    'display_order' => 1,
                    'status'        => 'active',
                ]
            );

            // Seed antigen rows as TestParameters linked to this section
            $antigens = [
                ['S. typhi O',        1],
                ['S. typhi H',        2],
                ['S. paratyphi AH',   3],
                ['S. paratyphi BH',   4],
            ];

            foreach ($antigens as [$name, $order]) {
                TestParameter::updateOrCreate(
                    ['test_id' => $test->id, 'parameter_name' => $name],
                    [
                        'result_type'       => 'text',
                        'unit'              => null,
                        'sort_order'        => $order,
                        'report_section_id' => $section->id,
                        'is_active'         => true,
                    ]
                );
            }

            // Seed dilution ratio columns (MatrixColumns)
            $dilutions = [
                ['1:20',  1],
                ['1:40',  2],
                ['1:80',  3],
                ['1:160', 4],
                ['1:320', 5],
            ];

            foreach ($dilutions as [$header, $order]) {
                MatrixColumn::updateOrCreate(
                    ['test_id' => $test->id, 'header_name' => $header],
                    ['display_order' => $order, 'status' => 'active']
                );
            }
        });

        $this->command->info('Widal Test seeded successfully.');
    }
}
