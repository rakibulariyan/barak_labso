<?php

namespace Tests\Feature;

use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Report;
use App\Models\ReportShare;
use App\Models\Result;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DynamicLetterheadAndQrReportTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $nonAdminUser;
    protected Patient $patient;
    protected LabOrder $order;
    protected Report $report;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('lab_name', 'Barak Advanced Pathology & Diagnostics Centre', 'identity', 'text');
        Setting::set('lab_tagline', 'ISO 15189:2022 Accredited Clinical Reference Laboratory', 'identity', 'text');
        Setting::set('lab_address', '123 Medical Avenue, Suite 400, Diagnostic Complex', 'identity', 'text');
        Setting::set('lab_phone', '+91 98765 00001', 'identity', 'text');
        Setting::set('lab_email', 'reports@barakdiagnostics.test', 'identity', 'text');
        Setting::set('lab_website', 'https://barakdiagnostics.test', 'identity', 'text');
        Setting::set('lab_reg_number', 'REG/LAB/2026/0099', 'identity', 'text');
        Setting::set('signatory_name', 'Dr. A. K. Sharma', 'signatory', 'text');
        Setting::set('signatory_qualification', 'MBBS, MD (Pathology)', 'signatory', 'text');
        Setting::set('signatory_designation', 'Consultant Pathologist', 'signatory', 'text');
        Setting::set('signatory_reg_number', 'SMC-45678', 'signatory', 'text');

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator', 'is_active' => true]);
        foreach (['reports.view', 'reports.share', 'settings.view', 'settings.edit'] as $slug) {
            $perm = Permission::firstOrCreate(['slug' => $slug], ['name' => $slug, 'module' => 'System']);
            $adminRole->permissions()->syncWithoutDetaching([$perm->id]);
        }

        $this->adminUser = User::factory()->create(['status' => 'active']);
        $this->adminUser->roles()->sync([$adminRole->id]);

        $basicRole = Role::firstOrCreate(['slug' => 'basic_viewer'], ['name' => 'Basic Viewer', 'is_active' => true]);
        $this->nonAdminUser = User::factory()->create(['status' => 'active']);
        $this->nonAdminUser->roles()->sync([$basicRole->id]);

        $dept = TestDepartment::firstOrCreate(['code' => 'HEM'], ['name' => 'Hematology', 'is_active' => true]);
        $test = Test::create([
            'test_department_id' => $dept->id,
            'test_code' => 'CBC_' . uniqid(),
            'test_name' => 'Complete Blood Count',
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'g/dL',
            'price' => 300,
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'patient_id' => 'PAT-LH-' . uniqid(),
            'name' => 'Rahim Uddin',
            'gender' => 'male',
            'age' => 45,
            'mobile' => '+919876543219',
            'email' => 'rahim@example.com',
            'registered_by' => $this->adminUser->id,
        ]);

        $this->order = LabOrder::create([
            'order_number' => 'ORD-LH-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'released',
            'total_amount' => 300,
            'net_amount' => 300,
            'created_by' => $this->adminUser->id,
        ]);

        $ot = OrderTest::create([
            'lab_order_id' => $this->order->id,
            'test_id' => $test->id,
            'price' => 300,
            'status' => 'completed',
            'result_status' => 'verified',
        ]);

        Result::create([
            'order_test_id' => $ot->id,
            'value' => '14.2',
            'unit' => 'g/dL',
            'flag' => 'normal',
            'normal_range' => '13.0 - 17.0',
        ]);

        $this->report = Report::create([
            'lab_order_id' => $this->order->id,
            'version' => 1,
            'status' => 'released',
            'verified_by' => $this->adminUser->id,
            'verified_at' => now(),
            'released_by' => $this->adminUser->id,
            'released_at' => now(),
        ]);
    }

    public function test_all_three_printing_modes_generate_valid_a4_pdfs(): void
    {
        foreach (['letterhead_report', 'standard', 'without_header'] as $mode) {
            $res = $this->actingAs($this->adminUser)
                ->get(route('reports.pdf', ['id' => $this->order->id, 'header_style' => $mode]));

            $res->assertStatus(200);
            $this->assertEquals('application/pdf', $res->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF', $res->getContent());
        }
    }

    public function test_letterhead_html_renders_two_column_header_footer_qr_and_signature_and_respects_toggles(): void
    {
        Setting::set('report_header_style', 'letterhead_report', 'reports', 'text');
        Setting::set('report_header_enabled', '1', 'reports', 'text');
        Setting::set('report_footer_enabled', '1', 'reports', 'text');
        Setting::set('report_show_qr_code', '1', 'reports', 'text');
        Setting::set('report_qr_caption', 'Scan for Report', 'reports', 'text');
        Setting::set('report_online_access_enabled', '1', 'reports', 'text');
        Setting::set('report_show_signature', '1', 'reports', 'text');
        Setting::set('report_signature_enabled', '1', 'reports', 'text');

        $html = view('pdf.report', [
            'order' => $this->order->fresh(['patient', 'orderTests.test.testDepartment', 'orderTests.results']),
            'report' => $this->report,
            'version' => 1,
            'pathologist' => $this->adminUser,
            'comment' => null,
            'headerStyle' => 'letterhead_report',
        ])->render();

        $this->assertStringContainsString('Barak Advanced Pathology &amp; Diagnostics Centre', $html);
        $this->assertStringContainsString('REG/LAB/2026/0099', $html);
        $this->assertStringContainsString('Scan for Report', $html);
        $this->assertStringContainsString('Dr. A. K. Sharma', $html);
        $this->assertStringContainsString('MBBS, MD (Pathology)', $html);
        $this->assertStringContainsString('SMC-45678', $html);
        $this->assertStringContainsStringIgnoringCase('Authorized Signatory', $html);
        $this->assertStringContainsString('*** END OF REPORT ***', $html);

        // Now disable header, footer, QR, and signature independently
        Setting::set('report_header_enabled', '0', 'reports', 'text');
        Setting::set('report_footer_enabled', '0', 'reports', 'text');
        Setting::set('report_show_qr_code', '0', 'reports', 'text');
        Setting::set('report_show_signature', '0', 'reports', 'text');
        Setting::set('report_footer_show_end_of_report', '0', 'reports', 'text');

        $htmlDisabled = view('pdf.report', [
            'order' => $this->order->fresh(['patient', 'orderTests.test.testDepartment', 'orderTests.results']),
            'report' => $this->report,
            'version' => 1,
            'pathologist' => $this->adminUser,
            'comment' => null,
            'headerStyle' => 'letterhead_report',
        ])->render();

        $this->assertStringNotContainsString('REG/LAB/2026/0099', $htmlDisabled);
        $this->assertStringNotContainsString('Scan for Report', $htmlDisabled);
        $this->assertStringNotContainsString('Authorized Signatory', $htmlDisabled);
        $this->assertStringNotContainsString('*** END OF REPORT ***', $htmlDisabled);

        // Doctor name & designation still render when signature image is disabled
        Setting::set('report_show_signature', '1', 'reports', 'text');
        Setting::set('report_sig_show_image', '0', 'reports', 'text');
        Setting::set('report_signature_enabled', '0', 'reports', 'text');
        $htmlDocOnly = view('pdf.report', [
            'order' => $this->order->fresh(['patient', 'orderTests.test.testDepartment', 'orderTests.results']),
            'report' => $this->report,
            'version' => 1,
            'pathologist' => $this->adminUser,
            'comment' => null,
            'headerStyle' => 'letterhead_report',
        ])->render();

        $this->assertStringContainsString('Dr. A. K. Sharma', $htmlDocOnly);
        $this->assertStringContainsString('Consultant Pathologist', $htmlDocOnly);
        $this->assertStringNotContainsString('alt="Signature"', $htmlDocOnly);
    }

    public function test_qr_code_creates_version_bound_token_and_enforces_online_access_and_amendment_invalidation(): void
    {
        Setting::set('report_show_qr_code', '1', 'reports', 'text');
        Setting::set('report_online_access_enabled', '1', 'reports', 'text');

        // Render PDF to trigger QR token generation
        $this->actingAs($this->adminUser)
            ->get(route('reports.pdf', $this->order->id))
            ->assertStatus(200);

        $freshReport = $this->report->fresh();
        $this->assertNotEmpty($freshReport->qr_token);

        $token = $freshReport->qr_token;
        $this->get(route('shared-reports.short', ['token' => $token]))
            ->assertStatus(200)
            ->assertSee($this->order->order_number);

        // Disabling online report access blocks access server-side even with a valid token
        Setting::set('report_online_access_enabled', '0', 'reports', 'text');
        $this->get(route('shared-reports.short', ['token' => $token]))->assertStatus(410);
        $this->get(route('shared-reports.pdf', ['token' => $token]))->assertStatus(410);

        // Re-enable online access, then supersede the report -> token must be invalidated
        Setting::set('report_online_access_enabled', '1', 'reports', 'text');
        $this->report->update(['status' => 'superseded']);
        $this->get(route('shared-reports.short', ['token' => $token]))->assertStatus(410);
    }

    public function test_report_settings_persist_and_reset_and_require_authorization(): void
    {
        $this->actingAs($this->nonAdminUser)
            ->postJson(route('settings.update'), [
                '_section' => 'reports',
                'report_header_accent_color' => '#123456',
            ])
            ->assertStatus(403);

        $this->actingAs($this->adminUser)
            ->postJson(route('settings.update'), [
                '_section' => 'reports',
                'report_header_style' => 'letterhead_report',
                'report_header_accent_color' => '#1e3a8a',
                'report_qr_caption' => 'Scan for Verified Report',
                'report_header_enabled_present' => '1',
                'report_header_enabled' => '1',
                'report_online_access_enabled_present' => '1',
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertEquals('#1e3a8a', Setting::get('report_header_accent_color'));
        $this->assertEquals('Scan for Verified Report', Setting::get('report_qr_caption'));
        $this->assertEquals('0', Setting::get('report_online_access_enabled'));

        // Reset to defaults
        $this->actingAs($this->adminUser)
            ->postJson(route('settings.reports.reset'))
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertEquals('#0f4c81', Setting::get('report_header_accent_color'));
        $this->assertEquals('1', Setting::get('report_online_access_enabled'));
    }

    public function test_refinements_background_colors_reg_prefix_dedup_sample_types_and_unit_fallback(): void
    {
        Setting::set('report_header_bg_color', '#f0f9ff', 'reports', 'text');
        Setting::set('report_footer_bg_color', '#f8fafc', 'reports', 'text');
        Setting::set('lab_reg_number', 'Reg. No: LAB-2026-999', 'identity', 'text');
        Setting::set('signatory_reg_number', 'Reg. No: SMC-45678', 'signatory', 'text');
        Setting::set('report_qr_caption_position', 'beside', 'reports', 'text');

        $dept = TestDepartment::firstOrCreate(['code' => 'BIO'], ['name' => 'Biochemistry', 'is_active' => true]);
        $test2 = Test::create([
            'test_department_id' => $dept->id,
            'test_code' => 'LFT_' . uniqid(),
            'test_name' => 'Serum Bilirubin',
            'test_type' => 'single',
            'result_type' => 'numeric',
            'sample_type' => 'Serum, Blood',
            'unit' => '',
            'price' => 200,
            'is_active' => true,
        ]);

        $ot2 = OrderTest::create([
            'lab_order_id' => $this->order->id,
            'test_id' => $test2->id,
            'price' => 200,
            'status' => 'completed',
            'result_status' => 'verified',
        ]);

        $res2 = Result::create([
            'order_test_id' => $ot2->id,
            'value' => '0.9',
            'unit' => 'mg/dL',
            'flag' => 'normal',
            'normal_range' => '0.2 - 1.2',
        ]);

        // Unit fallback when test->unit is empty string
        $this->assertEquals('mg/dL', $res2->fresh()->display_unit);

        $html = view('pdf.report', [
            'order' => $this->order->fresh(['patient', 'orderTests.test.testDepartment', 'orderTests.results']),
            'report' => $this->report,
            'version' => 1,
            'pathologist' => $this->adminUser,
            'comment' => null,
            'headerStyle' => 'letterhead_report',
        ])->render();

        $this->assertStringContainsString('background-color: #f0f9ff', $html);
        $this->assertStringContainsString('background-color: #f8fafc', $html);
        $this->assertStringContainsString('Reg. No: LAB-2026-999', $html);
        $this->assertStringNotContainsString('Reg. No: Reg. No:', $html);
        $this->assertStringContainsString('Blood, Serum', $html);

        // Ensure actual PDF generation succeeds with these refinements
        $pdfRes = $this->actingAs($this->adminUser)
            ->get(route('reports.pdf', ['id' => $this->order->id, 'header_style' => 'letterhead_report']));
        $pdfRes->assertStatus(200);
        $this->assertStringStartsWith('%PDF', $pdfRes->getContent());
    }

    public function test_permanent_reserved_footer_zone_keeps_identical_margins_across_all_qr_and_signature_combinations(): void
    {
        $combos = [
            ['qr' => '1', 'sig' => '1'],
            ['qr' => '0', 'sig' => '1'],
            ['qr' => '1', 'sig' => '0'],
            ['qr' => '0', 'sig' => '0'],
        ];

        $margins = [];
        foreach ($combos as $c) {
            Setting::set('report_show_qr_code', $c['qr'], 'reports', 'text');
            Setting::set('report_online_access_enabled', '1', 'reports', 'text');
            Setting::set('report_show_signature', $c['sig'], 'reports', 'text');
            Setting::set('report_signature_enabled', $c['sig'], 'reports', 'text');

            $html = view('pdf.report', [
                'order' => $this->order->fresh(['patient', 'orderTests.test.testDepartment', 'orderTests.results']),
                'report' => $this->report,
                'version' => 1,
                'pathologist' => $this->adminUser,
                'comment' => null,
                'headerStyle' => 'letterhead_report',
            ])->render();

            preg_match('/margin-bottom:\s*([\d.]+mm);/', $html, $m);
            $this->assertNotEmpty($m[1] ?? null);
            $margins[] = $m[1];
        }

        // All 4 combinations must reserve the exact same bottom margin
        $this->assertCount(1, array_unique($margins), 'Reserved footer zone height must remain identical regardless of QR/signature toggles.');
    }

    public function test_multipage_pdf_renders_signature_only_on_final_page_qr_on_every_page_and_accurate_page_numbers(): void
    {
        Setting::set('report_header_style', 'letterhead_report', 'reports', 'text');
        Setting::set('report_letterhead_template', 'corporate_medical', 'reports', 'text');
        Setting::set('report_show_qr_code', '1', 'reports', 'text');
        Setting::set('report_online_access_enabled', '1', 'reports', 'text');
        Setting::set('report_show_signature', '1', 'reports', 'text');
        Setting::set('report_signature_enabled', '1', 'reports', 'text');
        Setting::set('report_footer_show_page_number', '1', 'reports', 'text');

        // Build enough profile tests to span 3+ pages
        $dept = TestDepartment::firstOrCreate(['code' => 'BIO'], ['name' => 'Biochemistry', 'is_active' => true]);
        for ($i = 1; $i <= 6; $i++) {
            $t = Test::create([
                'test_department_id' => $dept->id,
                'test_code' => 'PROF_' . $i . '_' . uniqid(),
                'test_name' => 'Comprehensive Metabolic Panel ' . $i,
                'test_type' => 'profile',
                'result_type' => 'numeric',
                'price' => 500,
                'is_active' => true,
            ]);
            $ot = OrderTest::create([
                'lab_order_id' => $this->order->id,
                'test_id' => $t->id,
                'price' => 500,
                'status' => 'completed',
                'result_status' => 'verified',
            ]);
            for ($p = 1; $p <= 8; $p++) {
                Result::create([
                    'order_test_id' => $ot->id,
                    'value' => (string) (50 + $p),
                    'unit' => 'mg/dL',
                    'flag' => 'normal',
                    'normal_range' => '40 - 120',
                ]);
            }
        }

        $res = $this->actingAs($this->adminUser)
            ->get(route('reports.pdf', ['id' => $this->order->id, 'header_style' => 'letterhead_report']));
        $res->assertStatus(200);
        $pdfBinary = $res->getContent();

        preg_match_all('/(\d+)\s+0\s+obj\s*<<\s*\/Type\s*\/Page\b(.*?)\bendobj/s', $pdfBinary, $pageObjs, PREG_SET_ORDER);
        $pageCount = count($pageObjs);
        $this->assertGreaterThanOrEqual(3, $pageCount, 'Report must span at least 3 pages.');

        foreach ($pageObjs as $idx => $pObj) {
            $pageNum = $idx + 1;
            preg_match('/\/Contents\s+(\d+)\s+0\s+R/', $pObj[2], $cm);
            $objStart = strpos($pdfBinary, $cm[1] . ' 0 obj');
            $objEnd = strpos($pdfBinary, 'endobj', $objStart);
            $chunk = substr($pdfBinary, $objStart, $objEnd - $objStart);
            $sPos = strpos($chunk, "stream\r\n");
            $offset = 8;
            if ($sPos === false) {
                $sPos = strpos($chunk, "stream\n");
                $offset = 7;
            }
            $ePos = strpos($chunk, 'endstream');
            $streamData = substr($chunk, $sPos + $offset, $ePos - ($sPos + $offset));
            $text = @gzuncompress($streamData) ?: $streamData;
            $text = str_replace("\x00", '', $text);

            $this->assertStringContainsString("Page {$pageNum} of {$pageCount}", $text, "Page {$pageNum} missing accurate page numbering.");
            $this->assertStringContainsString('Scan for Report', $text, "Page {$pageNum} missing QR caption.");

            if ($pageNum < $pageCount) {
                $this->assertStringNotContainsString('Dr. A. K. Sharma', $text, "Intermediate page {$pageNum} must NOT render doctor signature.");
                $this->assertStringNotContainsString('*** END OF REPORT ***', $text, "Intermediate page {$pageNum} must NOT render END OF REPORT.");
            } else {
                $this->assertStringContainsString('Dr. A. K. Sharma', $text, 'Final page must render doctor signature.');
                $this->assertStringContainsString('*** END OF REPORT ***', $text, 'Final page must render END OF REPORT.');
            }
        }
    }
}
