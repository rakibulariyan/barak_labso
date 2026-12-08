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
use App\Services\ReportRenderingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ReferenceRangeEnhancementTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $pathologistUser;
    protected TestDepartment $deptBiochemistry;
    protected TestDepartment $deptHematology;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Setup roles and permissions
        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator', 'is_active' => true]);
        $pathoRole = Role::firstOrCreate(['slug' => 'pathologist'], ['name' => 'Pathologist', 'is_active' => true]);

        $permSettingsEdit = Permission::firstOrCreate(['slug' => 'settings.edit'], ['name' => 'Edit Settings', 'module' => 'Settings']);
        $permSettingsView = Permission::firstOrCreate(['slug' => 'settings.view'], ['name' => 'View Settings', 'module' => 'Settings']);
        $permVerify = Permission::firstOrCreate(['slug' => 'reports.verify'], ['name' => 'Verify Reports', 'module' => 'Reports']);
        $permView = Permission::firstOrCreate(['slug' => 'reports.view'], ['name' => 'View Reports', 'module' => 'Reports']);

        $adminRole->permissions()->syncWithoutDetaching([
            $permSettingsEdit->id,
            $permSettingsView->id,
            $permVerify->id,
            $permView->id,
        ]);

        $this->adminUser = User::where('status', 'active')->whereHas('roles', fn($q) => $q->where('slug', 'admin'))->first()
            ?: User::factory()->create(['status' => 'active']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->pathologistUser = User::whereHas('roles', fn($q) => $q->where('slug', 'pathologist'))->first()
            ?: User::factory()->create(['status' => 'active']);
        $this->pathologistUser->roles()->syncWithoutDetaching([$pathoRole->id]);

        $this->deptBiochemistry = TestDepartment::firstOrCreate(
            ['code' => 'BIO'],
            ['name' => 'Biochemistry', 'is_active' => true]
        );

        $this->deptHematology = TestDepartment::firstOrCreate(
            ['code' => 'HEM'],
            ['name' => 'Hematology', 'is_active' => true]
        );
    }

    public function test_can_save_reference_range_with_custom_age_group_label_for_single_test(): void
    {
        $test = Test::create([
            'test_name' => 'AMH Test ' . uniqid(),
            'test_code' => 'AMH_' . uniqid(),
            'test_department_id' => $this->deptBiochemistry->id,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'ng/mL',
            'price' => 1200,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('tests.save-range', 'test-' . $test->id), [
            'gender' => 'female',
            'age_group_label' => 'Premenopausal (<50 years)',
            'age_min' => 20,
            'age_max' => 49,
            'reference_type' => 'between',
            'normal_min' => 0.5,
            'normal_max' => 4.0,
        ]);

        $response->assertRedirect(route('tests.show', $test->id));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('reference_ranges', [
            'test_id' => $test->id,
            'gender' => 'female',
            'age_group_label' => 'Premenopausal (<50 years)',
            'age_min' => 20,
            'age_max' => 49,
            'reference_type' => 'between',
            'normal_min' => 0.5,
            'normal_max' => 4.0,
        ]);
    }

    public function test_can_add_multiple_reference_ranges_and_edit_an_existing_one(): void
    {
        $test = Test::create([
            'test_name' => 'Serum Creatinine ' . uniqid(),
            'test_code' => 'CREAT_' . uniqid(),
            'test_department_id' => $this->deptBiochemistry->id,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'mg/dL',
            'price' => 200,
            'is_active' => true,
        ]);

        // Add Male range (< 1.4)
        $this->actingAs($this->adminUser)->post(route('tests.save-range', 'test-' . $test->id), [
            'gender' => 'male',
            'reference_type' => 'less_than',
            'normal_max' => 1.4,
        ])->assertSessionHas('success');

        // Add Female range (< 1.2)
        $this->actingAs($this->adminUser)->post(route('tests.save-range', 'test-' . $test->id), [
            'gender' => 'female',
            'reference_type' => 'less_than',
            'normal_max' => 1.2,
        ])->assertSessionHas('success');

        $ranges = ReferenceRange::where('test_id', $test->id)->get();
        $this->assertCount(2, $ranges);

        // Edit Male range to < 1.3 using range_id
        $maleRange = $ranges->firstWhere('gender', 'male');
        $this->actingAs($this->adminUser)->post(route('tests.save-range', 'test-' . $test->id), [
            'range_id' => $maleRange->id,
            'gender' => 'male',
            'reference_type' => 'less_than',
            'normal_max' => 1.3,
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('reference_ranges', [
            'id' => $maleRange->id,
            'test_id' => $test->id,
            'gender' => 'male',
            'normal_max' => 1.3,
        ]);

        $this->assertCount(2, ReferenceRange::where('test_id', $test->id)->get());
    }

    public function test_can_delete_a_reference_range(): void
    {
        $test = Test::create([
            'test_name' => 'Uric Acid ' . uniqid(),
            'test_code' => 'UA_' . uniqid(),
            'test_department_id' => $this->deptBiochemistry->id,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'mg/dL',
            'price' => 250,
            'is_active' => true,
        ]);

        $range = ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'all',
            'reference_type' => 'between',
            'normal_min' => 3.5,
            'normal_max' => 7.2,
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('tests.delete-range', $range->id));
        $response->assertRedirect(route('tests.show', $test->id));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('reference_ranges', ['id' => $range->id]);
    }

    public function test_report_displays_both_male_and_female_ranges_for_creatinine_regardless_of_patient_gender(): void
    {
        // Create Creatinine single test with Male < 1.4 and Female < 1.2
        $test = Test::create([
            'test_name' => 'Serum Creatinine',
            'test_code' => 'CREAT_' . uniqid(),
            'test_department_id' => $this->deptBiochemistry->id,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'mg/dL',
            'price' => 200,
            'is_active' => true,
        ]);

        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'male',
            'reference_type' => 'less_than',
            'normal_max' => 1.4,
        ]);

        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'female',
            'reference_type' => 'less_than',
            'normal_max' => 1.2,
        ]);

        // Create order for a FEMALE patient
        $femalePatient = Patient::create([
            'patient_id' => 'P-FEMALE-' . uniqid(),
            'name' => 'Mrs. Jane Doe',
            'gender' => 'female',
            'age' => 32,
            'registered_by' => $this->adminUser->id,
            'phone' => '9876543210',
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-F-' . uniqid(),
            'patient_id' => $femalePatient->id,
            'status' => 'released',
            'payment_status' => 'paid',
            'total_amount' => 200,
            'paid_amount' => 200,
            'created_by' => $this->adminUser->id,
        ]);

        $orderTest = OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $test->id,
            'price' => 200,
            'status' => 'completed',
            'result_status' => 'verified',
        ]);

        Result::create([
            'order_test_id' => $orderTest->id,
            'test_parameter_id' => null,
            'value' => '1.05',
            'unit' => 'mg/dL',
            'flag' => 'normal',
            'normal_range' => '< 1.2',
        ]);

        $report = Report::create([
            'lab_order_id' => $order->id,
            'version' => 1,
            'is_final' => true,
            'verified_by' => $this->pathologistUser->id,
            'verified_at' => now(),
        ]);

        // Render PDF
        $eligibleTests = ReportRenderingService::getEligibleOrderTests($order);
        $pdf = ReportRenderingService::renderPdf($order, $report, $eligibleTests);
        $html = view('pdf.report', [
            'order' => LabOrder::with([
                'patient',
                'referralPartner',
                'secondaryReferralPartner',
                'collectionCentre',
                'orderTests.test.testDepartment',
                'orderTests.test.reportSections',
                'orderTests.test.matrixColumns',
                'orderTests.test.referenceRanges',
                'orderTests.results.parameter.reportSection',
                'orderTests.results.parameter.referenceRanges',
                'orderTests.results.parameter.parameterTest.referenceRanges',
                'orderTests.results.matrixColumn',
            ])->find($order->id),
            'report' => $report,
            'version' => 1,
            'pathologist' => $this->pathologistUser,
            'comment' => null,
            'headerStyle' => null,
        ])->render();

        // Must display BOTH Male and Female in the report!
        $this->assertStringContainsString('Male', $html);
        $this->assertStringContainsString('&lt; 1.4', $html);
        $this->assertStringContainsString('Female', $html);
        $this->assertStringContainsString('&lt; 1.2', $html);
        $this->assertStringContainsString('mg/dL', $html);
    }

    public function test_report_displays_amh_custom_age_groups_and_male_range(): void
    {
        $test = Test::create([
            'test_name' => 'Anti-Mullerian Hormone (AMH)',
            'test_code' => 'AMH_' . uniqid(),
            'test_department_id' => $this->deptBiochemistry->id,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'ng/mL',
            'price' => 1500,
            'is_active' => true,
        ]);

        // Male range
        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'male',
            'reference_type' => 'less_than',
            'normal_max' => 0.1,
        ]);

        // Female 20-24 years
        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'female',
            'age_group_label' => '20–24 years',
            'age_min' => 20,
            'age_max' => 24,
            'reference_type' => 'between',
            'normal_min' => 1.5,
            'normal_max' => 11.5,
        ]);

        // Female Premenopausal (<50 years)
        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'female',
            'age_group_label' => 'Premenopausal (<50 years)',
            'age_min' => 20,
            'age_max' => 49,
            'reference_type' => 'between',
            'normal_min' => 0.5,
            'normal_max' => 4.0,
        ]);

        // Female Postmenopausal (>50 years)
        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'female',
            'age_group_label' => 'Postmenopausal (>50 years)',
            'age_min' => 50,
            'reference_type' => 'less_than',
            'normal_max' => 0.1,
        ]);

        // Female PCOS
        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'female',
            'age_group_label' => 'PCOS',
            'reference_type' => 'greater_than',
            'normal_min' => 10.0,
        ]);

        // Patient is 22 years old female
        $patient = Patient::create([
            'patient_id' => 'P-AMH-' . uniqid(),
            'name' => 'Ms. Young Patient',
            'gender' => 'female',
            'age' => 22,
            'registered_by' => $this->adminUser->id,
            'phone' => '9876543211',
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-AMH-' . uniqid(),
            'patient_id' => $patient->id,
            'status' => 'released',
            'payment_status' => 'paid',
            'total_amount' => 1500,
            'paid_amount' => 1500,
            'created_by' => $this->adminUser->id,
        ]);

        $orderTest = OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $test->id,
            'price' => 1500,
            'status' => 'completed',
            'result_status' => 'verified',
        ]);

        Result::create([
            'order_test_id' => $orderTest->id,
            'test_parameter_id' => null,
            'value' => '3.2',
            'unit' => 'ng/mL',
            'flag' => 'normal',
            'normal_range' => '1.5–11.5',
        ]);

        $report = Report::create([
            'lab_order_id' => $order->id,
            'version' => 1,
            'is_final' => true,
            'verified_by' => $this->pathologistUser->id,
            'verified_at' => now(),
        ]);

        $html = view('pdf.report', [
            'order' => LabOrder::with([
                'patient',
                'referralPartner',
                'secondaryReferralPartner',
                'collectionCentre',
                'orderTests.test.testDepartment',
                'orderTests.test.reportSections',
                'orderTests.test.matrixColumns',
                'orderTests.test.referenceRanges',
                'orderTests.results.parameter.reportSection',
                'orderTests.results.parameter.referenceRanges',
                'orderTests.results.parameter.parameterTest.referenceRanges',
                'orderTests.results.matrixColumn',
            ])->find($order->id),
            'report' => $report,
            'version' => 1,
            'pathologist' => $this->pathologistUser,
            'comment' => null,
            'headerStyle' => null,
        ])->render();

        // Check that ALL groups are present in the report inline (no separate full-width table)
        $this->assertStringNotContainsString('Refer to table below', $html);
        $this->assertStringNotContainsString('Gender / Group', $html);
        $this->assertStringContainsString('inline-range-table', $html);
        $this->assertStringContainsString('width: 33%', $html);
        $this->assertStringContainsString('width: 40%', $html);
        $this->assertStringContainsString('Male', $html);
        $this->assertStringContainsString('&lt; 0.1', $html);
        $this->assertStringContainsString('Female', $html);
        $this->assertStringContainsString('20–24 years', $html);
        $this->assertStringContainsString('1.5–11.5', $html);
        $this->assertStringContainsString('Premenopausal (&lt;50 years)', $html);
        $this->assertStringContainsString('0.5–4', $html);
        $this->assertStringContainsString('Postmenopausal (&gt;50 years)', $html);
        $this->assertStringContainsString('PCOS', $html);
        $this->assertStringContainsString('&gt; 10', $html);

        // Verify DomPDF renders cleanly without errors
        $pdfOutput = ReportRenderingService::renderPdf($order, $report)->output();
        $this->assertStringStartsWith('%PDF-', $pdfOutput);
    }

    public function test_single_range_test_renders_plainly_without_grouping_while_multi_range_renders_inline(): void
    {
        $tsh = Test::create([
            'test_name' => 'TSH',
            'test_code' => 'TSH_' . uniqid(),
            'test_department_id' => $this->deptBiochemistry->id,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'uIU/mL',
            'price' => 400,
            'is_active' => true,
        ]);

        ReferenceRange::create([
            'test_id' => $tsh->id,
            'gender' => 'all',
            'reference_type' => 'between',
            'normal_min' => 0.3,
            'normal_max' => 4.55,
        ]);

        $patient = Patient::create([
            'patient_id' => 'P-TSH-' . uniqid(),
            'name' => 'Mrs. Plain Range',
            'gender' => 'female',
            'age' => 30,
            'registered_by' => $this->adminUser->id,
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-TSH-' . uniqid(),
            'patient_id' => $patient->id,
            'status' => 'released',
            'payment_status' => 'paid',
            'total_amount' => 400,
            'paid_amount' => 400,
            'created_by' => $this->adminUser->id,
        ]);

        $ot = OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $tsh->id,
            'price' => 400,
            'status' => 'completed',
            'result_status' => 'verified',
        ]);

        Result::create([
            'order_test_id' => $ot->id,
            'value' => '3.35',
            'unit' => 'uIU/mL',
            'flag' => 'normal',
            'normal_range' => '0.3–4.55',
        ]);

        $report = Report::create([
            'lab_order_id' => $order->id,
            'version' => 1,
            'is_final' => true,
            'verified_by' => $this->pathologistUser->id,
            'verified_at' => now(),
        ]);

        $html = view('pdf.report', [
            'order' => LabOrder::with([
                'patient',
                'referralPartner',
                'secondaryReferralPartner',
                'collectionCentre',
                'orderTests.test.testDepartment',
                'orderTests.test.reportSections',
                'orderTests.test.matrixColumns',
                'orderTests.test.referenceRanges',
                'orderTests.results.parameter.reportSection',
                'orderTests.results.parameter.referenceRanges',
                'orderTests.results.parameter.parameterTest.referenceRanges',
                'orderTests.results.matrixColumn',
            ])->find($order->id),
            'report' => $report,
            'version' => 1,
            'pathologist' => $this->pathologistUser,
            'comment' => null,
            'headerStyle' => null,
        ])->render();

        $this->assertStringContainsString('0.3–4.55', $html);
        $this->assertStringNotContainsString('<table class="inline-range-table"', $html);
        $this->assertStringNotContainsString('Refer to table below', $html);
    }

    public function test_abnormal_flags_still_use_applicable_patient_range(): void
    {
        $test = Test::create([
            'test_name' => 'Serum Creatinine Check',
            'test_code' => 'CREAT_CHK_' . uniqid(),
            'test_department_id' => $this->deptBiochemistry->id,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'mg/dL',
            'price' => 200,
            'is_active' => true,
        ]);

        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'male',
            'reference_type' => 'less_than',
            'normal_max' => 1.4,
        ]);

        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'female',
            'reference_type' => 'less_than',
            'normal_max' => 1.2,
        ]);

        $malePatient = Patient::create([
            'patient_id' => 'P-M-' . uniqid(),
            'name' => 'Mr. John',
            'gender' => 'male',
            'age' => 35,
            'registered_by' => $this->adminUser->id,
            'phone' => '9876543212',
        ]);

        $orderMale = LabOrder::create([
            'order_number' => 'ORD-M-' . uniqid(),
            'patient_id' => $malePatient->id,
            'status' => 'released',
            'payment_status' => 'paid',
            'total_amount' => 200,
            'paid_amount' => 200,
            'created_by' => $this->adminUser->id,
        ]);

        $orderTestMale = OrderTest::create([
            'lab_order_id' => $orderMale->id,
            'test_id' => $test->id,
            'price' => 200,
            'status' => 'pending',
            'result_status' => 'pending',
        ]);

        $resultMale = Result::create([
            'order_test_id' => $orderTestMale->id,
            'value' => '1.30',
            'unit' => 'mg/dL',
            'flag' => 'normal',
        ]);

        // For a male patient, 1.30 is normal (< 1.4)
        $rangeMale = $resultMale->matchingRange('male', 35);
        $this->assertNotNull($rangeMale);
        $this->assertEquals('male', $rangeMale->gender);
        $this->assertFalse($resultMale->isAutomaticAbnormal('male', 35));

        // For a female patient, 1.30 would be abnormal (< 1.2)
        $rangeFemale = $resultMale->matchingRange('female', 35);
        $this->assertNotNull($rangeFemale);
        $this->assertEquals('female', $rangeFemale->gender);
        $this->assertTrue($resultMale->isAutomaticAbnormal('female', 35));
    }
}
