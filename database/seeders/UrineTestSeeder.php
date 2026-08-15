<?php

namespace Database\Seeders;

use App\Models\TestCategory;
use App\Models\Test;
use App\Models\TestParameter;
use App\Models\ReferenceRange;
use App\Models\Department;
use Illuminate\Database\Seeder;

class UrineTestSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Get Department
        $labDept = Department::where('code', 'LAB')->first();
        $deptId = $labDept ? $labDept->id : null;

        // 2. Get or Create Category
        $category = TestCategory::firstOrCreate(
            ['code' => 'CLIN_PATH'],
            ['name' => 'Clinical Pathology']
        );

        // 3. Create Urine R/E Test
        $test = Test::firstOrCreate(
            ['test_code' => 'URINE-RE'],
            [
                'test_category_id' => $category->id,
                'department_id' => $deptId,
                'test_name' => 'Urine R/E',
                'tat_hours' => 12,
                'price' => 200.00
            ]
        );

        // Define parameters with sections and sort orders
        $parameters = [
            // PHYSICAL EXAMINATION
            [
                'section_name' => 'PHYSICAL EXAMINATION',
                'parameter_name' => 'Quantity',
                'unit' => 'ml',
                'result_type' => 'text',
                'sort_order' => 1,
            ],
            [
                'section_name' => 'PHYSICAL EXAMINATION',
                'parameter_name' => 'Color',
                'unit' => null,
                'result_type' => 'text',
                'sort_order' => 2,
            ],
            [
                'section_name' => 'PHYSICAL EXAMINATION',
                'parameter_name' => 'Appearance',
                'unit' => null,
                'result_type' => 'text',
                'sort_order' => 3,
            ],
            [
                'section_name' => 'PHYSICAL EXAMINATION',
                'parameter_name' => 'Sediment',
                'unit' => null,
                'result_type' => 'text',
                'sort_order' => 4,
            ],
            [
                'section_name' => 'PHYSICAL EXAMINATION',
                'parameter_name' => 'Sp. Gravity',
                'unit' => null,
                'result_type' => 'numeric',
                'sort_order' => 5,
            ],

            // CHEMICAL EXAMINATION
            [
                'section_name' => 'CHEMICAL EXAMINATION',
                'parameter_name' => 'Reaction',
                'unit' => null,
                'result_type' => 'text',
                'sort_order' => 6,
            ],
            [
                'section_name' => 'CHEMICAL EXAMINATION',
                'parameter_name' => 'Sugar (R)',
                'unit' => null,
                'result_type' => 'text',
                'sort_order' => 7,
            ],
            [
                'section_name' => 'CHEMICAL EXAMINATION',
                'parameter_name' => 'Protein',
                'unit' => null,
                'result_type' => 'text',
                'sort_order' => 8,
            ],
            [
                'section_name' => 'CHEMICAL EXAMINATION',
                'parameter_name' => 'Blood',
                'unit' => null,
                'result_type' => 'text',
                'sort_order' => 9,
            ],

            // MICROSCOPIC EXAMINATION
            [
                'section_name' => 'MICROSCOPIC EXAMINATION',
                'parameter_name' => 'RBC',
                'unit' => '/HPF',
                'result_type' => 'text',
                'sort_order' => 10,
            ],
            [
                'section_name' => 'MICROSCOPIC EXAMINATION',
                'parameter_name' => 'Pus cells',
                'unit' => '/HPF',
                'result_type' => 'text',
                'sort_order' => 11,
            ],
            [
                'section_name' => 'MICROSCOPIC EXAMINATION',
                'parameter_name' => 'Epithelial Cell',
                'unit' => '/HPF',
                'result_type' => 'text',
                'sort_order' => 12,
            ],
            [
                'section_name' => 'MICROSCOPIC EXAMINATION',
                'parameter_name' => 'Cast',
                'unit' => null,
                'result_type' => 'text',
                'sort_order' => 13,
            ],
            [
                'section_name' => 'MICROSCOPIC EXAMINATION',
                'parameter_name' => 'Crystal',
                'unit' => null,
                'result_type' => 'text',
                'sort_order' => 14,
            ],
            [
                'section_name' => 'MICROSCOPIC EXAMINATION',
                'parameter_name' => 'Others',
                'unit' => null,
                'result_type' => 'text',
                'sort_order' => 15,
            ],
        ];

        foreach ($parameters as $param) {
            TestParameter::firstOrCreate(
                [
                    'test_id' => $test->id,
                    'parameter_name' => $param['parameter_name']
                ],
                [
                    'section_name' => $param['section_name'],
                    'unit' => $param['unit'],
                    'result_type' => $param['result_type'],
                    'sort_order' => $param['sort_order'],
                    'is_active' => true,
                ]
            );
        }
    }
}
