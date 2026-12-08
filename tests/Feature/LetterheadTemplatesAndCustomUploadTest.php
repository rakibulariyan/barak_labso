<?php

namespace Tests\Feature;

use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Report;
use App\Models\Result;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LetterheadTemplatesAndCustomUploadTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $nonAdminUser;
    protected LabOrder $order;
    protected Report $report;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('lab_name', 'Barak Reference Diagnostics', 'identity', 'text');
        Setting::set('lab_tagline', 'Precision Pathology Services', 'identity', 'text');
        Setting::set('lab_address', '42 Medical Road, Silchar', 'identity', 'text');
        Setting::set('lab_phone', '+91 99887 76655', 'identity', 'text');
        Setting::set('lab_email', 'lab@barakref.test', 'identity', 'text');
        Setting::set('lab_reg_number', 'REG-2026-101', 'identity', 'text');

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator', 'is_active' => true]);
        foreach (['reports.view', 'settings.view', 'settings.edit'] as $slug) {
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
            'test_code' => 'HB_' . uniqid(),
            'test_name' => 'Hemoglobin',
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'g/dL',
            'price' => 150,
            'is_active' => true,
        ]);

        $patient = Patient::create([
            'patient_id' => 'PAT-TPL-' . uniqid(),
            'name' => 'Suman Das',
            'gender' => 'male',
            'age' => 30,
            'registered_by' => $this->adminUser->id,
        ]);

        $this->order = LabOrder::create([
            'order_number' => 'ORD-TPL-' . uniqid(),
            'patient_id' => $patient->id,
            'status' => 'released',
            'total_amount' => 150,
            'net_amount' => 150,
            'created_by' => $this->adminUser->id,
        ]);

        $ot = OrderTest::create([
            'lab_order_id' => $this->order->id,
            'test_id' => $test->id,
            'price' => 150,
            'status' => 'completed',
            'result_status' => 'verified',
        ]);

        Result::create([
            'order_test_id' => $ot->id,
            'value' => '14.0',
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

    public function test_all_built_in_letterhead_templates_render_valid_pdfs(): void
    {
        foreach (['classic_medical', 'corporate_medical', 'minimal_medical'] as $tpl) {
            Setting::set('report_letterhead_template', $tpl, 'reports', 'text');
            Setting::set('report_header_style', 'letterhead_report', 'reports', 'text');
            Setting::set('report_custom_header_enabled', '0', 'reports', 'text');
            Setting::set('report_custom_footer_enabled', '0', 'reports', 'text');

            $res = $this->actingAs($this->adminUser)
                ->get(route('reports.pdf', ['id' => $this->order->id, 'header_style' => 'letterhead_report']));

            $res->assertStatus(200);
            $this->assertStringStartsWith('%PDF', $res->getContent());
        }
    }

    public function test_rejects_unsafe_svg_and_missing_custom_artwork_configuration(): void
    {
        Storage::fake('public');

        // 1. Reject enabling custom header without uploading an image
        $this->actingAs($this->adminUser)
            ->postJson(route('settings.update'), [
                '_section' => 'reports',
                'report_letterhead_template' => 'custom_letterhead',
                'report_custom_header_enabled_present' => '1',
                'report_custom_header_enabled' => '1',
            ])
            ->assertStatus(422);

        // 2. Reject SVG containing script tag
        $unsafeSvg = UploadedFile::fake()->createWithContent(
            'evil.svg',
            '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="40"><script>alert(1)</script><rect width="200" height="40"/></svg>'
        );

        // Note: LetterheadImageService strips <script> safely; DOCTYPE/ENTITY is rejected outright
        $xxeSvg = UploadedFile::fake()->createWithContent(
            'xxe.svg',
            '<!DOCTYPE svg [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><svg xmlns="http://www.w3.org/2000/svg">&xxe;</svg>'
        );

        $this->actingAs($this->adminUser)
            ->postJson(route('settings.update'), [
                '_section' => 'reports',
                'report_custom_header_enabled_present' => '1',
                'report_custom_header_enabled' => '1',
                'report_custom_header_image' => $xxeSvg,
            ])
            ->assertStatus(422);

        // Valid SVG strips <script> if present and saves cleanly
        $res = $this->actingAs($this->adminUser)
            ->postJson(route('settings.update'), [
                '_section' => 'reports',
                'report_custom_header_enabled_present' => '1',
                'report_custom_header_enabled' => '1',
                'report_custom_header_image' => $unsafeSvg,
            ]);
        $res->assertStatus(200);
        $savedPath = Setting::get('report_custom_header_image');
        $this->assertNotNull($savedPath);
        $this->assertStringNotContainsString('<script', Storage::disk('public')->get($savedPath));
    }

    public function test_custom_header_and_footer_suppress_duplicate_dynamic_branding_and_preserve_archived_files(): void
    {
        Storage::fake('public');

        $hdrImg = UploadedFile::fake()->image('header_lowres.png', 400, 100);
        $ftrImg = UploadedFile::fake()->image('footer_art.png', 2244, 236);

        $res = $this->actingAs($this->adminUser)
            ->postJson(route('settings.update'), [
                '_section' => 'reports',
                'report_letterhead_template' => 'custom_letterhead',
                'report_header_style' => 'letterhead_report',
                'report_custom_header_enabled_present' => '1',
                'report_custom_header_enabled' => '1',
                'report_custom_footer_enabled_present' => '1',
                'report_custom_footer_enabled' => '1',
                'report_custom_header_image' => $hdrImg,
                'report_custom_footer_image' => $ftrImg,
            ]);

        $res->assertStatus(200)->assertJson(['success' => true]);
        $this->assertNotEmpty($res->json('warnings')); // Low-res warning for 400x100 header

        $firstHeaderPath = Setting::get('report_custom_header_image');
        Storage::disk('public')->assertExists($firstHeaderPath);

        $html = view('pdf.report', [
            'order' => $this->order->fresh(['patient', 'orderTests.test.testDepartment', 'orderTests.results']),
            'report' => $this->report,
            'version' => 1,
            'pathologist' => $this->adminUser,
            'comment' => null,
            'headerStyle' => 'letterhead_report',
        ])->render();

        // Custom artwork rendered, dynamic lab branding suppressed
        $this->assertStringContainsString('Custom Letterhead Header', $html);
        $this->assertStringContainsString('Custom Letterhead Footer', $html);
        $this->assertStringNotContainsString('Barak Reference Diagnostics', $html);
        $this->assertStringNotContainsString('Precision Pathology Services', $html);
        $this->assertStringNotContainsString('REG-2026-101', $html);

        // Replacing header artwork preserves previous file on disk for archived report integrity
        $hdrImg2 = UploadedFile::fake()->image('header_v2.png', 2244, 472);
        $this->actingAs($this->adminUser)
            ->postJson(route('settings.update'), [
                '_section' => 'reports',
                'report_custom_header_enabled_present' => '1',
                'report_custom_header_enabled' => '1',
                'report_custom_header_image' => $hdrImg2,
            ])
            ->assertStatus(200);

        Storage::disk('public')->assertExists($firstHeaderPath);
        Storage::disk('public')->assertExists(Setting::get('report_custom_header_image'));
    }

    public function test_unauthorized_user_cannot_upload_custom_letterhead(): void
    {
        Storage::fake('public');

        $this->actingAs($this->nonAdminUser)
            ->postJson(route('settings.update'), [
                '_section' => 'reports',
                'report_custom_header_image' => UploadedFile::fake()->image('hdr.png', 2244, 472),
            ])
            ->assertStatus(403);
    }
}
