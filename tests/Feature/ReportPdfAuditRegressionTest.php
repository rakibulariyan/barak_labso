<?php

namespace Tests\Feature;

use App\Models\LabOrder;
use App\Models\MatrixColumn;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\ReferenceRange;
use App\Models\Report;
use App\Models\ReportSection;
use App\Models\Result;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\TestParameter;
use App\Models\User;
use App\Services\ReportRenderingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportPdfAuditRegressionTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $pathologistUser;
    protected TestDepartment $deptBio;
    protected TestDepartment $deptHem;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator', 'is_active' => true]);
        $pathoRole = Role::firstOrCreate(['slug' => 'pathologist'], ['name' => 'Pathologist', 'is_active' => true]);

        $this->adminUser = User::where('status', 'active')->whereHas('roles', fn ($q) => $q->where('slug', 'admin'))->first()
            ?: User::factory()->create(['status' => 'active']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->pathologistUser = User::whereHas('roles', fn ($q) => $q->where('slug', 'pathologist'))->first()
            ?: User::factory()->create(['status' => 'active']);
        $this->pathologistUser->roles()->syncWithoutDetaching([$pathoRole->id]);

        $this->deptBio = TestDepartment::firstOrCreate(['code' => 'BIO'], ['name' => 'Biochemistry', 'is_active' => true, 'sort_order' => 1]);
        $this->deptHem = TestDepartment::firstOrCreate(['code' => 'HEM'], ['name' => 'Hematology', 'is_active' => true, 'sort_order' => 2]);
    }

    public function test_zero_value_unicode_glyphs_and_visibility_settings_in_pdf(): void
    {
        $patient = Patient::create([
            'patient_id' => 'P-AUD-' . uniqid(),
            'name' => 'Audit Unicode & Zero Patient',
            'gender' => 'male',
            'age' => 32,
            'registered_by' => $this->adminUser->id,
            'phone' => '9876543210',
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-AUD-' . uniqid(),
            'patient_id' => $patient->id,
            'status' => 'released',
            'payment_status' => 'paid',
            'total_amount' => 500,
            'paid_amount' => 500,
            'created_by' => $this->adminUser->id,
        ]);

        $test = Test::create([
            'test_name' => 'Glucose Zero & Unicode Test',
            'test_code' => 'GLUZ_' . uniqid(),
            'test_department_id' => $this->deptBio->id,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'µg/dL',
            'price' => 500,
            'is_active' => true,
        ]);

        ReferenceRange::create([
            'test_id' => $test->id,
            'gender' => 'all',
            'reference_type' => 'interpretation',
            'normal_min' => 0,
            'min_operator' => '>=',
            'normal_max' => 5,
            'max_operator' => '<',
            'interpretation_label' => 'Optimal ≤5',
            'sort_order' => 0,
        ]);

        $ot = OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $test->id,
            'price' => 500,
            'status' => 'completed',
            'result_status' => 'verified',
        ]);

        Result::create([
            'order_test_id' => $ot->id,
            'value' => '0',
            'unit' => 'µg/dL',
            'flag' => 'normal',
            'interpretation' => 'Optimal ≤5',
        ]);

        $report = Report::create([
            'lab_order_id' => $order->id,
            'version' => 1,
            'status' => 'released',
            'is_final' => true,
            'verified_by' => $this->pathologistUser->id,
            'verified_at' => now(),
        ]);

        // Verify DejaVu Sans font and zero value preservation
        // Verify report_show_doctor_info = 0 hides Referral Doctor & Centre while keeping Authorized Signatory independent
        Setting::set('report_show_doctor_info', '0');
        Setting::set('report_show_signature', '1');
        Setting::set('signatory_name', 'Dr. Independent Signatory');
        $loadedOrder2 = LabOrder::with(['patient', 'referralPartner', 'collectionCentre'])->find($order->id);
        $loadedOrder2->setRelation('orderTests', ReportRenderingService::getEligibleOrderTests($order));
        $htmlNoDocInfo = view('pdf.report', [
            'order' => $loadedOrder2,
            'report' => $report,
            'version' => 1,
            'pathologist' => $this->pathologistUser,
            'comment' => null,
            'headerStyle' => null,
            'reportSettings' => Setting::pluck('value', 'key')->all(),
        ])->render();
        $this->assertStringNotContainsString('Main Diagnostic Lab', $htmlNoDocInfo);
        $this->assertStringContainsString('Dr. Independent Signatory', $htmlNoDocInfo);

        Setting::set('report_show_doctor_info', '1');
        Setting::set('report_show_ref_range', '1');
        $pdf = ReportRenderingService::renderPdf($order, $report);
        $bytes = $pdf->output();
        $this->assertStringStartsWith('%PDF-', $bytes);
        $this->assertStringContainsString('DejaVuSans', $bytes);

        // Verify report_show_ref_range = 0 hides Reference Range column
        Setting::set('report_show_ref_range', '0');
        $loadedOrder = LabOrder::with(['patient', 'referralPartner', 'collectionCentre'])->find($order->id);
        $loadedOrder->setRelation('orderTests', ReportRenderingService::getEligibleOrderTests($order));
        $htmlNoRef = view('pdf.report', [
            'order' => $loadedOrder,
            'report' => $report,
            'version' => 1,
            'pathologist' => $this->pathologistUser,
            'comment' => null,
            'headerStyle' => null,
        ])->render();
        $this->assertStringNotContainsString('>Reference Range<', $htmlNoRef);
        $this->assertStringContainsString('>0<', $htmlNoRef);

        // Verify report_show_doctor_info = 0 hides Referral Doctor & Centre while keeping Authorized Signatory independent
        Setting::set('report_show_doctor_info', '0');
        Setting::set('report_show_signature', '1');
        Setting::set('signatory_name', 'Dr. Independent Signatory');
        $loadedOrder2 = LabOrder::with(['patient', 'referralPartner', 'collectionCentre'])->find($order->id);
        $loadedOrder2->setRelation('orderTests', ReportRenderingService::getEligibleOrderTests($order));
        $htmlNoDocInfo = view('pdf.report', [
            'order' => $loadedOrder2,
            'report' => $report,
            'version' => 1,
            'pathologist' => $this->pathologistUser,
            'comment' => null,
            'headerStyle' => null,
            'reportSettings' => Setting::pluck('value', 'key')->all(),
        ])->render();
        $this->assertStringNotContainsString('Main Diagnostic Lab', $htmlNoDocInfo);
        $this->assertStringContainsString('Dr. Independent Signatory', $htmlNoDocInfo);

        Setting::set('report_show_doctor_info', '1');
        Setting::set('report_show_ref_range', '1');
    }

    public function test_large_order_50_investigations_renders_with_bounded_queries_and_clean_pdf(): void
    {
        $patient = Patient::create([
            'patient_id' => 'P-50-' . uniqid(),
            'name' => 'Fifty Investigations Patient With A Very Long Full Name For Wrapping Verification',
            'gender' => 'female',
            'age' => 45,
            'registered_by' => $this->adminUser->id,
            'phone' => '9876543211',
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-50-' . uniqid(),
            'patient_id' => $patient->id,
            'status' => 'released',
            'payment_status' => 'paid',
            'total_amount' => 10000,
            'paid_amount' => 10000,
            'created_by' => $this->adminUser->id,
        ]);

        // Create 50 single tests + 1 parameterized profile + 1 matrix test
        for ($i = 1; $i <= 50; $i++) {
            $t = Test::create([
                'test_name' => "Audit Investigation #{$i}",
                'test_code' => 'AUD_' . $i . '_' . uniqid(),
                'test_department_id' => $i % 2 === 0 ? $this->deptBio->id : $this->deptHem->id,
                'test_type' => 'single',
                'result_type' => 'numeric',
                'unit' => 'mg/dL',
                'price' => 200,
                'is_active' => true,
            ]);
            ReferenceRange::create([
                'test_id' => $t->id,
                'gender' => 'all',
                'reference_type' => 'between',
                'normal_min' => 10,
                'normal_max' => 100,
            ]);
            $ot = OrderTest::create([
                'lab_order_id' => $order->id,
                'test_id' => $t->id,
                'price' => 200,
                'status' => 'completed',
                'result_status' => 'verified',
            ]);
            Result::create([
                'order_test_id' => $ot->id,
                'value' => (string) (20 + $i),
                'unit' => 'mg/dL',
                'flag' => 'normal',
            ]);
        }

        // Add Widal-like matrix test
        $matrix = Test::create([
            'test_name' => 'Widal Agglutination Test',
            'test_code' => 'WID_' . uniqid(),
            'test_department_id' => $this->deptHem->id,
            'test_type' => 'parameterized',
            'report_type' => 'matrix',
            'result_type' => 'text',
            'price' => 300,
            'is_active' => true,
        ]);
        $sec = ReportSection::create(['test_id' => $matrix->id, 'name' => 'SLIDE / TUBE AGGLUTINATION', 'display_order' => 1]);
        $col1 = MatrixColumn::create(['test_id' => $matrix->id, 'header_name' => '1:40', 'display_order' => 1]);
        $col2 = MatrixColumn::create(['test_id' => $matrix->id, 'header_name' => '1:80', 'display_order' => 2]);
        $p1 = TestParameter::create(['test_id' => $matrix->id, 'report_section_id' => $sec->id, 'parameter_name' => 'Salmonella Typhi O', 'result_type' => 'text', 'sort_order' => 1]);
        $otMat = OrderTest::create(['lab_order_id' => $order->id, 'test_id' => $matrix->id, 'price' => 300, 'status' => 'completed', 'result_status' => 'verified']);
        Result::create(['order_test_id' => $otMat->id, 'test_parameter_id' => $p1->id, 'matrix_column_id' => $col1->id, 'value' => '+', 'flag' => 'normal']);
        Result::create(['order_test_id' => $otMat->id, 'test_parameter_id' => $p1->id, 'matrix_column_id' => $col2->id, 'value' => '-', 'flag' => 'normal']);

        $report = Report::create([
            'lab_order_id' => $order->id,
            'version' => 1,
            'status' => 'released',
            'is_final' => true,
            'verified_by' => $this->pathologistUser->id,
            'verified_at' => now(),
        ]);

        // Measure SQL query count during PDF rendering
        DB::enableQueryLog();
        DB::flushQueryLog();
        $pdfOutput = ReportRenderingService::renderPdf($order, $report)->output();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $this->assertStringStartsWith('%PDF-', $pdfOutput);
        // Should be well under 30 queries even for 50+ tests (no per-row N+1 ReferenceRange/Setting queries)
        $this->assertLessThan(35, count($queries), 'Unexpected N+1 queries detected: ' . count($queries));
    }

    public function test_without_header_mode_completely_suppresses_footer_and_disclaimer_while_preserving_qr_and_signature(): void
    {
        $patient = Patient::create([
            'patient_id' => 'P-AUD7-' . uniqid(),
            'name' => 'AUD-07 Print Mode Patient',
            'gender' => 'male',
            'age' => 38,
            'registered_by' => $this->adminUser->id,
            'phone' => '9876543219',
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-AUD7-' . uniqid(),
            'patient_id' => $patient->id,
            'status' => 'released',
            'payment_status' => 'paid',
            'total_amount' => 500,
            'paid_amount' => 500,
            'created_by' => $this->adminUser->id,
        ]);

        for ($i = 1; $i <= 35; $i++) {
            $t = Test::create([
                'test_name' => "AUD-07 MultiPage Test #{$i}",
                'test_code' => 'A7_' . $i . '_' . uniqid(),
                'test_department_id' => $this->deptBio->id,
                'test_type' => 'single',
                'result_type' => 'numeric',
                'unit' => 'mg/dL',
                'price' => 100,
                'is_active' => true,
            ]);
            $ot = OrderTest::create([
                'lab_order_id' => $order->id,
                'test_id' => $t->id,
                'price' => 100,
                'status' => 'completed',
                'result_status' => 'verified',
            ]);
            Result::create([
                'order_test_id' => $ot->id,
                'value' => (string) (50 + $i),
                'unit' => 'mg/dL',
                'flag' => 'normal',
            ]);
        }

        $report = Report::create([
            'lab_order_id' => $order->id,
            'version' => 1,
            'status' => 'released',
            'is_final' => true,
            'verified_by' => $this->pathologistUser->id,
            'verified_at' => now(),
        ]);

        // Enable all footer, disclaimer, contact, QR, and signature settings
        Setting::set('report_footer_enabled', '1');
        Setting::set('report_footer_show_disclaimer', '1');
        Setting::set('report_footer_show_contact', '1');
        Setting::set('report_footer_show_accent_line', '1');
        Setting::set('report_footer_show_page_number', '1');
        Setting::set('report_footer', 'This is an electronically verified laboratory report. Clinical correlation is advised.');
        Setting::set('report_show_qr_code', '1');
        Setting::set('report_online_access_enabled', '1');
        Setting::set('report_show_signature', '1');
        Setting::set('signatory_name', 'Dr. Audit Pathologist');

        $loadedOrder = LabOrder::with(['patient', 'referralPartner', 'collectionCentre'])->find($order->id);
        $loadedOrder->setRelation('orderTests', ReportRenderingService::getEligibleOrderTests($order));

        // 1. without_header mode MUST suppress entire footer & disclaimer, while keeping QR + Signature
        $htmlWithoutHeader = view('pdf.report', [
            'order' => $loadedOrder,
            'report' => $report,
            'version' => 1,
            'pathologist' => $this->pathologistUser,
            'comment' => null,
            'headerStyle' => 'without_header',
        ])->render();

        $this->assertStringNotContainsString('<footer class="page-footer">', $htmlWithoutHeader);
        $this->assertStringNotContainsString('This is an electronically verified laboratory report. Clinical correlation is advised.', $htmlWithoutHeader);
        $this->assertStringContainsString('Scan for Report', $htmlWithoutHeader);
        $this->assertStringContainsString('Dr. Audit Pathologist', $htmlWithoutHeader);

        // 2. with_header and letterhead_report modes MUST render footer & disclaimer when enabled
        foreach (['with_header', 'letterhead_report'] as $mode) {
            $htmlMode = view('pdf.report', [
                'order' => $loadedOrder,
                'report' => $report,
                'version' => 1,
                'pathologist' => $this->pathologistUser,
                'comment' => null,
                'headerStyle' => $mode,
            ])->render();
            $this->assertStringContainsString('<footer class="page-footer">', $htmlMode, "Missing footer in {$mode}");
            $this->assertStringContainsString('This is an electronically verified laboratory report. Clinical correlation is advised.', $htmlMode, "Missing disclaimer in {$mode}");
        }

        // 3. Disabling disclaimer in letterhead_report hides disclaimer text
        Setting::set('report_footer_show_disclaimer', '0');
        $htmlNoDisclaimer = view('pdf.report', [
            'order' => $loadedOrder,
            'report' => $report,
            'version' => 1,
            'pathologist' => $this->pathologistUser,
            'comment' => null,
            'headerStyle' => 'letterhead_report',
        ])->render();
        $this->assertStringNotContainsString('This is an electronically verified laboratory report. Clinical correlation is advised.', $htmlNoDisclaimer);
        Setting::set('report_footer_show_disclaimer', '1');

        // 4. Generate actual multi-page PDFs across all 3 print modes and inspect decompressed PDF text streams
        foreach (['without_header', 'with_header', 'letterhead_report'] as $mode) {
            $pdfBytes = ReportRenderingService::renderPdf($order, $report, null, $mode)->output();
            $this->assertStringStartsWith('%PDF-', $pdfBytes, "Invalid PDF in {$mode}");

            $decodedText = '';
            if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdfBytes, $matches)) {
                foreach ($matches[1] as $rawStream) {
                    $uncompressed = @gzuncompress($rawStream);
                    if ($uncompressed !== false) {
                        $decodedText .= str_replace("\x00", '', $uncompressed) . "\n";
                    } else {
                        $decodedText .= str_replace("\x00", '', $rawStream) . "\n";
                    }
                }
            }

            if ($mode === 'without_header') {
                $this->assertStringNotContainsString('electronically verified laboratory report', $decodedText);
                $this->assertStringContainsString('Scan for Report', $decodedText);
                $this->assertStringContainsString('Dr. Audit Pathologist', $decodedText);
            } else {
                $this->assertStringContainsString('electronically verified laboratory report', $decodedText);
                $this->assertStringContainsString('Page 1 of 2', $decodedText);
                $this->assertStringContainsString('Page 2 of 2', $decodedText);
            }
        }
    }
}
