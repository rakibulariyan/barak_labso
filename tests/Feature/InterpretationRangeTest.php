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
use App\Services\InterpretationService;
use App\Services\ReferenceRangeFormatter;
use App\Services\ReportRenderingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class InterpretationRangeTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $pathologistUser;
    protected TestDepartment $deptBiochemistry;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator', 'is_active' => true]);
        $pathoRole = Role::firstOrCreate(['slug' => 'pathologist'], ['name' => 'Pathologist', 'is_active' => true]);

        $permEdit = Permission::firstOrCreate(['slug' => 'settings.edit'], ['name' => 'Edit Settings', 'module' => 'Settings']);
        $permView = Permission::firstOrCreate(['slug' => 'settings.view'], ['name' => 'View Settings', 'module' => 'Settings']);
        $permVerify = Permission::firstOrCreate(['slug' => 'reports.verify'], ['name' => 'Verify Reports', 'module' => 'Reports']);
        $permResult = Permission::firstOrCreate(['slug' => 'results.enter'], ['name' => 'Enter Results', 'module' => 'Laboratory']);

        $adminRole->permissions()->syncWithoutDetaching([$permEdit->id, $permView->id, $permVerify->id, $permResult->id]);

        $this->adminUser = User::where('status', 'active')->whereHas('roles', fn ($q) => $q->where('slug', 'admin'))->first()
            ?: User::factory()->create(['status' => 'active']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->pathologistUser = User::whereHas('roles', fn ($q) => $q->where('slug', 'pathologist'))->first()
            ?: User::factory()->create(['status' => 'active']);
        $this->pathologistUser->roles()->syncWithoutDetaching([$pathoRole->id]);

        $this->deptBiochemistry = TestDepartment::firstOrCreate(
            ['code' => 'BIO'],
            ['name' => 'Biochemistry', 'is_active' => true, 'sort_order' => 1]
        );
    }

    protected function createTest(string $name = 'HbA1c', string $type = 'single'): Test
    {
        return Test::create([
            'test_name' => $name,
            'test_code' => 'INT_' . uniqid(),
            'test_department_id' => $this->deptBiochemistry->id,
            'test_type' => $type,
            'result_type' => 'numeric',
            'unit' => '%',
            'price' => 500,
            'is_active' => true,
            'auto_interpretation_enabled' => true,
        ]);
    }

    public function test_can_save_bounded_open_ended_decimal_and_negative_interpretation_ranges(): void
    {
        $test = $this->createTest('Z-Score / HbA1c');

        $response = $this->actingAs($this->adminUser)->post(route('tests.save-range', 'test-' . $test->id), [
            'gender' => 'all',
            'reference_type' => 'interpretation',
            'auto_interpretation_enabled' => '1',
            'interpretations' => [
                ['normal_min' => null, 'min_operator' => '>=', 'normal_max' => -2.5, 'max_operator' => '<', 'interpretation_label' => 'Severe Deficit'],
                ['normal_min' => -2.5, 'min_operator' => '>=', 'normal_max' => 4, 'max_operator' => '<', 'interpretation_label' => 'Low'],
                ['normal_min' => 4, 'min_operator' => '>=', 'normal_max' => 6, 'max_operator' => '<', 'interpretation_label' => 'Excellent'],
                ['normal_min' => 6, 'min_operator' => '>=', 'normal_max' => 8, 'max_operator' => '<', 'interpretation_label' => 'Good Control'],
                ['normal_min' => 8, 'min_operator' => '>=', 'normal_max' => null, 'max_operator' => '<=', 'interpretation_label' => 'Action Suggested'],
            ],
        ]);

        $response->assertRedirect(route('tests.show', $test->id));
        $response->assertSessionHas('success');
        $this->assertCount(5, $test->fresh()->referenceRanges);

        $lines = ReferenceRangeFormatter::prepare((object) ['configured_ranges' => $test->fresh()->referenceRanges])['lines'];
        $this->assertSame([
            '<-2.5: Severe Deficit',
            '≥-2.5 to <4: Low',
            '≥4 to <6: Excellent',
            '≥6 to <8: Good Control',
            '≥8: Action Suggested',
        ], $lines);
    }

    public function test_rejects_overlapping_duplicate_and_invalid_boundary_intervals(): void
    {
        $test = $this->createTest('Overlap Test');

        // Overlapping at boundary 6 (<= 6 and >= 6)
        $resOverlap = $this->actingAs($this->adminUser)->post(route('tests.save-range', 'test-' . $test->id), [
            'gender' => 'all',
            'reference_type' => 'interpretation',
            'interpretations' => [
                ['normal_min' => 4, 'min_operator' => '>=', 'normal_max' => 6, 'max_operator' => '<=', 'interpretation_label' => 'A'],
                ['normal_min' => 6, 'min_operator' => '>=', 'normal_max' => 8, 'max_operator' => '<', 'interpretation_label' => 'B'],
            ],
        ]);
        $resOverlap->assertSessionHasErrors('interpretations');
        $this->assertCount(0, $test->fresh()->referenceRanges);

        // Invalid boundary: min > max
        $resInvalid = $this->actingAs($this->adminUser)->post(route('tests.save-range', 'test-' . $test->id), [
            'gender' => 'all',
            'reference_type' => 'interpretation',
            'interpretations' => [
                ['normal_min' => 10, 'min_operator' => '>=', 'normal_max' => 5, 'max_operator' => '<=', 'interpretation_label' => 'Bad'],
            ],
        ]);
        $resInvalid->assertSessionHasErrors('interpretations');

        // Duplicate interval
        $resDup = $this->actingAs($this->adminUser)->post(route('tests.save-range', 'test-' . $test->id), [
            'gender' => 'all',
            'reference_type' => 'interpretation',
            'interpretations' => [
                ['normal_min' => 4, 'min_operator' => '>=', 'normal_max' => 6, 'max_operator' => '<', 'interpretation_label' => 'A'],
                ['normal_min' => 4, 'min_operator' => '>=', 'normal_max' => 6, 'max_operator' => '<', 'interpretation_label' => 'B'],
            ],
        ]);
        $resDup->assertSessionHasErrors('interpretations');
    }

    public function test_warns_about_uncovered_intervals(): void
    {
        $validation = InterpretationService::validateIntervals([
            ['normal_min' => 4, 'min_operator' => '>=', 'normal_max' => 6, 'max_operator' => '<', 'interpretation_label' => 'Excellent'],
            ['normal_min' => 6.5, 'min_operator' => '>', 'normal_max' => 14, 'max_operator' => '<', 'interpretation_label' => 'Action Suggested'],
        ]);

        $this->assertEmpty($validation['errors']);
        $this->assertCount(3, $validation['warnings']);
        $this->assertStringContainsString('Uncovered lower interval', $validation['warnings'][0]);
        $this->assertStringContainsString('Uncovered gap between 6 and 6.5', $validation['warnings'][1]);
        $this->assertStringContainsString('Uncovered upper interval', $validation['warnings'][2]);
    }

    public function test_boundary_matching_unmatched_conflict_disabled_and_demographics(): void
    {
        $test = $this->createTest('Boundary Test');

        // Adult female ranges
        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'female',
            'age_min' => 18,
            'age_max' => 65,
            'reference_type' => 'interpretation',
            'normal_min' => 4,
            'min_operator' => '>=',
            'normal_max' => 6,
            'max_operator' => '<',
            'interpretation_label' => 'Excellent',
            'sort_order' => 0,
        ]);
        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'female',
            'age_min' => 18,
            'age_max' => 65,
            'reference_type' => 'interpretation',
            'normal_min' => 6,
            'min_operator' => '>=',
            'normal_max' => 8,
            'max_operator' => '<',
            'interpretation_label' => 'Good Control',
            'sort_order' => 1,
        ]);
        // Pediatric all-gender range
        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'all',
            'age_min' => 0,
            'age_max' => 17,
            'reference_type' => 'interpretation',
            'normal_min' => 4,
            'min_operator' => '>=',
            'normal_max' => 7.5,
            'max_operator' => '<',
            'interpretation_label' => 'Pediatric Target',
            'sort_order' => 0,
        ]);

        $ranges = $test->fresh()->referenceRanges;

        // Exact boundary checks for female 30y
        $this->assertSame('Excellent', InterpretationService::matchResultValue(4, $ranges, 'female', 30)['label']);
        $this->assertSame('Excellent', InterpretationService::matchResultValue(5.999, $ranges, 'female', 30)['label']);
        $this->assertSame('Good Control', InterpretationService::matchResultValue(6, $ranges, 'female', 30)['label']);

        // Unmatched value (outside 4..8) -> null
        $unmatched = InterpretationService::matchResultValue(8.0, $ranges, 'female', 30);
        $this->assertFalse($unmatched['matched']);
        $this->assertSame('unmatched', $unmatched['status']);
        $this->assertNull($unmatched['label']);

        // Pediatric age check
        $this->assertSame('Pediatric Target', InterpretationService::matchResultValue(6.5, $ranges, 'female', 10)['label']);

        // Disabled auto-interpretation
        $disabled = InterpretationService::matchResultValue(5.0, $ranges, 'female', 30, false);
        $this->assertFalse($disabled['matched']);
        $this->assertSame('disabled', $disabled['status']);
        $this->assertNull($disabled['label']);

        // Conflict (if overlapping rows exist in DB, never arbitrarily pick one)
        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'female',
            'age_min' => 18,
            'age_max' => 65,
            'reference_type' => 'interpretation',
            'normal_min' => 5,
            'min_operator' => '>=',
            'normal_max' => 7,
            'max_operator' => '<=',
            'interpretation_label' => 'Conflicting Label',
            'sort_order' => 2,
        ]);
        $conflict = InterpretationService::matchResultValue(5.5, $test->fresh()->referenceRanges, 'female', 30);
        $this->assertFalse($conflict['matched']);
        $this->assertSame('conflict', $conflict['status']);
        $this->assertNull($conflict['label']);
    }

    public function test_interpretation_is_logically_independent_from_abnormal_and_critical_flags(): void
    {
        $test = $this->createTest('HbA1c Independence');

        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'all',
            'reference_type' => 'interpretation',
            'normal_min' => 8,
            'min_operator' => '>=',
            'normal_max' => 14,
            'max_operator' => '<',
            'critical_high' => 15,
            'interpretation_label' => 'Action Suggested',
            'interpretation_flag' => null, // No optional clinical flag
            'sort_order' => 0,
        ]);

        $patient = Patient::create([
            'patient_id' => 'P-INT-' . uniqid(),
            'name' => 'Patient Independence',
            'gender' => 'male',
            'age' => 45,
            'registered_by' => $this->adminUser->id,
            'phone' => '9876543210',
        ]);
        $order = LabOrder::create([
            'order_number' => 'ORD-INT-' . uniqid(),
            'patient_id' => $patient->id,
            'status' => 'sample_collected',
            'payment_status' => 'paid',
            'total_amount' => 500,
            'paid_amount' => 500,
            'created_by' => $this->adminUser->id,
        ]);
        $ot = OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $test->id,
            'price' => 500,
            'status' => 'sample_collected',
            'result_status' => 'pending',
        ]);
        $result = Result::create([
            'order_test_id' => $ot->id,
            'value' => '9.2',
            'unit' => '%',
            'flag' => 'normal',
        ]);

        // Save via ResultController
        $this->actingAs($this->adminUser)->post(route('results.store', $order->id), [
            'results' => [
                $result->id => ['value' => '9.2'],
            ],
        ])->assertRedirect();

        $fresh = $result->fresh();
        $this->assertSame('Action Suggested', $fresh->interpretation);
        // Interpretation label alone must NOT mark the result as abnormal!
        $this->assertSame('normal', $fresh->flag);
        $this->assertFalse($fresh->isAutomaticAbnormal('male', 45));

        // Critical high alert still works independently
        $this->actingAs($this->adminUser)->post(route('results.store', $order->id), [
            'results' => [
                $result->id => ['value' => '16.0'],
            ],
        ])->assertRedirect();

        $freshCrit = $result->fresh();
        $this->assertSame('critical_high', $freshCrit->flag);
        $this->assertTrue($freshCrit->isAutomaticAbnormal('male', 45));
    }

    public function test_pdf_renders_interpretation_intervals_plainly_and_respects_show_interpretation_setting(): void
    {
        $single = $this->createTest('HbA1c');
        ReferenceRange::create([
            'test_id' => $single->id, 'gender' => 'all', 'reference_type' => 'interpretation',
            'normal_min' => 4, 'min_operator' => '>=', 'normal_max' => 6, 'max_operator' => '<',
            'interpretation_label' => 'Excellent', 'sort_order' => 0,
        ]);
        ReferenceRange::create([
            'test_id' => $single->id, 'gender' => 'all', 'reference_type' => 'interpretation',
            'normal_min' => 6, 'min_operator' => '>=', 'normal_max' => 8, 'max_operator' => '<',
            'interpretation_label' => 'Good Control', 'sort_order' => 1,
        ]);
        ReferenceRange::create([
            'test_id' => $single->id, 'gender' => 'all', 'reference_type' => 'interpretation',
            'normal_min' => 8, 'min_operator' => '>=', 'normal_max' => 14, 'max_operator' => '<',
            'interpretation_label' => 'Action Suggested', 'sort_order' => 2,
        ]);

        $paramTest = $this->createTest('Diabetes Panel', 'parameterized');
        $param = TestParameter::create([
            'test_id' => $paramTest->id, 'parameter_name' => 'Estimated Average Glucose',
            'unit' => 'mg/dL', 'result_type' => 'numeric', 'sort_order' => 1, 'auto_interpretation_enabled' => true,
        ]);
        ReferenceRange::create([
            'test_parameter_id' => $param->id, 'gender' => 'all', 'reference_type' => 'interpretation',
            'normal_min' => null, 'normal_max' => 126, 'max_operator' => '<',
            'interpretation_label' => 'Optimal Control', 'sort_order' => 0,
        ]);
        ReferenceRange::create([
            'test_parameter_id' => $param->id, 'gender' => 'all', 'reference_type' => 'interpretation',
            'normal_min' => 126, 'min_operator' => '>=', 'normal_max' => null,
            'interpretation_label' => 'Elevated Average', 'sort_order' => 1,
        ]);

        $patient = Patient::create([
            'patient_id' => 'P-PDF-INT-' . uniqid(),
            'name' => 'PDF Interpretation Patient',
            'gender' => 'female',
            'age' => 40,
            'registered_by' => $this->adminUser->id,
            'phone' => '9876543299',
        ]);
        $order = LabOrder::create([
            'order_number' => 'ORD-PDF-INT-' . uniqid(),
            'patient_id' => $patient->id,
            'status' => 'released',
            'payment_status' => 'paid',
            'total_amount' => 1000,
            'paid_amount' => 1000,
            'created_by' => $this->adminUser->id,
        ]);

        $ot1 = OrderTest::create(['lab_order_id' => $order->id, 'test_id' => $single->id, 'price' => 500, 'status' => 'completed', 'result_status' => 'verified']);
        Result::create(['order_test_id' => $ot1->id, 'value' => '6.5', 'unit' => '%', 'flag' => 'normal', 'interpretation' => 'Good Control']);

        $ot2 = OrderTest::create(['lab_order_id' => $order->id, 'test_id' => $paramTest->id, 'price' => 500, 'status' => 'completed', 'result_status' => 'verified']);
        Result::create(['order_test_id' => $ot2->id, 'test_parameter_id' => $param->id, 'value' => '140', 'unit' => 'mg/dL', 'flag' => 'normal', 'interpretation' => 'Elevated Average']);

        $report = Report::create([
            'lab_order_id' => $order->id,
            'version' => 1,
            'is_final' => true,
            'verified_by' => $this->pathologistUser->id,
            'verified_at' => now(),
        ]);

        $loadedOrder = LabOrder::with([
            'patient', 'referralPartner', 'secondaryReferralPartner', 'collectionCentre',
            'orderTests.test.testDepartment', 'orderTests.test.reportSections',
            'orderTests.test.matrixColumns', 'orderTests.test.referenceRanges',
            'orderTests.results.parameter.reportSection', 'orderTests.results.parameter.referenceRanges',
            'orderTests.results.parameter.parameterTest.referenceRanges', 'orderTests.results.matrixColumn',
        ])->find($order->id);

        // With show interpretation enabled
        Setting::set('report_show_interpretation', '1');
        $htmlShown = view('pdf.report', [
            'order' => $loadedOrder, 'report' => $report, 'version' => 1,
            'pathologist' => $this->pathologistUser, 'comment' => null, 'headerStyle' => null,
        ])->render();

        $this->assertStringNotContainsString('inline-range-table', $htmlShown);
        $this->assertStringNotContainsString('All Ages', $htmlShown);
        $this->assertStringContainsString('≥4 to &lt;6: Excellent<br>≥6 to &lt;8: Good Control<br>≥8 to &lt;14: Action Suggested', $htmlShown);
        $this->assertStringContainsString('Interpretation: Good Control', $htmlShown);
        $this->assertStringContainsString('Interpretation: Elevated Average', $htmlShown);

        // With show interpretation disabled
        Setting::set('report_show_interpretation', '0');
        $htmlHidden = view('pdf.report', [
            'order' => $loadedOrder, 'report' => $report, 'version' => 1,
            'pathologist' => $this->pathologistUser, 'comment' => null, 'headerStyle' => null,
        ])->render();
        $this->assertStringNotContainsString('Interpretation: Good Control', $htmlHidden);

        // Actual PDF generation across templates & modes
        Setting::set('report_show_interpretation', '1');
        foreach (['classic_medical', 'corporate_medical', 'minimal_medical'] as $template) {
            Setting::set('report_letterhead_template', $template);
            foreach (['letterhead', 'with_header', 'without_header'] as $mode) {
                $pdfBytes = ReportRenderingService::renderPdf($order, $report, null, $mode)->output();
                $this->assertStringStartsWith('%PDF-', $pdfBytes);
            }
        }
    }
}
