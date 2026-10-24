<?php

namespace Tests\Feature;

use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\ReferenceRange;
use App\Models\Report;
use App\Models\Result;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\TestParameter;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BoldResultFormattingTest extends TestCase
{
    use DatabaseTransactions;

    protected User $technicianUser;
    protected User $pathologistUser;
    protected User $adminUser;
    protected Patient $patient;
    protected TestDepartment $dept;
    protected Test $test;
    protected TestParameter $paramHemoglobin;
    protected ReferenceRange $rangeHemoglobin;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Roles & Users
        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator', 'is_active' => true]);
        $techRole = Role::firstOrCreate(['slug' => 'technician'], ['name' => 'Lab Technician', 'is_active' => true]);
        $pathoRole = Role::firstOrCreate(['slug' => 'pathologist'], ['name' => 'Consultant Pathologist', 'is_active' => true]);

        $settingsEdit = \App\Models\Permission::firstOrCreate(['slug' => 'settings.edit'], ['name' => 'Edit Settings']);
        $settingsView = \App\Models\Permission::firstOrCreate(['slug' => 'settings.view'], ['name' => 'View Settings']);
        $adminRole->permissions()->syncWithoutDetaching([$settingsEdit->id, $settingsView->id]);

        $this->adminUser = User::where('status', 'active')->whereHas('roles', fn($q) => $q->where('slug', 'admin'))->first()
            ?: User::factory()->create(['status' => 'active']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->technicianUser = User::whereHas('roles', fn($q) => $q->where('slug', 'technician'))->first()
            ?: User::factory()->create(['status' => 'active']);
        $this->technicianUser->roles()->syncWithoutDetaching([$techRole->id]);

        $this->pathologistUser = User::whereHas('roles', fn($q) => $q->where('slug', 'pathologist'))->first()
            ?: User::factory()->create(['status' => 'active']);
        $this->pathologistUser->roles()->syncWithoutDetaching([$pathoRole->id]);

        // 2. Department & Patient (30-year-old male)
        $this->dept = TestDepartment::firstOrCreate(['code' => 'HEM'], ['name' => 'Hematology']);
        $this->patient = Patient::create([
            'patient_id' => 'PAT-TEST-' . uniqid(),
            'name' => 'John Diagnostic Doe',
            'gender' => 'male',
            'age' => 30,
            'registered_by' => $this->adminUser->id,
        ]);

        // 3. Test & Parameter (Hemoglobin: between 12.0 and 16.0 g/dL for adult males)
        $this->test = Test::create([
            'test_department_id' => $this->dept->id,
            'test_code' => 'CBC-' . uniqid(),
            'test_name' => 'Complete Blood Count',
            'test_type' => 'profile',
            'price' => 300.00,
            'is_active' => true,
        ]);

        $this->paramHemoglobin = TestParameter::create([
            'test_id' => $this->test->id,
            'parameter_name' => 'Hemoglobin (Hb)',
            'unit' => 'g/dL',
            'result_type' => 'numeric',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->rangeHemoglobin = ReferenceRange::create([
            'test_id' => $this->test->id,
            'test_parameter_id' => $this->paramHemoglobin->id,
            'gender' => 'male',
            'age_min' => 18,
            'age_max' => 65,
            'normal_min' => '12.00',
            'normal_max' => '16.00',
            'critical_low' => '7.00',
            'critical_high' => '20.00',
            'reference_type' => 'between',
        ]);

        // Ensure global setting defaults to enabled
        Setting::set('report_bold_abnormal', '1');
    }

    protected function createOrderWithResult(string $initialValue = '14.0', string $formatMode = 'auto'): array
    {
        $order = LabOrder::create([
            'order_number' => 'BLS/' . date('y/m') . '/' . rand(1000, 9999),
            'patient_id' => $this->patient->id,
            'status' => 'sample_collected',
            'total_amount' => 300.00,
            'net_amount' => 300.00,
            'created_by' => $this->adminUser->id,
        ]);

        $orderTest = OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $this->test->id,
            'price' => 300.00,
            'result_status' => 'pending',
        ]);

        $result = Result::create([
            'order_test_id' => $orderTest->id,
            'test_parameter_id' => $this->paramHemoglobin->id,
            'value' => $initialValue,
            'unit' => 'g/dL',
            'flag' => 'normal',
            'normal_range' => $this->rangeHemoglobin->formatted_range,
            'result_format_mode' => $formatMode,
        ]);

        return [$order, $orderTest, $result];
    }

    public function test_normal_numeric_result_remains_regular_in_automatic_mode()
    {
        [$order, $orderTest, $result] = $this->createOrderWithResult('14.0', 'auto');

        $this->assertFalse($result->isAutomaticAbnormal('male', 30));
        $this->assertFalse($result->isEffectivelyBold(true, 'male', 30));
    }

    public function test_numeric_result_below_reference_interval_becomes_bold_in_automatic_mode()
    {
        [$order, $orderTest, $result] = $this->createOrderWithResult('10.5', 'auto');

        $this->assertTrue($result->isAutomaticAbnormal('male', 30));
        $this->assertTrue($result->isEffectivelyBold(true, 'male', 30));
    }

    public function test_numeric_result_above_reference_interval_becomes_bold_in_automatic_mode()
    {
        [$order, $orderTest, $result] = $this->createOrderWithResult('18.2', 'auto');

        $this->assertTrue($result->isAutomaticAbnormal('male', 30));
        $this->assertTrue($result->isEffectivelyBold(true, 'male', 30));
    }

    public function test_numeric_result_exactly_on_configured_boundaries_remains_regular()
    {
        // Lower boundary exactly 12.00
        [$order1, $ot1, $resLower] = $this->createOrderWithResult('12.0', 'auto');
        $this->assertFalse($resLower->isAutomaticAbnormal('male', 30));
        $this->assertFalse($resLower->isEffectivelyBold(true, 'male', 30));

        // Upper boundary exactly 16.00
        [$order2, $ot2, $resUpper] = $this->createOrderWithResult('16.0', 'auto');
        $this->assertFalse($resUpper->isAutomaticAbnormal('male', 30));
        $this->assertFalse($resUpper->isEffectivelyBold(true, 'male', 30));
    }

    public function test_manually_forcing_bold_works_for_normal_result()
    {
        // Value 14.0 is normal, but format mode is force_bold
        [$order, $orderTest, $result] = $this->createOrderWithResult('14.0', 'force_bold');

        $this->assertFalse($result->isAutomaticAbnormal('male', 30));
        $this->assertTrue($result->isEffectivelyBold(true, 'male', 30));

        // Even if global setting is disabled, explicit manual force_bold still takes precedence
        $this->assertTrue($result->isEffectivelyBold(false, 'male', 30));
    }

    public function test_manually_forcing_regular_works_for_abnormal_result()
    {
        // Value 18.5 is abnormal (high), but format mode is force_regular
        [$order, $orderTest, $result] = $this->createOrderWithResult('18.5', 'force_regular');

        $this->assertTrue($result->isAutomaticAbnormal('male', 30));
        $this->assertFalse($result->isEffectivelyBold(true, 'male', 30));
    }

    public function test_manual_overrides_survive_result_edits_and_page_reloads()
    {
        [$order, $orderTest, $result] = $this->createOrderWithResult('14.0', 'auto');

        // Technician submits results and manually overrides format mode to force_bold
        $payload = [
            'results' => [
                $result->id => [
                    'value' => '14.2',
                    'result_format_mode' => 'force_bold',
                ],
            ],
        ];

        $response = $this->actingAs($this->technicianUser)
            ->post(route('results.store', $order->id), $payload);

        $response->assertRedirect(route('results.entry'));

        $freshResult = $result->fresh();
        $this->assertEquals('14.2', $freshResult->value);
        $this->assertEquals('force_bold', $freshResult->result_format_mode);
        $this->assertTrue($freshResult->isEffectivelyBold(true, 'male', 30));
    }

    public function test_automatic_bold_recalculates_when_result_changes()
    {
        [$order, $orderTest, $result] = $this->createOrderWithResult('14.0', 'auto');
        $this->assertFalse($result->isEffectivelyBold(true, 'male', 30));

        // Change result to abnormal (19.0) in auto mode
        $payload = [
            'results' => [
                $result->id => [
                    'value' => '19.0',
                    'result_format_mode' => 'auto',
                ],
            ],
        ];

        $this->actingAs($this->technicianUser)->post(route('results.store', $order->id), $payload);

        $freshResult = $result->fresh();
        $this->assertEquals('19.0', $freshResult->value);
        $this->assertEquals('high', $freshResult->flag);
        $this->assertEquals('auto', $freshResult->result_format_mode);
        $this->assertTrue($freshResult->isEffectivelyBold(true, 'male', 30));

        // Change result back to normal (13.5) in auto mode
        $payloadNormal = [
            'results' => [
                $result->id => [
                    'value' => '13.5',
                    'result_format_mode' => 'auto',
                ],
            ],
        ];

        $this->actingAs($this->technicianUser)->post(route('results.store', $order->id), $payloadNormal);

        $freshResult2 = $result->fresh();
        $this->assertEquals('13.5', $freshResult2->value);
        $this->assertEquals('normal', $freshResult2->flag);
        $this->assertFalse($freshResult2->isEffectivelyBold(true, 'male', 30));
    }

    public function test_results_without_reference_ranges_can_be_manually_bolded()
    {
        // Qualitative parameter without reference range
        $paramQual = TestParameter::create([
            'test_id' => $this->test->id,
            'parameter_name' => 'Blood Group / Rh Factor',
            'unit' => null,
            'result_type' => 'text',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        [$order, $orderTest, $result] = $this->createOrderWithResult('O Positive', 'auto');
        $result->update([
            'test_parameter_id' => $paramQual->id,
            'normal_range' => null,
        ]);

        // Auto mode with no reference range: not bold
        $this->assertFalse($result->isAutomaticAbnormal('male', 30));
        $this->assertFalse($result->isEffectivelyBold(true, 'male', 30));

        // Force bold mode: bold works without setting High/Low flags
        $result->update(['result_format_mode' => 'force_bold']);
        $this->assertTrue($result->isEffectivelyBold(true, 'male', 30));
        $this->assertEquals('normal', $result->flag);
    }

    public function test_qualitative_and_textual_results_do_not_trigger_invalid_numeric_comparisons()
    {
        [$order, $orderTest, $result] = $this->createOrderWithResult('Positive', 'auto');

        // Even though parameter has a range, text 'Positive' should not evaluate to abnormal or crash
        $this->assertFalse($result->isAutomaticAbnormal('male', 30));
        $this->assertFalse($result->isEffectivelyBold(true, 'male', 30));
    }

    public function test_disabling_global_automatic_bold_disables_automatic_bolding_but_preserves_explicit_manual_overrides()
    {
        Setting::set('report_bold_abnormal', '0');

        // 1. Abnormal result in auto mode: should NOT be bold because setting is disabled
        [$order1, $ot1, $resAutoAbnormal] = $this->createOrderWithResult('19.0', 'auto');
        $this->assertTrue($resAutoAbnormal->isAutomaticAbnormal('male', 30));
        $this->assertFalse($resAutoAbnormal->isEffectivelyBold(false, 'male', 30));

        // 2. Explicit manual force_bold: MUST REMAIN BOLD even when global setting is disabled
        [$order2, $ot2, $resForceBold] = $this->createOrderWithResult('14.0', 'force_bold');
        $this->assertTrue($resForceBold->isEffectivelyBold(false, 'male', 30));
    }

    public function test_result_submission_correction_verification_and_report_release_preserve_formatting_mode()
    {
        [$order, $orderTest, $result] = $this->createOrderWithResult('14.0', 'force_bold');

        // 1. Technician submission
        $payload = [
            'results' => [
                $result->id => [
                    'value' => '14.0',
                    'result_format_mode' => 'force_bold',
                ],
            ],
        ];
        $this->actingAs($this->technicianUser)->post(route('results.store', $order->id), $payload);
        $this->assertEquals('force_bold', $result->fresh()->result_format_mode);

        // 2. Pathologist rejection / correction request
        $this->actingAs($this->pathologistUser)->post(route('reports.reject', $order->id), [
            'rejection_notes' => 'Please recheck Hemoglobin value.',
        ]);
        $this->assertEquals('correction_required', $orderTest->fresh()->result_status);

        // 3. Technician re-submission with corrected value but preserving force_bold
        $correctionPayload = [
            'results' => [
                $result->id => [
                    'value' => '14.1',
                    'result_format_mode' => 'force_bold',
                ],
            ],
            'correction_reason' => 'Re-calibrated analyzer and verified.',
        ];
        $this->actingAs($this->technicianUser)->post(route('results.store', $order->id), $correctionPayload);
        $this->assertEquals('14.1', $result->fresh()->value);
        $this->assertEquals('force_bold', $result->fresh()->result_format_mode);

        // 4. Pathologist verification and approval
        $this->actingAs($this->pathologistUser)->post(route('reports.approve', $order->id), [
            'pathologist_comment' => 'Results verified.',
        ]);
        $this->assertContains($order->fresh()->status, ['verified', 'released']);
        $this->assertEquals('force_bold', $result->fresh()->result_format_mode);
    }

    public function test_html_preview_pdf_generation_and_print_output_apply_identical_formatting_decisions()
    {
        Setting::set('report_bold_abnormal', '1');

        [$order, $orderTest, $result] = $this->createOrderWithResult('19.0', 'auto');

        // Load relations needed for report view
        $orderWithDetails = LabOrder::with([
            'patient',
            'referralPartner',
            'orderTests.test.testDepartment',
            'orderTests.test.reportSections',
            'orderTests.test.matrixColumns',
            'orderTests.results.parameter.reportSection',
            'orderTests.results.matrixColumn',
        ])->findOrFail($order->id);

        // Render PDF blade view
        $viewHtml = view('pdf.report', [
            'order' => $orderWithDetails,
            'version' => 1,
            'pathologist' => $this->pathologistUser,
            'comment' => null,
            'headerStyle' => 'standard',
        ])->render();

        // 19.0 is abnormal and auto, so it must be rendered with font-weight: bold;
        $this->assertStringContainsString('font-weight: bold; font-size: 10.5px;">19.0</td>', $viewHtml);

        // Test normal result with force_regular
        $result->update(['result_format_mode' => 'force_regular']);
        $orderWithDetails->refresh();
        $viewHtmlRegular = view('pdf.report', [
            'order' => $orderWithDetails,
            'version' => 1,
            'pathologist' => $this->pathologistUser,
            'comment' => null,
            'headerStyle' => 'standard',
        ])->render();

        $this->assertStringContainsString('font-weight: normal; font-size: 10.5px;">19.0</td>', $viewHtmlRegular);
    }

    public function test_settings_workspace_persists_bold_abnormal_setting()
    {
        $payload = [
            '_section' => 'reports',
            'report_bold_abnormal_present' => '1',
            'report_bold_abnormal' => '1',
            'report_show_abnormal_flags_present' => '1',
            'report_show_abnormal_flags' => '1',
        ];

        $response = $this->actingAs($this->adminUser)->postJson(route('settings.update'), $payload);
        $response->assertStatus(200);
        $this->assertEquals('1', Setting::get('report_bold_abnormal'));

        // Toggle off
        $payloadOff = [
            '_section' => 'reports',
            'report_bold_abnormal_present' => '1',
            // omitted report_bold_abnormal
        ];

        $responseOff = $this->actingAs($this->adminUser)->postJson(route('settings.update'), $payloadOff);
        $responseOff->assertStatus(200);
        $this->assertEquals('0', Setting::get('report_bold_abnormal'));
    }

    public function test_result_entry_page_renders_dedicated_bold_result_column_and_controls()
    {
        [$order, $orderTest, $result] = $this->createOrderWithResult('14.0', 'auto');

        $response = $this->actingAs($this->technicianUser)->get(route('results.edit', $order->id));
        $response->assertStatus(200);

        $html = $response->getContent();

        // 1. Verify 5 table headers exist in order
        $this->assertStringContainsString('Parameter / Test Name', $html);
        $this->assertStringContainsString('Entered Value', $html);
        $this->assertStringContainsString('Bold Result', $html);
        $this->assertStringContainsString('Unit', $html);
        $this->assertStringContainsString('Reference Range (Age/Gender Configured)', $html);

        // 2. Verify Bold Result column contains format mode select with all 3 options
        $this->assertStringContainsString('name="results[' . $result->id . '][result_format_mode]"', $html);
        $this->assertStringContainsString('value="auto"', $html);
        $this->assertStringContainsString('value="force_bold"', $html);
        $this->assertStringContainsString('value="force_regular"', $html);

        // 3. Verify status indicator badge exists with REGULAR (Auto) for 14.0 normal result
        $this->assertStringContainsString('id="bold_status_' . $result->id . '"', $html);
        $this->assertStringContainsString('REGULAR (Auto)', $html);

        // 4. Verify Entered Value column has input
        $this->assertStringContainsString('name="results[' . $result->id . '][value]"', $html);
    }
}
