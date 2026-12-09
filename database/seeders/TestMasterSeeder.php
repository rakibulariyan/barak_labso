<?php

namespace Database\Seeders;

use App\Models\TestDepartment;
use App\Models\Test;
use App\Models\TestParameter;
use App\Models\ReferenceRange;
use Illuminate\Database\Seeder;

class TestMasterSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Test Departments (firstOrCreate to prevent duplicates)
        $hematology = TestDepartment::firstOrCreate(['code' => 'HEMA'], ['name' => 'Hematology', 'is_active' => true]);
        $biochemistry = TestDepartment::firstOrCreate(['code' => 'BIO'], ['name' => 'Biochemistry', 'is_active' => true]);
        $endocrinology = TestDepartment::firstOrCreate(['code' => 'ENDO'], ['name' => 'Endocrinology', 'is_active' => true]);

        // 2. Create CBC Test (idempotent)
        $cbc = Test::firstOrCreate(
            ['test_code' => 'CBC'],
            [
                'test_department_id' => $hematology->id,
                'test_name' => 'Complete Blood Count (CBC)',
                'tat_hours' => 24,
                'price' => 350.00,
            ]
        );

        if ($cbc->wasRecentlyCreated) {
            // Parameters for CBC
            $hb = TestParameter::create(['test_id' => $cbc->id, 'parameter_name' => 'Hemoglobin', 'unit' => 'g/dL', 'result_type' => 'numeric', 'sort_order' => 1]);
            $wbc = TestParameter::create(['test_id' => $cbc->id, 'parameter_name' => 'Total Leucocyte Count (WBC)', 'unit' => '/cumm', 'result_type' => 'numeric', 'sort_order' => 2]);
            $rbc = TestParameter::create(['test_id' => $cbc->id, 'parameter_name' => 'RBC Count', 'unit' => 'million/cumm', 'result_type' => 'numeric', 'sort_order' => 3]);
            $plt = TestParameter::create(['test_id' => $cbc->id, 'parameter_name' => 'Platelet Count', 'unit' => 'lakhs/cumm', 'result_type' => 'numeric', 'sort_order' => 4]);

            // Reference Ranges for CBC
            ReferenceRange::create(['test_parameter_id' => $hb->id, 'gender' => 'male', 'normal_min' => 13.5, 'normal_max' => 17.5, 'critical_low' => 8.0, 'critical_high' => 20.0]);
            ReferenceRange::create(['test_parameter_id' => $hb->id, 'gender' => 'female', 'normal_min' => 12.0, 'normal_max' => 15.5, 'critical_low' => 7.0, 'critical_high' => 19.0]);
            ReferenceRange::create(['test_parameter_id' => $wbc->id, 'gender' => 'all', 'normal_min' => 4000, 'normal_max' => 11000, 'critical_low' => 2000, 'critical_high' => 30000]);
            ReferenceRange::create(['test_parameter_id' => $rbc->id, 'gender' => 'male', 'normal_min' => 4.5, 'normal_max' => 5.9]);
            ReferenceRange::create(['test_parameter_id' => $rbc->id, 'gender' => 'female', 'normal_min' => 4.0, 'normal_max' => 5.2]);
            ReferenceRange::create(['test_parameter_id' => $plt->id, 'gender' => 'all', 'normal_min' => 1.5, 'normal_max' => 4.5, 'critical_low' => 0.5, 'critical_high' => 10.0]);
        }

        // 3. Create TSH Test (idempotent)
        $tsh = Test::firstOrCreate(
            ['test_code' => 'TSH'],
            [
                'test_department_id' => $endocrinology->id,
                'test_name' => 'Thyroid Stimulating Hormone (TSH)',
                'tat_hours' => 24,
                'price' => 450.00,
            ]
        );

        if ($tsh->wasRecentlyCreated) {
            $tshParam = TestParameter::create(['test_id' => $tsh->id, 'parameter_name' => 'TSH Ultra-sensitive', 'unit' => 'uIU/mL', 'result_type' => 'numeric', 'sort_order' => 1]);
            ReferenceRange::create(['test_parameter_id' => $tshParam->id, 'gender' => 'all', 'normal_min' => 0.4, 'normal_max' => 4.5, 'critical_low' => 0.1, 'critical_high' => 20.0]);
        }

        // 4. Create HbA1c Test (idempotent)
        $hba1c = Test::firstOrCreate(
            ['test_code' => 'HBA1C'],
            [
                'test_department_id' => $biochemistry->id,
                'test_name' => 'HbA1c (Glycated Hemoglobin)',
                'tat_hours' => 12,
                'price' => 500.00,
            ]
        );

        if ($hba1c->wasRecentlyCreated) {
            $hba1cParam = TestParameter::create(['test_id' => $hba1c->id, 'parameter_name' => 'HbA1c', 'unit' => '%', 'result_type' => 'numeric', 'sort_order' => 1]);
            ReferenceRange::create(['test_parameter_id' => $hba1cParam->id, 'gender' => 'all', 'normal_min' => 4.0, 'normal_max' => 5.6]);
        }
    }
}
