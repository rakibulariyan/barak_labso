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
use App\Services\ReferenceRangeFormatter;
use App\Services\ReportRenderingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CompactInlineReferenceRangeTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $pathologistUser;
    protected TestDepartment $deptBiochemistry;
    protected TestDepartment $deptHematology;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator', 'is_active' => true]);
        $pathoRole = Role::firstOrCreate(['slug' => 'pathologist'], ['name' => 'Pathologist', 'is_active' => true]);

        $this->adminUser = User::where('status', 'active')->whereHas('roles', fn($q) => $q->where('slug', 'admin'))->first()
            ?: User::factory()->create(['status' => 'active']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->pathologistUser = User::whereHas('roles', fn($q) => $q->where('slug', 'pathologist'))->first()
            ?: User::factory()->create(['status' => 'active']);
        $this->pathologistUser->roles()->syncWithoutDetaching([$pathoRole->id]);

        $this->deptBiochemistry = TestDepartment::firstOrCreate(
            ['code' => 'BIO'],
            ['name' => 'Biochemistry', 'is_active' => true, 'sort_order' => 1]
        );
        $this->deptHematology = TestDepartment::firstOrCreate(
            ['code' => 'HEM'],
            ['name' => 'Hematology', 'is_active' => true, 'sort_order' => 2]
        );
    }

    protected function makeOrderWithPatient(string $gender = 'female', int $age = 28): array
    {
        $patient = Patient::create([
            'patient_id' => 'P-COMP-' . uniqid(),
            'name' => 'Test Patient ' . uniqid(),
            'gender' => $gender,
            'age' => $age,
            'registered_by' => $this->adminUser->id,
            'phone' => '9876500000',
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-COMP-' . uniqid(),
            'patient_id' => $patient->id,
            'status' => 'released',
            'payment_status' => 'paid',
            'total_amount' => 1000,
            'paid_amount' => 1000,
            'created_by' => $this->adminUser->id,
        ]);

        return [$patient, $order];
    }

    public function test_single_unrestricted_range_renders_plain_without_labels(): void
    {
        $test = Test::create([
            'test_name' => 'Fasting Blood Glucose',
            'test_code' => 'FBS_' . uniqid(),
            'test_department_id' => $this->deptBiochemistry->id,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'mg/dL',
            'price' => 150,
            'is_active' => true,
        ]);

        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'all',
            'reference_type' => 'between',
            'normal_min' => 70,
            'normal_max' => 100,
        ]);

        [, $order] = $this->makeOrderWithPatient('male', 35);
        $ot = OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $test->id,
            'price' => 150,
            'status' => 'completed',
            'result_status' => 'verified',
        ]);

        $res = Result::create([
            'order_test_id' => $ot->id,
            'value' => '88',
            'unit' => 'mg/dL',
            'flag' => 'normal',
            'normal_range' => '70–100',
        ]);

        $res->load('orderTest.test.referenceRanges');
        $prepared = ReferenceRangeFormatter::prepare($res);

        $this->assertSame('plain', $prepared['mode']);
        $this->assertSame('70–100', $prepared['text']);
        $this->assertSame(['70–100'], $prepared['lines']);
    }

    public function test_male_and_female_ranges_render_on_separate_lines(): void
    {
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
            'reference_type' => 'between',
            'normal_min' => 0.7,
            'normal_max' => 1.4,
        ]);
        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'female',
            'reference_type' => 'between',
            'normal_min' => 0.6,
            'normal_max' => 1.3,
        ]);

        [, $order] = $this->makeOrderWithPatient('male', 30);
        $ot = OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $test->id,
            'price' => 200,
            'status' => 'completed',
            'result_status' => 'verified',
        ]);

        $res = Result::create([
            'order_test_id' => $ot->id,
            'value' => '1.0',
            'unit' => 'mg/dL',
            'flag' => 'normal',
            'normal_range' => '0.7–1.4',
        ]);

        $res->load('orderTest.test.referenceRanges');
        $prepared = ReferenceRangeFormatter::prepare($res);

        $this->assertSame('inline_lines', $prepared['mode']);
        $this->assertSame(['Male: 0.7–1.4', 'Female: 0.6–1.3'], $prepared['lines']);
    }

    public function test_multiple_age_ranges_under_same_gender_render_comma_separated_inline_with_compact_units(): void
    {
        $test = Test::create([
            'test_name' => 'AMH',
            'test_code' => 'AMH_COMP_' . uniqid(),
            'test_department_id' => $this->deptBiochemistry->id,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'ng/mL',
            'price' => 1200,
            'is_active' => true,
        ]);

        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'male',
            'reference_type' => 'between',
            'normal_min' => 1.43,
            'normal_max' => 11.6,
        ]);

        $femaleBands = [
            [20, 24, 1.66, 9.48],
            [25, 29, 1.18, 9.16],
            [30, 34, 0.67, 7.55],
            [35, 39, 0.78, 5.24],
        ];
        foreach ($femaleBands as [$min, $max, $nMin, $nMax]) {
            ReferenceRange::create([
                'test_id' => $test->id,
                'gender' => 'female',
                'age_min' => $min,
                'age_max' => $max,
                'age_unit' => 'years',
                'reference_type' => 'between',
                'normal_min' => $nMin,
                'normal_max' => $nMax,
            ]);
        }

        [, $order] = $this->makeOrderWithPatient('female', 27);
        $ot = OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $test->id,
            'price' => 1200,
            'status' => 'completed',
            'result_status' => 'verified',
        ]);

        $res = Result::create([
            'order_test_id' => $ot->id,
            'value' => '3.4',
            'unit' => 'ng/mL',
            'flag' => 'normal',
            'normal_range' => '1.18–9.16',
        ]);

        $res->load('orderTest.test.referenceRanges');
        $prepared = ReferenceRangeFormatter::prepare($res);

        $this->assertSame('inline_lines', $prepared['mode']);
        $this->assertSame([
            'Male: 1.43–11.6',
            'Female: 20–24 Y: 1.66–9.48, 25–29 Y: 1.18–9.16, 30–34 Y: 0.67–7.55, 35–39 Y: 0.78–5.24',
        ], $prepared['lines']);
    }

    public function test_coexisting_unrestricted_and_specific_age_ranges_distinguish_general(): void
    {
        $test = Test::create([
            'test_name' => 'Prolactin',
            'test_code' => 'PRL_' . uniqid(),
            'test_department_id' => $this->deptBiochemistry->id,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'ng/mL',
            'price' => 600,
            'is_active' => true,
        ]);

        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'female',
            'reference_type' => 'between',
            'normal_min' => 4.79,
            'normal_max' => 23.3,
        ]);
        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'female',
            'age_group_label' => 'Pregnant (3rd Trimester)',
            'reference_type' => 'between',
            'normal_min' => 95.0,
            'normal_max' => 473.0,
        ]);

        [, $order] = $this->makeOrderWithPatient('female', 29);
        $ot = OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $test->id,
            'price' => 600,
            'status' => 'completed',
            'result_status' => 'verified',
        ]);

        $res = Result::create([
            'order_test_id' => $ot->id,
            'value' => '15.2',
            'unit' => 'ng/mL',
            'flag' => 'normal',
            'normal_range' => '4.79–23.3',
        ]);

        $res->load('orderTest.test.referenceRanges');
        $prepared = ReferenceRangeFormatter::prepare($res);

        $this->assertSame('inline_lines', $prepared['mode']);
        $this->assertSame([
            'Female: General: 4.79–23.3, Pregnant (3rd Trimester): 95–473',
        ], $prepared['lines']);
    }

    public function test_consolidated_pdf_with_amh_prolactin_cbc_lft_kft_renders_cleanly_across_templates_and_modes(): void
    {
        [, $order] = $this->makeOrderWithPatient('female', 26);

        // 1. AMH (single with male + multiple female age ranges)
        $amh = Test::create([
            'test_name' => 'Anti-Mullerian Hormone (AMH)',
            'test_code' => 'AMH_FULL_' . uniqid(),
            'test_department_id' => $this->deptBiochemistry->id,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'ng/mL',
            'price' => 1500,
            'is_active' => true,
        ]);
        ReferenceRange::create(['test_id' => $amh->id, 'gender' => 'male', 'reference_type' => 'between', 'normal_min' => 1.43, 'normal_max' => 11.6]);
        ReferenceRange::create(['test_id' => $amh->id, 'gender' => 'female', 'age_min' => 20, 'age_max' => 24, 'age_unit' => 'years', 'reference_type' => 'between', 'normal_min' => 1.66, 'normal_max' => 9.48]);
        ReferenceRange::create(['test_id' => $amh->id, 'gender' => 'female', 'age_min' => 25, 'age_max' => 29, 'age_unit' => 'years', 'reference_type' => 'between', 'normal_min' => 1.18, 'normal_max' => 9.16]);
        $otAmh = OrderTest::create(['lab_order_id' => $order->id, 'test_id' => $amh->id, 'price' => 1500, 'status' => 'completed', 'result_status' => 'verified']);
        Result::create(['order_test_id' => $otAmh->id, 'value' => '3.5', 'unit' => 'ng/mL', 'flag' => 'normal']);

        // 2. Prolactin (single with General + Pregnant)
        $prl = Test::create([
            'test_name' => 'Prolactin',
            'test_code' => 'PRL_FULL_' . uniqid(),
            'test_department_id' => $this->deptBiochemistry->id,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'ng/mL',
            'price' => 550,
            'is_active' => true,
        ]);
        ReferenceRange::create(['test_id' => $prl->id, 'gender' => 'male', 'reference_type' => 'between', 'normal_min' => 4.04, 'normal_max' => 15.2]);
        ReferenceRange::create(['test_id' => $prl->id, 'gender' => 'female', 'reference_type' => 'between', 'normal_min' => 4.79, 'normal_max' => 23.3]);
        ReferenceRange::create(['test_id' => $prl->id, 'gender' => 'female', 'age_group_label' => 'Pregnant', 'reference_type' => 'between', 'normal_min' => 80, 'normal_max' => 400]);
        $otPrl = OrderTest::create(['lab_order_id' => $order->id, 'test_id' => $prl->id, 'price' => 550, 'status' => 'completed', 'result_status' => 'verified']);
        Result::create(['order_test_id' => $otPrl->id, 'value' => '14.0', 'unit' => 'ng/mL', 'flag' => 'normal']);

        // 3. CBC (parameterized)
        $cbc = Test::create([
            'test_name' => 'Complete Blood Count (CBC)',
            'test_code' => 'CBC_FULL_' . uniqid(),
            'test_department_id' => $this->deptHematology->id,
            'test_type' => 'parameterized',
            'result_type' => 'numeric',
            'price' => 400,
            'is_active' => true,
        ]);
        $hbParam = TestParameter::create(['test_id' => $cbc->id, 'parameter_name' => 'Hemoglobin', 'unit' => 'g/dL', 'result_type' => 'numeric', 'sort_order' => 1]);
        ReferenceRange::create(['test_parameter_id' => $hbParam->id, 'gender' => 'male', 'reference_type' => 'between', 'normal_min' => 13.0, 'normal_max' => 17.0]);
        ReferenceRange::create(['test_parameter_id' => $hbParam->id, 'gender' => 'female', 'reference_type' => 'between', 'normal_min' => 12.0, 'normal_max' => 15.5]);

        $wbcParam = TestParameter::create(['test_id' => $cbc->id, 'parameter_name' => 'Total WBC Count', 'unit' => '/uL', 'result_type' => 'numeric', 'sort_order' => 2]);
        ReferenceRange::create(['test_parameter_id' => $wbcParam->id, 'gender' => 'all', 'reference_type' => 'between', 'normal_min' => 4000, 'normal_max' => 11000]);

        $otCbc = OrderTest::create(['lab_order_id' => $order->id, 'test_id' => $cbc->id, 'price' => 400, 'status' => 'completed', 'result_status' => 'verified']);
        Result::create(['order_test_id' => $otCbc->id, 'test_parameter_id' => $hbParam->id, 'value' => '11.2', 'unit' => 'g/dL', 'flag' => 'low']);
        Result::create(['order_test_id' => $otCbc->id, 'test_parameter_id' => $wbcParam->id, 'value' => '7500', 'unit' => '/uL', 'flag' => 'normal']);

        // 4. LFT (parameterized)
        $lft = Test::create([
            'test_name' => 'Liver Function Test (LFT)',
            'test_code' => 'LFT_FULL_' . uniqid(),
            'test_department_id' => $this->deptBiochemistry->id,
            'test_type' => 'parameterized',
            'result_type' => 'numeric',
            'price' => 700,
            'is_active' => true,
        ]);
        $altParam = TestParameter::create(['test_id' => $lft->id, 'parameter_name' => 'SGPT (ALT)', 'unit' => 'U/L', 'result_type' => 'numeric', 'sort_order' => 1]);
        ReferenceRange::create(['test_parameter_id' => $altParam->id, 'gender' => 'male', 'reference_type' => 'less_than', 'normal_max' => 41]);
        ReferenceRange::create(['test_parameter_id' => $altParam->id, 'gender' => 'female', 'reference_type' => 'less_than', 'normal_max' => 33]);
        $otLft = OrderTest::create(['lab_order_id' => $order->id, 'test_id' => $lft->id, 'price' => 700, 'status' => 'completed', 'result_status' => 'verified']);
        Result::create(['order_test_id' => $otLft->id, 'test_parameter_id' => $altParam->id, 'value' => '24', 'unit' => 'U/L', 'flag' => 'normal']);

        // 5. KFT (parameterized)
        $kft = Test::create([
            'test_name' => 'Kidney Function Test (KFT)',
            'test_code' => 'KFT_FULL_' . uniqid(),
            'test_department_id' => $this->deptBiochemistry->id,
            'test_type' => 'parameterized',
            'result_type' => 'numeric',
            'price' => 650,
            'is_active' => true,
        ]);
        $creatParam = TestParameter::create(['test_id' => $kft->id, 'parameter_name' => 'Serum Creatinine', 'unit' => 'mg/dL', 'result_type' => 'numeric', 'sort_order' => 1]);
        ReferenceRange::create(['test_parameter_id' => $creatParam->id, 'gender' => 'male', 'reference_type' => 'between', 'normal_min' => 0.7, 'normal_max' => 1.4]);
        ReferenceRange::create(['test_parameter_id' => $creatParam->id, 'gender' => 'female', 'reference_type' => 'between', 'normal_min' => 0.6, 'normal_max' => 1.3]);
        $otKft = OrderTest::create(['lab_order_id' => $order->id, 'test_id' => $kft->id, 'price' => 650, 'status' => 'completed', 'result_status' => 'verified']);
        Result::create(['order_test_id' => $otKft->id, 'test_parameter_id' => $creatParam->id, 'value' => '0.9', 'unit' => 'mg/dL', 'flag' => 'normal']);

        $report = Report::create([
            'lab_order_id' => $order->id,
            'version' => 1,
            'is_final' => true,
            'verified_by' => $this->pathologistUser->id,
            'verified_at' => now(),
        ]);

        // Verify across templates and modes
        foreach (['classic_medical', 'corporate_medical', 'minimal_medical'] as $template) {
            Setting::set('report_letterhead_template', $template);
            foreach (['letterhead', 'with_header', 'without_header'] as $mode) {
                $pdfOutput = ReportRenderingService::renderPdf($order, $report, null, $mode)->output();
                $this->assertStringStartsWith('%PDF-', $pdfOutput, "Failed PDF for {$template} / {$mode}");
            }
        }
    }
}
