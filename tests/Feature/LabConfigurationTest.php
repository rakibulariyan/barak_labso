<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LabConfigurationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $unauthorizedUser;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = \App\Models\Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator', 'is_active' => true]);
        $this->adminUser = User::where('status', 'active')->whereHas('roles', fn($q) => $q->where('slug', 'admin'))->first();

        if (!$this->adminUser) {
            $this->adminUser = User::factory()->create(['status' => 'active']);
            $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);
        }

        // Create an unauthorized user without settings permissions
        $this->unauthorizedUser = User::factory()->create(['status' => 'active']);
    }

    public function test_unauthorized_user_cannot_access_settings_workspace()
    {
        $response = $this->actingAs($this->unauthorizedUser)->get(route('settings.index'));
        $response->assertStatus(403);
    }

    public function test_admin_can_access_settings_workspace_and_tabs()
    {
        $tabs = ['identity', 'branding', 'reports', 'print', 'signatory', 'documents', 'numbering', 'localization', 'notifications', 'system'];

        foreach ($tabs as $tab) {
            $response = $this->actingAs($this->adminUser)->get(route('settings.index', ['tab' => $tab]));
            $response->assertStatus(200);
            $response->assertViewIs('settings.index');
            $response->assertViewHas('activeTab', $tab);
        }
    }

    public function test_identity_section_updates_successfully()
    {
        $payload = [
            '_section' => 'identity',
            'site_title' => 'Barak Diagnostic Suite',
            'lab_name' => 'Barak Central Pathology Laboratory',
            'lab_short_name' => 'BCPL',
            'lab_phone' => '+91 98765 00000',
            'lab_email' => 'admin@barakcentral.com',
            'lab_website' => 'https://barakcentral.com',
            'lab_emergency_phone' => '+91 99999 11111',
            'lab_address' => '77 Hospital Road, Medical Hub',
            'lab_city' => 'Silchar',
            'lab_state' => 'Assam',
            'lab_pincode' => '788001',
            'currency_symbol' => '₹',
            'currency_code' => 'INR',
            'app_timezone' => 'Asia/Kolkata',
            'date_format' => 'd-m-Y',
            'time_format' => 'h:i A',
        ];

        $response = $this->actingAs($this->adminUser)
            ->post(route('settings.update'), $payload);

        $response->assertRedirect(route('settings.index', ['tab' => 'identity']));
        $this->assertEquals('Barak Central Pathology Laboratory', Setting::get('lab_name'));
        $this->assertEquals('Barak Diagnostic Suite', Setting::get('site_title'));
        $this->assertEquals('Silchar', Setting::get('lab_city'));
    }

    public function test_identity_section_updates_via_ajax()
    {
        $payload = [
            '_section' => 'identity',
            'site_title' => 'Barak Ajax Suite',
            'lab_name' => 'Barak Ajax Lab',
            'lab_phone' => '+91 98765 43210',
            'lab_email' => 'ajax@baraklab.com',
            'lab_address' => '123 Ajax St',
            'currency_symbol' => '₹',
        ];

        $response = $this->actingAs($this->adminUser)
            ->postJson(route('settings.update'), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
        $this->assertEquals('Barak Ajax Lab', Setting::get('lab_name'));
    }

    public function test_print_calibration_section_updates_with_validation()
    {
        $payload = [
            '_section' => 'print',
            'print_paper_size' => 'A4',
            'print_orientation' => 'portrait',
            'print_top_offset' => 45,
            'print_bottom_offset' => 30,
            'print_left_offset' => 15,
            'print_right_offset' => 15,
            'print_font_size' => 11,
            'print_line_height' => 1.4,
        ];

        $response = $this->actingAs($this->adminUser)
            ->postJson(route('settings.update'), $payload);

        $response->assertStatus(200);
        $this->assertEquals('45', Setting::get('print_top_offset'));
        $this->assertEquals('11', Setting::get('print_font_size'));
    }

    public function test_signatory_section_validates_required_fields()
    {
        $payload = [
            '_section' => 'signatory',
            'signatory_name' => '', // Required
            'signatory_designation' => '', // Required
        ];

        $response = $this->actingAs($this->adminUser)
            ->postJson(route('settings.update'), $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['signatory_name', 'signatory_designation']);
    }

    public function test_signatory_section_saves_correctly()
    {
        $payload = [
            '_section' => 'signatory',
            'signatory_name' => 'Dr. R. K. Banerjee, MD (Path)',
            'signatory_designation' => 'Chief Clinical Pathologist',
            'signatory_signature_enabled' => '1',
            'report_signature_enabled' => '1',
        ];

        $response = $this->actingAs($this->adminUser)
            ->postJson(route('settings.update'), $payload);

        $response->assertStatus(200);
        $this->assertEquals('Dr. R. K. Banerjee, MD (Path)', Setting::get('signatory_name'));
        $this->assertEquals('Chief Clinical Pathologist', Setting::get('signatory_designation'));
        $this->assertEquals('1', Setting::get('report_signature_enabled'));
    }

    public function test_report_rules_switches_update_successfully()
    {
        $payload = [
            '_section' => 'reports',
            'report_header_style' => 'standard',
            'report_footer' => 'Authentic digitally signed diagnostic sheet.',
            'report_show_patient_info_present' => '1',
            'report_show_patient_info' => '1',
            'report_show_doctor_info_present' => '1',
            // Doctor info omitted to simulate unchecked switch
            'report_show_ref_range_present' => '1',
            'report_show_ref_range' => '1',
            'report_show_abnormal_flags_present' => '1',
            'report_show_abnormal_flags' => '1',
            'report_show_signature_present' => '1',
            'report_show_signature' => '1',
            'report_show_qr_code_present' => '1',
            'report_show_qr_code' => '1',
        ];

        $response = $this->actingAs($this->adminUser)
            ->postJson(route('settings.update'), $payload);

        $response->assertStatus(200);
        $this->assertEquals('standard', Setting::get('report_header_style'));
        $this->assertEquals('1', Setting::get('report_show_patient_info'));
        $this->assertEquals('0', Setting::get('report_show_doctor_info'));
        $this->assertEquals('Authentic digitally signed diagnostic sheet.', Setting::get('report_footer'));
    }

    public function test_branding_asset_upload_and_removal()
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('test_logo.png', 400, 150);

        $uploadPayload = [
            '_section' => 'branding',
            'lab_logo' => $file,
        ];

        $response = $this->actingAs($this->adminUser)
            ->post(route('settings.update'), $uploadPayload);

        $response->assertRedirect(route('settings.index', ['tab' => 'branding']));

        $savedPath = Setting::get('lab_logo');
        $this->assertNotNull($savedPath);
        Storage::disk('public')->assertExists($savedPath);

        // Now test removal of asset
        $removePayload = [
            '_section' => 'branding',
            'remove_lab_logo' => '1',
        ];

        $removeResponse = $this->actingAs($this->adminUser)
            ->post(route('settings.update'), $removePayload);

        $removeResponse->assertRedirect(route('settings.index', ['tab' => 'branding']));
        $this->assertNull(Setting::get('lab_logo'));
        Storage::disk('public')->assertMissing($savedPath);
    }

    public function test_test_print_endpoint_renders_valid_pdf()
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('settings.test-print', ['paper_size' => 'A4', 'orientation' => 'portrait']));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_preview_endpoint_renders_valid_pdf()
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('settings.preview', ['paper_size' => 'A4', 'orientation' => 'portrait']));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }
}
