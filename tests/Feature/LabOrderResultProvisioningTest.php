<?php

namespace Tests\Feature;

use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Result;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\TestParameter;
use App\Models\User;
use App\Services\LabOrderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LabOrderResultProvisioningTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected Patient $patient;
    protected TestDepartment $dept;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::first() ?: User::factory()->create();
        $this->dept = TestDepartment::first() ?: TestDepartment::create(['name' => 'General Pathology', 'code' => 'GEN']);

        $this->patient = Patient::first() ?: Patient::create([
            'patient_id' => 'PAT-PROV-' . uniqid(),
            'name' => 'Test Patient Provisioning',
            'gender' => 'male',
            'age' => 35,
            'registered_by' => $this->adminUser->id,
        ]);
    }

    public function test_single_test_creates_single_result_with_null_parameter_id()
    {
        $singleTest = Test::create([
            'test_department_id' => $this->dept->id,
            'test_code' => 'FBS-' . uniqid(),
            'test_name' => 'Fasting Blood Sugar',
            'test_type' => 'single',
            'unit' => 'mg/dL',
            'price' => 120.00,
            'is_active' => true,
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-S-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'pending',
            'total_amount' => 120.00,
            'discount_amount' => 0,
            'net_amount' => 120.00,
            'created_by' => $this->adminUser->id,
        ]);

        $orderTests = LabOrderService::provisionOrderTestsAndResults($order, [$singleTest]);

        $this->assertCount(1, $orderTests);
        $orderTest = $orderTests[0];

        $results = $orderTest->results;
        $this->assertCount(1, $results);

        $result = $results->first();
        $this->assertNull($result->test_parameter_id);
        $this->assertNull($result->matrix_column_id);
        $this->assertEquals('mg/dL', $result->unit);
        $this->assertEquals('Fasting Blood Sugar', $result->display_name);
        $this->assertEquals('mg/dL', $result->display_unit);
    }

    public function test_profile_test_creates_results_for_all_active_parameters()
    {
        $profileTest = Test::create([
            'test_department_id' => $this->dept->id,
            'test_code' => 'LIPID-' . uniqid(),
            'test_name' => 'Lipid Profile',
            'test_type' => 'profile',
            'price' => 650.00,
            'is_active' => true,
        ]);

        $param1 = TestParameter::create([
            'test_id' => $profileTest->id,
            'parameter_name' => 'Total Cholesterol',
            'unit' => 'mg/dL',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $param2 = TestParameter::create([
            'test_id' => $profileTest->id,
            'parameter_name' => 'Triglycerides',
            'unit' => 'mg/dL',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $param3 = TestParameter::create([
            'test_id' => $profileTest->id,
            'parameter_name' => 'HDL Cholesterol',
            'unit' => 'mg/dL',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-P-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'pending',
            'total_amount' => 650.00,
            'discount_amount' => 0,
            'net_amount' => 650.00,
            'created_by' => $this->adminUser->id,
        ]);

        $orderTests = LabOrderService::provisionOrderTestsAndResults($order, [$profileTest]);

        $this->assertCount(1, $orderTests);
        $orderTest = $orderTests[0];

        $results = $orderTest->results;
        $this->assertCount(3, $results);

        $parameterIds = $results->pluck('test_parameter_id')->toArray();
        $this->assertContains($param1->id, $parameterIds);
        $this->assertContains($param2->id, $parameterIds);
        $this->assertContains($param3->id, $parameterIds);
    }

    public function test_mixed_order_creates_correct_single_and_parameterized_results()
    {
        $singleTest1 = Test::create([
            'test_department_id' => $this->dept->id,
            'test_code' => 'CREAT-' . uniqid(),
            'test_name' => 'Serum Creatinine',
            'test_type' => 'single',
            'unit' => 'mg/dL',
            'price' => 150.00,
            'is_active' => true,
        ]);

        $singleTest2 = Test::create([
            'test_department_id' => $this->dept->id,
            'test_code' => 'URIC-' . uniqid(),
            'test_name' => 'Serum Uric Acid',
            'test_type' => 'single',
            'unit' => 'mg/dL',
            'price' => 180.00,
            'is_active' => true,
        ]);

        $profileTest = Test::create([
            'test_department_id' => $this->dept->id,
            'test_code' => 'LFT-' . uniqid(),
            'test_name' => 'Liver Function Test',
            'test_type' => 'profile',
            'price' => 500.00,
            'is_active' => true,
        ]);

        TestParameter::create(['test_id' => $profileTest->id, 'parameter_name' => 'SGOT', 'unit' => 'U/L', 'sort_order' => 1, 'is_active' => true]);
        TestParameter::create(['test_id' => $profileTest->id, 'parameter_name' => 'SGPT', 'unit' => 'U/L', 'sort_order' => 2, 'is_active' => true]);

        $order = LabOrder::create([
            'order_number' => 'ORD-M-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'pending',
            'total_amount' => 830.00,
            'discount_amount' => 0,
            'net_amount' => 830.00,
            'created_by' => $this->adminUser->id,
        ]);

        $orderTests = LabOrderService::provisionOrderTestsAndResults($order, [$singleTest1, $singleTest2, $profileTest]);

        $this->assertCount(3, $orderTests);

        // SingleTest1 -> 1 result
        $this->assertCount(1, $orderTests[0]->results);
        $this->assertNull($orderTests[0]->results->first()->test_parameter_id);

        // SingleTest2 -> 1 result
        $this->assertCount(1, $orderTests[1]->results);
        $this->assertNull($orderTests[1]->results->first()->test_parameter_id);

        // ProfileTest -> 2 results
        $this->assertCount(2, $orderTests[2]->results);
        $this->assertNotNull($orderTests[2]->results[0]->test_parameter_id);
        $this->assertNotNull($orderTests[2]->results[1]->test_parameter_id);

        // Total results on order = 4
        $this->assertEquals(4, Result::whereIn('order_test_id', collect($orderTests)->pluck('id'))->count());
    }
}
