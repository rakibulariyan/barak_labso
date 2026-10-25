<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\TestParameter;
use App\Models\User;
use App\Services\LabOrderService;
use App\Services\ReportRenderingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ManualExternalTestWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected Patient $patient;
    protected TestDepartment $deptPathology;
    protected TestDepartment $deptRadiology;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Gate::before(fn ($user, $ability) => true);

        $this->adminUser = User::first() ?: User::factory()->create();
        $this->deptPathology = TestDepartment::firstOrCreate(['code' => 'GEN_PATH'], ['name' => 'General Pathology']);
        $this->deptRadiology = TestDepartment::firstOrCreate(['code' => 'RAD'], ['name' => 'Radiology & Imaging']);

        $this->patient = Patient::firstOrCreate(
            ['patient_id' => 'PAT-TEST-EXT-01'],
            [
                'name' => 'Manual Test Patient',
                'gender' => 'male',
                'age' => 40,
                'registered_by' => $this->adminUser->id,
            ]
        );
    }

    public function test_manual_external_test_can_be_created_in_test_master()
    {
        $payload = [
            'test_code' => 'XR-' . substr(uniqid(), -6),
            'test_name' => 'Chest X-Ray PA View',
            'test_type' => 'manual_external',
            'test_department_id' => $this->deptRadiology->id,
            'sample_type' => 'Other',
            'price' => 500.00,
            'effective_from' => date('Y-m-d'),
        ];

        $response = $this->actingAs($this->adminUser)->post(route('tests.store'), $payload);
        $response->assertRedirect();

        $this->assertDatabaseHas('tests', [
            'test_code' => strtoupper($payload['test_code']),
            'test_type' => 'manual_external',
            'result_type' => null,
            'unit' => null,
        ]);
    }

    public function test_manual_external_test_cannot_accept_parameters()
    {
        $test = Test::create([
            'test_department_id' => $this->deptRadiology->id,
            'test_code' => 'USG-ABD-' . uniqid(),
            'test_name' => 'USG Whole Abdomen',
            'test_type' => 'manual_external',
            'price' => 1200.00,
            'sample_type' => 'Other',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('tests.add-parameter', $test->id), [
            'parameter_name' => 'Liver Size',
            'result_type' => 'numeric',
            'unit' => 'cm',
        ]);

        $response->assertSessionHasErrors(['parameter_name']);
        $this->assertDatabaseMissing('test_parameters', [
            'test_id' => $test->id,
            'parameter_name' => 'Liver Size',
        ]);
    }

    public function test_manual_external_test_cannot_be_added_as_parameter_to_profile()
    {
        $profile = Test::create([
            'test_department_id' => $this->deptPathology->id,
            'test_code' => 'HEALTH-PKG-' . uniqid(),
            'test_name' => 'Comprehensive Health Checkup',
            'test_type' => 'parameterized',
            'price' => 2500.00,
            'sample_type' => 'Blood',
            'is_active' => true,
        ]);

        $manualTest = Test::create([
            'test_department_id' => $this->deptRadiology->id,
            'test_code' => 'ECG-' . uniqid(),
            'test_name' => 'Electrocardiogram',
            'test_type' => 'manual_external',
            'price' => 300.00,
            'sample_type' => 'Other',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('tests.add-parameter', $profile->id), [
            'parameter_test_id' => $manualTest->id,
        ]);

        $response->assertSessionHasErrors();
        $this->assertDatabaseMissing('test_parameters', [
            'test_id' => $profile->id,
            'parameter_test_id' => $manualTest->id,
        ]);
    }

    public function test_manual_external_test_cannot_have_reference_ranges_configured()
    {
        $manualTest = Test::create([
            'test_department_id' => $this->deptRadiology->id,
            'test_code' => 'MRI-BRAIN-' . uniqid(),
            'test_name' => 'MRI Brain with Contrast',
            'test_type' => 'manual_external',
            'price' => 4500.00,
            'sample_type' => 'Other',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('tests.save-range', 'test-' . $manualTest->id), [
            'gender' => 'all',
            'reference_type' => 'between',
            'normal_min' => 0,
            'normal_max' => 10,
        ]);

        $response->assertSessionHasErrors(['reference_type']);
        $this->assertDatabaseMissing('reference_ranges', [
            'test_id' => $manualTest->id,
        ]);
    }

    public function test_manual_external_test_order_provisions_zero_result_rows_and_participates_in_billing()
    {
        $manualTest = Test::create([
            'test_department_id' => $this->deptRadiology->id,
            'test_code' => 'CT-CHEST-' . uniqid(),
            'test_name' => 'HRCT Chest',
            'test_type' => 'manual_external',
            'price' => 3000.00,
            'sample_type' => 'Other',
            'is_active' => true,
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-ME-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'pending',
            'total_amount' => 3000.00,
            'discount_amount' => 0,
            'net_amount' => 3000.00,
            'created_by' => $this->adminUser->id,
        ]);

        $orderTests = LabOrderService::provisionOrderTestsAndResults($order, [$manualTest]);

        $this->assertCount(1, $orderTests);
        $orderTest = $orderTests[0];

        $this->assertEquals('pending', $orderTest->result_status);
        $this->assertEquals(0, $orderTest->results()->count(), 'Manual/External tests must not create structured Result rows.');

        // Invoice item verification
        $invoice = Invoice::create([
            'invoice_number' => 'INV-ME-' . uniqid(),
            'lab_order_id' => $order->id,
            'patient_id' => $this->patient->id,
            'subtotal' => 3000.00,
            'total' => 3000.00,
            'created_by' => $this->adminUser->id,
        ]);

        $item = $invoice->items()->create([
            'test_id' => $manualTest->id,
            'description' => $manualTest->test_name,
            'amount' => 3000.00,
        ]);

        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'test_id' => $manualTest->id,
            'amount' => 3000.00,
        ]);
    }

    public function test_mixed_order_preserves_pathology_and_leaves_manual_external_pending()
    {
        // 1. Structured Single Test (Pathology)
        $singleTest = Test::create([
            'test_department_id' => $this->deptPathology->id,
            'test_code' => 'FBS-' . uniqid(),
            'test_name' => 'Fasting Blood Sugar',
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'mg/dL',
            'price' => 100.00,
            'sample_type' => 'Fluoride Blood',
            'is_active' => true,
        ]);

        // 2. Manual/External Test
        $manualTest = Test::create([
            'test_department_id' => $this->deptRadiology->id,
            'test_code' => 'USG-KUB-' . uniqid(),
            'test_name' => 'USG KUB',
            'test_type' => 'manual_external',
            'price' => 800.00,
            'sample_type' => 'Other',
            'is_active' => true,
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-MIX-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'pending',
            'total_amount' => 900.00,
            'discount_amount' => 0,
            'net_amount' => 900.00,
            'created_by' => $this->adminUser->id,
        ]);

        $orderTests = LabOrderService::provisionOrderTestsAndResults($order, [$singleTest, $manualTest]);
        $singleOrderTest = collect($orderTests)->firstWhere('test_id', $singleTest->id);
        $manualOrderTest = collect($orderTests)->firstWhere('test_id', $manualTest->id);

        $this->assertEquals(1, $singleOrderTest->results()->count());
        $this->assertEquals(0, $manualOrderTest->results()->count());

        $fbsResult = $singleOrderTest->results->first();

        // 3. Technician enters results for the order
        $response = $this->actingAs($this->adminUser)->post(route('results.store', $order->id), [
            'results' => [
                $fbsResult->id => [
                    'value' => '95',
                ],
            ],
        ]);
        $response->assertRedirect();

        $this->assertEquals('submitted', $singleOrderTest->fresh()->result_status);
        $this->assertEquals('pending', $manualOrderTest->fresh()->result_status, 'Manual/External test must remain pending when pathology results are submitted.');
    }

    public function test_order_with_only_manual_external_tests_redirects_from_structured_result_entry()
    {
        $manualTest = Test::create([
            'test_department_id' => $this->deptRadiology->id,
            'test_code' => 'XRAY-KNEE-' . uniqid(),
            'test_name' => 'X-Ray Knee Joint Both AP/LAT',
            'test_type' => 'manual_external',
            'price' => 600.00,
            'sample_type' => 'Other',
            'is_active' => true,
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-ONLY-ME-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'pending',
            'total_amount' => 600.00,
            'discount_amount' => 0,
            'net_amount' => 600.00,
            'created_by' => $this->adminUser->id,
        ]);

        LabOrderService::provisionOrderTestsAndResults($order, [$manualTest]);

        $response = $this->actingAs($this->adminUser)->get(route('results.edit', $order->id));
        $response->assertRedirect(route('orders.show', $order->id));
        $response->assertSessionHas('info');
    }

    public function test_manual_external_test_is_excluded_from_pdf_report_rendering()
    {
        $singleTest = Test::create([
            'test_department_id' => $this->deptPathology->id,
            'test_code' => 'HB-' . uniqid(),
            'test_name' => 'Hemoglobin',
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'g/dL',
            'price' => 150.00,
            'sample_type' => 'Blood',
            'is_active' => true,
        ]);

        $manualTest = Test::create([
            'test_department_id' => $this->deptRadiology->id,
            'test_code' => 'BIOPSY-' . uniqid(),
            'test_name' => 'Skin Biopsy Large',
            'test_type' => 'manual_external',
            'price' => 1500.00,
            'sample_type' => 'Biopsy Specimen',
            'is_active' => true,
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-PDF-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'verified',
            'total_amount' => 1650.00,
            'discount_amount' => 0,
            'net_amount' => 1650.00,
            'created_by' => $this->adminUser->id,
        ]);

        $orderTests = LabOrderService::provisionOrderTestsAndResults($order, [$singleTest, $manualTest]);
        $hbOrderTest = collect($orderTests)->firstWhere('test_id', $singleTest->id);
        $biopsyOrderTest = collect($orderTests)->firstWhere('test_id', $manualTest->id);

        $hbOrderTest->update(['result_status' => 'verified']);
        $hbOrderTest->results()->update(['value' => '14.2']);

        // Even if manual test had verified result_status, it must be excluded by ReportRenderingService
        $biopsyOrderTest->update(['result_status' => 'verified']);

        $eligible = ReportRenderingService::getEligibleOrderTests($order);

        $this->assertTrue($eligible->contains('id', $hbOrderTest->id));
        $this->assertFalse($eligible->contains('id', $biopsyOrderTest->id), 'Manual/External test must never be eligible for structured PDF report generation.');
    }

    public function test_manual_external_queue_filter_returns_orders_with_pending_manual_tests()
    {
        $manualTest = Test::create([
            'test_department_id' => $this->deptRadiology->id,
            'test_code' => 'MAMMO-' . uniqid(),
            'test_name' => 'Digital Mammography Both Breasts',
            'test_type' => 'manual_external',
            'price' => 2000.00,
            'sample_type' => 'Other',
            'is_active' => true,
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-QF-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'pending',
            'total_amount' => 2000.00,
            'discount_amount' => 0,
            'net_amount' => 2000.00,
            'created_by' => $this->adminUser->id,
        ]);

        LabOrderService::provisionOrderTestsAndResults($order, [$manualTest]);

        $response = $this->actingAs($this->adminUser)->get(route('results.entry', ['filter' => 'manual_external']));
        $response->assertStatus(200);
        $response->assertSee($order->order_number);
        $response->assertSee('Awaiting Manual Report');
    }
}
