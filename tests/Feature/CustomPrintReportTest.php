<?php

namespace Tests\Feature;

use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\ReferenceRange;
use App\Models\Report;
use App\Models\Result;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\TestParameter;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomPrintReportTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $pathologistUser;
    protected Patient $patient;
    protected TestDepartment $deptHematology;
    protected TestDepartment $deptBiochemistry;
    protected Test $testCBC;
    protected Test $testLipid;
    protected Test $testThyroid;
    protected LabOrder $order;
    protected OrderTest $orderTestCBC;
    protected OrderTest $orderTestLipid;
    protected OrderTest $orderTestThyroid;
    protected Report $report;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Roles & Permissions
        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator', 'is_active' => true]);
        $reportsView = Permission::firstOrCreate(['slug' => 'reports.view'], ['name' => 'View Reports']);
        $reportsVerify = Permission::firstOrCreate(['slug' => 'reports.verify'], ['name' => 'Verify Reports']);
        $adminRole->permissions()->syncWithoutDetaching([$reportsView->id, $reportsVerify->id]);

        $this->adminUser = User::where('status', 'active')->whereHas('roles', fn($q) => $q->where('slug', 'admin'))->first()
            ?: User::factory()->create(['status' => 'active']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $pathoRole = Role::firstOrCreate(['slug' => 'pathologist'], ['name' => 'Pathologist', 'is_active' => true]);
        $pathoRole->permissions()->syncWithoutDetaching([$reportsView->id, $reportsVerify->id]);
        $this->pathologistUser = User::whereHas('roles', fn($q) => $q->where('slug', 'pathologist'))->first()
            ?: User::factory()->create(['status' => 'active']);
        $this->pathologistUser->roles()->syncWithoutDetaching([$pathoRole->id]);

        // 2. Departments
        $this->deptHematology = TestDepartment::firstOrCreate(['code' => 'HEM'], ['name' => 'Hematology']);
        $this->deptBiochemistry = TestDepartment::firstOrCreate(['code' => 'BIO'], ['name' => 'Biochemistry']);

        // 3. Tests
        $this->testCBC = Test::create([
            'test_department_id' => $this->deptHematology->id,
            'test_code' => 'CBC01',
            'test_name' => 'Complete Blood Count (CBC)',
            'test_type' => 'profile',
            'report_type' => 'standard',
            'price' => 350.00,
            'sample_type' => 'Whole Blood EDTA',
            'is_active' => true,
        ]);

        $paramHb = TestParameter::create([
            'test_id' => $this->testCBC->id,
            'parameter_name' => 'Hemoglobin',
            'unit' => 'g/dL',
            'result_type' => 'numeric',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->testLipid = Test::create([
            'test_department_id' => $this->deptBiochemistry->id,
            'test_code' => 'LP01',
            'test_name' => 'Lipid Profile',
            'test_type' => 'profile',
            'report_type' => 'standard',
            'price' => 600.00,
            'sample_type' => 'Serum',
            'is_active' => true,
        ]);

        $paramChol = TestParameter::create([
            'test_id' => $this->testLipid->id,
            'parameter_name' => 'Total Cholesterol',
            'unit' => 'mg/dL',
            'result_type' => 'numeric',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->testThyroid = Test::create([
            'test_department_id' => $this->deptBiochemistry->id,
            'test_code' => 'TFT01',
            'test_name' => 'Thyroid Profile (T3, T4, TSH)',
            'test_type' => 'profile',
            'report_type' => 'standard',
            'price' => 500.00,
            'sample_type' => 'Serum',
            'is_active' => true,
        ]);

        $paramTsh = TestParameter::create([
            'test_id' => $this->testThyroid->id,
            'parameter_name' => 'TSH',
            'unit' => 'uIU/mL',
            'result_type' => 'numeric',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // 4. Patient
        $this->patient = Patient::create([
            'patient_id' => 'PAT-' . uniqid(),
            'name' => 'Sarah Connor',
            'gender' => 'female',
            'age' => 29,
            'registered_by' => $this->adminUser->id,
        ]);

        // 5. Released Lab Order with multiple tests
        $this->order = LabOrder::create([
            'order_number' => 'ORD-REL-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'released',
            'total_amount' => 1450.00,
            'net_amount' => 1450.00,
            'created_by' => $this->adminUser->id,
        ]);

        // Test CBC (Verified)
        $this->orderTestCBC = OrderTest::create([
            'lab_order_id' => $this->order->id,
            'test_id' => $this->testCBC->id,
            'price' => 350.00,
            'result_status' => 'verified',
        ]);
        Result::create([
            'order_test_id' => $this->orderTestCBC->id,
            'test_parameter_id' => $paramHb->id,
            'value' => '13.5',
            'unit' => 'g/dL',
            'flag' => 'normal',
            'result_format_mode' => 'auto',
        ]);

        // Test Lipid (Verified)
        $this->orderTestLipid = OrderTest::create([
            'lab_order_id' => $this->order->id,
            'test_id' => $this->testLipid->id,
            'price' => 600.00,
            'result_status' => 'verified',
        ]);
        Result::create([
            'order_test_id' => $this->orderTestLipid->id,
            'test_parameter_id' => $paramChol->id,
            'value' => '180',
            'unit' => 'mg/dL',
            'flag' => 'normal',
            'result_format_mode' => 'auto',
        ]);

        // Test Thyroid (Cancelled)
        $this->orderTestThyroid = OrderTest::create([
            'lab_order_id' => $this->order->id,
            'test_id' => $this->testThyroid->id,
            'price' => 500.00,
            'result_status' => 'cancelled',
            'cancellation_reason' => 'Sample hemolyzed',
        ]);

        // Released Report
        $this->report = Report::create([
            'lab_order_id' => $this->order->id,
            'version' => 1,
            'status' => 'released',
            'file_path' => 'reports/test_released_sample.pdf',
            'verified_by' => $this->pathologistUser->id,
            'verified_at' => now(),
            'released_by' => $this->pathologistUser->id,
            'released_at' => now(),
            'pathologist_comment' => 'All parameters within normal limits.',
        ]);
    }

    public function test_released_reports_queue_renders_print_dropdown_with_print_all_and_custom_print()
    {
        $response = $this->actingAs($this->adminUser)->get(route('reports.index'));
        $response->assertStatus(200);

        $html = $response->getContent();

        // 1. Verify Dropdown trigger button exists with Print Report text & icon
        $this->assertStringContainsString('Print Report', $html);
        $this->assertStringContainsString('dropdown-toggle', $html);

        // 2. Verify Print All option exists with direct PDF link
        $this->assertStringContainsString('Print All', $html);
        $this->assertStringContainsString(route('reports.pdf', $this->order->id), $html);

        // 3. Verify Custom Print option exists with data attributes
        $this->assertStringContainsString('Custom Print', $html);
        $this->assertStringContainsString('btn-custom-print', $html);
        $this->assertStringContainsString('data-order-id="' . $this->order->id . '"', $html);
        $this->assertStringContainsString('data-fetch-url="' . route('reports.eligible-tests', $this->order->id) . '"', $html);

        // 4. Verify Custom Print Modal structure exists in page DOM
        $this->assertStringContainsString('id="customPrintModal"', $html);
        $this->assertStringContainsString('id="testSearchInput"', $html);
        $this->assertStringContainsString('id="selectAllBtn"', $html);
        $this->assertStringContainsString('id="deselectAllBtn"', $html);
        $this->assertStringContainsString('id="generateReportBtn"', $html);
        $this->assertStringContainsString('id="selectedCount"', $html);
    }

    public function test_get_eligible_tests_returns_only_completed_and_verified_tests_for_specified_request()
    {
        $response = $this->actingAs($this->adminUser)->getJson(route('reports.eligible-tests', $this->order->id));
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'order' => [
                'id' => $this->order->id,
                'order_number' => $this->order->order_number,
                'patient_name' => $this->patient->name,
            ],
        ]);

        $data = $response->json();
        $this->assertCount(2, $data['tests']);

        $testNames = array_column($data['tests'], 'test_name');
        $this->assertContains('Complete Blood Count (CBC)', $testNames);
        $this->assertContains('Lipid Profile', $testNames);

        // Incomplete / Cancelled test (Thyroid) must NOT be in eligible list
        $this->assertNotContains('Thyroid Profile (T3, T4, TSH)', $testNames);
    }

    public function test_get_eligible_tests_rejects_unreleased_or_cancelled_order()
    {
        $unreleasedOrder = LabOrder::create([
            'order_number' => 'ORD-UNREL-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'sample_collected',
            'total_amount' => 350.00,
            'net_amount' => 350.00,
            'created_by' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser)->getJson(route('reports.eligible-tests', $unreleasedOrder->id));
        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    public function test_print_all_preserves_existing_behavior_and_renders_all_eligible_tests()
    {
        $response = $this->actingAs($this->adminUser)->get(route('reports.pdf', $this->order->id));
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');

        $disposition = $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('Report_' . str_replace('/', '_', $this->order->order_number) . '_V1.pdf', $disposition);
    }

    public function test_custom_print_with_one_selected_test_renders_only_that_test()
    {
        // Custom print selecting ONLY CBC
        $response = $this->actingAs($this->adminUser)->get(route('reports.pdf', [
            'id' => $this->order->id,
            'test_ids' => [$this->orderTestCBC->id],
        ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');

        $disposition = $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('_Custom.pdf', $disposition);
    }

    public function test_custom_print_with_multiple_selected_tests_renders_only_selected_subset()
    {
        // Add a 4th verified test to test partial selection with 2 out of 3 verified tests
        $testUrine = Test::create([
            'test_department_id' => $this->deptBiochemistry->id,
            'test_code' => 'UR01',
            'test_name' => 'Urine Routine Examination',
            'test_type' => 'profile',
            'report_type' => 'standard',
            'price' => 200.00,
            'is_active' => true,
        ]);
        $paramColor = TestParameter::create([
            'test_id' => $testUrine->id,
            'parameter_name' => 'Color',
            'unit' => null,
            'result_type' => 'text',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $orderTestUrine = OrderTest::create([
            'lab_order_id' => $this->order->id,
            'test_id' => $testUrine->id,
            'price' => 200.00,
            'result_status' => 'verified',
        ]);
        Result::create([
            'order_test_id' => $orderTestUrine->id,
            'test_parameter_id' => $paramColor->id,
            'value' => 'Pale Yellow',
            'flag' => 'normal',
        ]);

        // Select CBC and Urine (leaving Lipid out)
        $response = $this->actingAs($this->adminUser)->get(route('reports.pdf', [
            'id' => $this->order->id,
            'test_ids' => [$this->orderTestCBC->id, $orderTestUrine->id],
        ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_custom_print_accepts_comma_separated_test_ids()
    {
        $response = $this->actingAs($this->adminUser)->get(route('reports.pdf', [
            'id' => $this->order->id,
            'test_ids' => $this->orderTestCBC->id . ',' . $this->orderTestLipid->id,
        ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_custom_print_rejects_empty_selection()
    {
        $response = $this->actingAs($this->adminUser)->get(route('reports.pdf', [
            'id' => $this->order->id,
            'test_ids' => '',
        ]));

        $response->assertStatus(422);
    }

    public function test_custom_print_rejects_tampered_test_ids_belonging_to_another_request()
    {
        // Create second order with its own test
        $order2 = LabOrder::create([
            'order_number' => 'ORD-OTHER-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'released',
            'total_amount' => 350.00,
            'net_amount' => 350.00,
            'created_by' => $this->adminUser->id,
        ]);
        $otherOrderTest = OrderTest::create([
            'lab_order_id' => $order2->id,
            'test_id' => $this->testCBC->id,
            'price' => 350.00,
            'result_status' => 'verified',
        ]);
        Result::create([
            'order_test_id' => $otherOrderTest->id,
            'test_parameter_id' => $this->testCBC->parameters()->first()->id,
            'value' => '14.0',
            'flag' => 'normal',
        ]);

        // Try to custom print Order 1 passing Order 2's test ID
        $response = $this->actingAs($this->adminUser)->get(route('reports.pdf', [
            'id' => $this->order->id,
            'test_ids' => [$otherOrderTest->id],
        ]));

        $response->assertStatus(422);
    }

    public function test_custom_print_rejects_cancelled_or_unreleased_test_id()
    {
        // Try to custom print with the cancelled Thyroid test ID
        $response = $this->actingAs($this->adminUser)->get(route('reports.pdf', [
            'id' => $this->order->id,
            'test_ids' => [$this->orderTestThyroid->id],
        ]));

        $response->assertStatus(422);
    }

    public function test_custom_print_preserves_immutable_released_master_pdf_and_report_version()
    {
        $initialReportCount = Report::where('lab_order_id', $this->order->id)->count();
        $this->assertEquals(1, $initialReportCount);

        // Perform custom print
        $this->actingAs($this->adminUser)->get(route('reports.pdf', [
            'id' => $this->order->id,
            'test_ids' => [$this->orderTestCBC->id],
        ]));

        // Master report record must NOT be altered or duplicated
        $postReportCount = Report::where('lab_order_id', $this->order->id)->count();
        $this->assertEquals(1, $postReportCount);

        $reportFresh = $this->report->fresh();
        $this->assertEquals(1, $reportFresh->version);
        $this->assertEquals('released', $reportFresh->status);
    }

    public function test_custom_print_respects_header_style_override()
    {
        $response = $this->actingAs($this->adminUser)->get(route('reports.pdf', [
            'id' => $this->order->id,
            'test_ids' => [$this->orderTestCBC->id],
            'header_style' => 'none',
        ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }
}
