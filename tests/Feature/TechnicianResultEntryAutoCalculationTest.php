<?php

namespace Tests\Feature;

use App\Models\CalculationProvenance;
use App\Models\LabCalculator;
use App\Models\LabCalculatorSource;
use App\Models\LabCalculatorVersion;
use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Result;
use App\Models\Role;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\TestParameter;
use App\Models\User;
use App\Services\LabOrderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TechnicianResultEntryAutoCalculationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $technicianUser;
    protected User $pathologistUser;
    protected Patient $patient;
    protected TestDepartment $dept;
    protected Test $lftTest;
    protected TestParameter $paramTotalBili;
    protected TestParameter $paramDirectBili;
    protected TestParameter $paramIndirectBili;
    protected TestParameter $paramTotalProtein;
    protected TestParameter $paramAlbumin;
    protected TestParameter $paramGlobulin;
    protected TestParameter $paramAgRatio;
    protected LabCalculator $calcIndirect;
    protected LabCalculator $calcGlobulin;
    protected LabCalculator $calcAgRatio;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator', 'is_active' => true]);
        $techRole = Role::firstOrCreate(['slug' => 'technician'], ['name' => 'Technician', 'is_active' => true]);
        $pathRole = Role::firstOrCreate(['slug' => 'pathologist'], ['name' => 'Pathologist', 'is_active' => true]);

        $this->adminUser = User::where('status', 'active')->whereHas('roles', fn($q) => $q->where('slug', 'admin'))->first();
        if (!$this->adminUser) {
            $this->adminUser = User::factory()->create(['status' => 'active']);
            $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);
        }

        $this->technicianUser = User::factory()->create(['status' => 'active']);
        $this->technicianUser->roles()->syncWithoutDetaching([$techRole->id, $adminRole->id]);

        $this->pathologistUser = User::factory()->create(['status' => 'active']);
        $this->pathologistUser->roles()->syncWithoutDetaching([$pathRole->id, $adminRole->id]);

        $this->patient = Patient::create([
            'patient_id' => 'PAT-CALC-' . uniqid(),
            'name' => 'Jane Calculation Patient',
            'gender' => 'female',
            'age' => 28,
            'registered_by' => $this->adminUser->id,
        ]);

        $this->dept = TestDepartment::firstOrCreate(
            ['code' => 'BIO_AUTO_CALC'],
            ['name' => 'Biochemistry Auto Calculation', 'is_active' => true]
        );

        $this->lftTest = Test::create([
            'test_code' => 'LFT_TEST_' . uniqid(),
            'test_name' => 'Liver Function Test Suite',
            'test_type' => 'parameterized',
            'test_department_id' => $this->dept->id,
            'price' => 750.00,
            'is_active' => true,
        ]);

        $this->paramTotalBili = TestParameter::create([
            'test_id' => $this->lftTest->id,
            'parameter_name' => 'Total Bilirubin',
            'unit' => 'mg/dL',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->paramDirectBili = TestParameter::create([
            'test_id' => $this->lftTest->id,
            'parameter_name' => 'Direct Bilirubin',
            'unit' => 'mg/dL',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $this->paramIndirectBili = TestParameter::create([
            'test_id' => $this->lftTest->id,
            'parameter_name' => 'Indirect Bilirubin',
            'unit' => 'mg/dL',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $this->paramTotalProtein = TestParameter::create([
            'test_id' => $this->lftTest->id,
            'parameter_name' => 'Total Protein',
            'unit' => 'g/dL',
            'sort_order' => 4,
            'is_active' => true,
        ]);

        $this->paramAlbumin = TestParameter::create([
            'test_id' => $this->lftTest->id,
            'parameter_name' => 'Albumin',
            'unit' => 'g/dL',
            'sort_order' => 5,
            'is_active' => true,
        ]);

        $this->paramGlobulin = TestParameter::create([
            'test_id' => $this->lftTest->id,
            'parameter_name' => 'Globulin',
            'unit' => 'g/dL',
            'sort_order' => 6,
            'is_active' => true,
        ]);

        $this->paramAgRatio = TestParameter::create([
            'test_id' => $this->lftTest->id,
            'parameter_name' => 'A/G Ratio',
            'unit' => 'ratio',
            'sort_order' => 7,
            'is_active' => true,
        ]);

        // 1. Indirect Bilirubin Calculator: Total Bilirubin - Direct Bilirubin
        $this->calcIndirect = LabCalculator::create([
            'test_id' => $this->lftTest->id,
            'target_parameter_id' => $this->paramIndirectBili->id,
            'name' => 'Indirect Bilirubin Calculator',
            'formula_expression' => "[PARAM:{$this->paramTotalBili->id}] - [PARAM:{$this->paramDirectBili->id}]",
            'display_expression' => '[Total Bilirubin] - [Direct Bilirubin]',
            'decimal_precision' => 2,
            'rounding_mode' => 'half_up',
            'calculation_priority' => 1,
            'is_active' => true,
            'version' => 1,
            'created_by' => $this->adminUser->id,
        ]);

        LabCalculatorVersion::create([
            'calculator_id' => $this->calcIndirect->id,
            'version' => 1,
            'formula_expression' => $this->calcIndirect->formula_expression,
            'display_expression' => $this->calcIndirect->display_expression,
            'decimal_precision' => 2,
            'rounding_mode' => 'half_up',
            'calculation_priority' => 1,
            'change_summary' => 'Initial setup',
            'created_by' => $this->adminUser->id,
        ]);

        LabCalculatorSource::create([
            'calculator_id' => $this->calcIndirect->id,
            'source_parameter_id' => $this->paramTotalBili->id,
            'parameter_token' => "PARAM:{$this->paramTotalBili->id}",
        ]);

        LabCalculatorSource::create([
            'calculator_id' => $this->calcIndirect->id,
            'source_parameter_id' => $this->paramDirectBili->id,
            'parameter_token' => "PARAM:{$this->paramDirectBili->id}",
        ]);

        // 2. Globulin Calculator: Total Protein - Albumin
        $this->calcGlobulin = LabCalculator::create([
            'test_id' => $this->lftTest->id,
            'target_parameter_id' => $this->paramGlobulin->id,
            'name' => 'Globulin Calculator',
            'formula_expression' => "[PARAM:{$this->paramTotalProtein->id}] - [PARAM:{$this->paramAlbumin->id}]",
            'display_expression' => '[Total Protein] - [Albumin]',
            'decimal_precision' => 2,
            'rounding_mode' => 'half_up',
            'calculation_priority' => 1,
            'is_active' => true,
            'version' => 1,
            'created_by' => $this->adminUser->id,
        ]);

        LabCalculatorVersion::create([
            'calculator_id' => $this->calcGlobulin->id,
            'version' => 1,
            'formula_expression' => $this->calcGlobulin->formula_expression,
            'display_expression' => $this->calcGlobulin->display_expression,
            'decimal_precision' => 2,
            'rounding_mode' => 'half_up',
            'calculation_priority' => 1,
            'change_summary' => 'Initial setup',
            'created_by' => $this->adminUser->id,
        ]);

        LabCalculatorSource::create([
            'calculator_id' => $this->calcGlobulin->id,
            'source_parameter_id' => $this->paramTotalProtein->id,
            'parameter_token' => "PARAM:{$this->paramTotalProtein->id}",
        ]);

        LabCalculatorSource::create([
            'calculator_id' => $this->calcGlobulin->id,
            'source_parameter_id' => $this->paramAlbumin->id,
            'parameter_token' => "PARAM:{$this->paramAlbumin->id}",
        ]);

        // 3. A/G Ratio Calculator (Chained): Albumin / Globulin
        $this->calcAgRatio = LabCalculator::create([
            'test_id' => $this->lftTest->id,
            'target_parameter_id' => $this->paramAgRatio->id,
            'name' => 'A/G Ratio Calculator',
            'formula_expression' => "[PARAM:{$this->paramAlbumin->id}] / [PARAM:{$this->paramGlobulin->id}]",
            'display_expression' => '[Albumin] / [Globulin]',
            'decimal_precision' => 2,
            'rounding_mode' => 'half_up',
            'calculation_priority' => 2,
            'is_active' => true,
            'version' => 1,
            'created_by' => $this->adminUser->id,
        ]);

        LabCalculatorVersion::create([
            'calculator_id' => $this->calcAgRatio->id,
            'version' => 1,
            'formula_expression' => $this->calcAgRatio->formula_expression,
            'display_expression' => $this->calcAgRatio->display_expression,
            'decimal_precision' => 2,
            'rounding_mode' => 'half_up',
            'calculation_priority' => 2,
            'change_summary' => 'Initial setup',
            'created_by' => $this->adminUser->id,
        ]);

        LabCalculatorSource::create([
            'calculator_id' => $this->calcAgRatio->id,
            'source_parameter_id' => $this->paramAlbumin->id,
            'parameter_token' => "PARAM:{$this->paramAlbumin->id}",
        ]);

        LabCalculatorSource::create([
            'calculator_id' => $this->calcAgRatio->id,
            'source_parameter_id' => $this->paramGlobulin->id,
            'parameter_token' => "PARAM:{$this->paramGlobulin->id}",
        ]);
    }

    protected function createOrderWithResults(): LabOrder
    {
        $order = LabOrder::create([
            'order_number' => 'ORD-LFT-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'pending',
            'total_amount' => 750.00,
            'discount_amount' => 0,
            'net_amount' => 750.00,
            'created_by' => $this->adminUser->id,
        ]);

        LabOrderService::provisionOrderTestsAndResults($order, [$this->lftTest]);

        return $order;
    }

    public function test_ajax_auto_calculation_computes_lft_indirect_bilirubin(): void
    {
        $order = $this->createOrderWithResults();
        $order->load('orderTests.results');

        $resultsMap = $order->orderTests->first()->results->keyBy('test_parameter_id');
        $resTotalBili = $resultsMap->get($this->paramTotalBili->id);
        $resDirectBili = $resultsMap->get($this->paramDirectBili->id);
        $resIndirectBili = $resultsMap->get($this->paramIndirectBili->id);

        $payload = [
            'results' => [
                $resTotalBili->id => ['value' => '1.8'],
                $resDirectBili->id => ['value' => '0.5'],
            ],
            'request_seq' => 1,
        ];

        // 1.8 - 0.5 = 1.30
        $response = $this->actingAs($this->technicianUser)
            ->postJson(route('results.calculate-ajax', $order->id), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'request_seq' => 1,
        ]);

        $calculated = $response->json('calculated_results');
        $this->assertArrayHasKey($resIndirectBili->id, $calculated);
        $this->assertEquals('1.30', $calculated[$resIndirectBili->id]['formatted_value']);
        $this->assertEquals(1.3, $calculated[$resIndirectBili->id]['computed_value']);
        $this->assertEquals('calculated', $calculated[$resIndirectBili->id]['status']);
    }

    public function test_ajax_auto_calculation_computes_chained_globulin_and_ag_ratio(): void
    {
        $order = $this->createOrderWithResults();
        $order->load('orderTests.results');

        $resultsMap = $order->orderTests->first()->results->keyBy('test_parameter_id');
        $resProtein = $resultsMap->get($this->paramTotalProtein->id);
        $resAlbumin = $resultsMap->get($this->paramAlbumin->id);
        $resGlobulin = $resultsMap->get($this->paramGlobulin->id);
        $resAgRatio = $resultsMap->get($this->paramAgRatio->id);

        $payload = [
            'results' => [
                $resProtein->id => ['value' => '7.0'],
                $resAlbumin->id => ['value' => '4.0'],
            ],
            'request_seq' => 2,
        ];

        // Globulin: 7.0 - 4.0 = 3.00
        // A/G Ratio: 4.0 / 3.00 = 1.3333... -> rounded half_up to 1.33
        $response = $this->actingAs($this->technicianUser)
            ->postJson(route('results.calculate-ajax', $order->id), $payload);

        $response->assertStatus(200);
        $calculated = $response->json('calculated_results');

        $this->assertArrayHasKey($resGlobulin->id, $calculated);
        $this->assertEquals('3.00', $calculated[$resGlobulin->id]['formatted_value']);
        $this->assertEquals('calculated', $calculated[$resGlobulin->id]['status']);

        $this->assertArrayHasKey($resAgRatio->id, $calculated);
        $this->assertEquals('1.33', $calculated[$resAgRatio->id]['formatted_value']);
        $this->assertEquals('calculated', $calculated[$resAgRatio->id]['status']);
    }

    public function test_ajax_calculation_handles_missing_inputs_safely(): void
    {
        $order = $this->createOrderWithResults();
        $order->load('orderTests.results');

        $resultsMap = $order->orderTests->first()->results->keyBy('test_parameter_id');
        $resTotalBili = $resultsMap->get($this->paramTotalBili->id);
        $resIndirectBili = $resultsMap->get($this->paramIndirectBili->id);

        // Only Total Bilirubin entered, Direct Bilirubin is missing
        $payload = [
            'results' => [
                $resTotalBili->id => ['value' => '1.8'],
            ],
            'request_seq' => 3,
        ];

        $response = $this->actingAs($this->technicianUser)
            ->postJson(route('results.calculate-ajax', $order->id), $payload);

        $response->assertStatus(200);
        $calculated = $response->json('calculated_results');

        $this->assertArrayHasKey($resIndirectBili->id, $calculated);
        $this->assertEquals('pending', $calculated[$resIndirectBili->id]['status']);
        $this->assertNull($calculated[$resIndirectBili->id]['formatted_value']);
        $this->assertContains($this->paramDirectBili->id, $calculated[$resIndirectBili->id]['missing_parameters']);
    }

    public function test_ajax_calculation_handles_division_by_zero_safely(): void
    {
        $order = $this->createOrderWithResults();
        $order->load('orderTests.results');

        $resultsMap = $order->orderTests->first()->results->keyBy('test_parameter_id');
        $resProtein = $resultsMap->get($this->paramTotalProtein->id);
        $resAlbumin = $resultsMap->get($this->paramAlbumin->id);
        $resAgRatio = $resultsMap->get($this->paramAgRatio->id);

        // Total Protein = 4.0, Albumin = 4.0 -> Globulin = 0.0 -> A/G Ratio = 4.0 / 0 (Division by zero)
        $payload = [
            'results' => [
                $resProtein->id => ['value' => '4.0'],
                $resAlbumin->id => ['value' => '4.0'],
            ],
            'request_seq' => 4,
        ];

        $response = $this->actingAs($this->technicianUser)
            ->postJson(route('results.calculate-ajax', $order->id), $payload);

        $response->assertStatus(200);
        $calculated = $response->json('calculated_results');

        $this->assertArrayHasKey($resAgRatio->id, $calculated);
        $this->assertEquals('error', $calculated[$resAgRatio->id]['status']);
        $this->assertNull($calculated[$resAgRatio->id]['formatted_value']);
        $this->assertStringContainsString('Division by zero', $calculated[$resAgRatio->id]['error_message']);
    }

    public function test_submitting_results_enforces_authoritative_server_calculation_and_records_provenance(): void
    {
        $order = $this->createOrderWithResults();
        $order->load('orderTests.results');

        $resultsMap = $order->orderTests->first()->results->keyBy('test_parameter_id');
        $resTotalBili = $resultsMap->get($this->paramTotalBili->id);
        $resDirectBili = $resultsMap->get($this->paramDirectBili->id);
        $resIndirectBili = $resultsMap->get($this->paramIndirectBili->id);
        $resProtein = $resultsMap->get($this->paramTotalProtein->id);
        $resAlbumin = $resultsMap->get($this->paramAlbumin->id);
        $resGlobulin = $resultsMap->get($this->paramGlobulin->id);
        $resAgRatio = $resultsMap->get($this->paramAgRatio->id);

        // Intentionally tamper or leave blank the calculated fields:
        // Even if technician sends '999.00' for Indirect Bilirubin, the authoritative server calculation must override it to 1.30.
        $submissionPayload = [
            'results' => [
                $resTotalBili->id => ['value' => '1.80'],
                $resDirectBili->id => ['value' => '0.50'],
                $resIndirectBili->id => ['value' => '999.00'], // Tampered value
                $resProtein->id => ['value' => '7.00'],
                $resAlbumin->id => ['value' => '4.00'],
                $resGlobulin->id => ['value' => ''], // Blank
                $resAgRatio->id => ['value' => ''],  // Blank
            ],
        ];

        $response = $this->actingAs($this->technicianUser)
            ->post(route('results.store', $order->id), $submissionPayload);

        $response->assertRedirect(route('results.entry'));

        // Verify Indirect Bilirubin
        $resIndirectBili->refresh();
        $this->assertEquals('1.30', $resIndirectBili->value);
        $this->assertTrue((bool)$resIndirectBili->is_calculated);
        $this->assertEquals('calculated', $resIndirectBili->calculation_status);
        $this->assertEquals($this->calcIndirect->id, $resIndirectBili->calculator_id);

        // Verify Globulin
        $resGlobulin->refresh();
        $this->assertEquals('3.00', $resGlobulin->value);
        $this->assertTrue((bool)$resGlobulin->is_calculated);
        $this->assertEquals('calculated', $resGlobulin->calculation_status);

        // Verify A/G Ratio
        $resAgRatio->refresh();
        $this->assertEquals('1.33', $resAgRatio->value);
        $this->assertTrue((bool)$resAgRatio->is_calculated);
        $this->assertEquals('calculated', $resAgRatio->calculation_status);

        // Verify CalculationProvenance audit trail
        $provenance = CalculationProvenance::where('result_id', $resIndirectBili->id)->first();
        $this->assertNotNull($provenance);
        $this->assertEquals($this->calcIndirect->id, $provenance->calculator_id);
        $this->assertEquals('success', $provenance->status);
        $this->assertEquals('1.30', $provenance->calculated_value);
        $this->assertIsArray($provenance->input_snapshots);
        $this->assertEquals('1.80', $provenance->input_snapshots[$this->paramTotalBili->id]);
        $this->assertEquals('0.50', $provenance->input_snapshots[$this->paramDirectBili->id]);
    }

    public function test_pathologist_verification_revalidates_and_locks_order(): void
    {
        $order = $this->createOrderWithResults();
        $order->load('orderTests.results');

        $resultsMap = $order->orderTests->first()->results->keyBy('test_parameter_id');
        $resTotalBili = $resultsMap->get($this->paramTotalBili->id);
        $resDirectBili = $resultsMap->get($this->paramDirectBili->id);
        $resIndirectBili = $resultsMap->get($this->paramIndirectBili->id);

        // Submit order first
        $this->actingAs($this->technicianUser)
            ->post(route('results.store', $order->id), [
                'results' => [
                    $resTotalBili->id => ['value' => '2.00'],
                    $resDirectBili->id => ['value' => '0.80'],
                ],
            ]);

        $order->refresh();
        $this->assertEquals('processing', $order->status);

        // Pathologist approves
        $approveResponse = $this->actingAs($this->pathologistUser)
            ->post(route('reports.approve', $order->id), [
                'pathologist_comment' => 'Verified with clinical correlation.',
            ]);

        $approveResponse->assertRedirect(route('reports.verification'));

        $order->refresh();
        $this->assertEquals('released', $order->status);

        // Check that Indirect Bilirubin was calculated: 2.00 - 0.80 = 1.20
        $resIndirectBili->refresh();
        $this->assertEquals('1.20', $resIndirectBili->value);
        $this->assertTrue((bool)$resIndirectBili->is_calculated);
    }

    public function test_cannot_modify_results_of_verified_or_released_order(): void
    {
        $order = $this->createOrderWithResults();
        $order->load('orderTests.results');

        $resultsMap = $order->orderTests->first()->results->keyBy('test_parameter_id');
        $resTotalBili = $resultsMap->get($this->paramTotalBili->id);

        // Lock the order as verified
        $order->update(['status' => 'verified']);

        // 1. Trying to calculate AJAX returns 422
        $ajaxResponse = $this->actingAs($this->technicianUser)
            ->postJson(route('results.calculate-ajax', $order->id), [
                'results' => [$resTotalBili->id => ['value' => '5.0']],
            ]);

        $ajaxResponse->assertStatus(422);
        $ajaxResponse->assertJson(['success' => false]);

        // 2. Trying to post results redirects with error
        $storeResponse = $this->actingAs($this->technicianUser)
            ->post(route('results.store', $order->id), [
                'results' => [$resTotalBili->id => ['value' => '5.0']],
            ]);

        $storeResponse->assertRedirect(route('orders.show', $order->id));
        $storeResponse->assertSessionHas('error');
    }
}
