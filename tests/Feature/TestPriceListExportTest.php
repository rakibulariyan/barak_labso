<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TestPriceListExportTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::where('slug', 'admin')->first();
        $this->adminUser = User::where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->where('slug', 'admin'))
            ->first();

        if (!$this->adminUser) {
            $this->adminUser = User::create([
                'employee_id' => 'EMP-EXP-' . uniqid(),
                'name' => 'Export Test Admin',
                'email' => 'exp_admin_' . uniqid() . '@example.com',
                'password' => bcrypt('password'),
                'status' => 'active',
            ]);
            if ($adminRole) {
                $this->adminUser->roles()->attach($adminRole->id);
            }
        }
    }

    public function test_test_master_renders_export_dropdown_with_pdf_and_excel_options(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('tests.index'));

        $response->assertOk();
        $response->assertSee('id="exportPriceListDropdown"', false);
        $response->assertSee('Export as PDF');
        $response->assertSee('Export as Excel');
        $response->assertSee('fa-file-pdf text-danger', false);
        $response->assertSee('fa-file-excel text-success', false);
        $response->assertDontSee('Download Price List');
    }

    public function test_pdf_and_excel_exports_use_sanitized_lab_short_code_and_date_filename(): void
    {
        $today = date('Y-m-d');

        // 1. Configured short code with spaces/special chars gets sanitized
        Setting::set('lab_short_name', ' b p/l! ');

        $pdfResponse = $this->actingAs($this->adminUser)->get(route('tests.download-prices'));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
        $this->assertStringContainsString("BPL_Price_List_{$today}.pdf", (string) $pdfResponse->headers->get('Content-Disposition'));

        $excelResponse = $this->actingAs($this->adminUser)->get(route('tests.export-excel'));
        $excelResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excelResponse->headers->get('Content-Type')
        );
        $this->assertStringContainsString("BPL_Price_List_{$today}.xlsx", (string) $excelResponse->headers->get('Content-Disposition'));

        // 2. Empty short code falls back to LAB
        Setting::set('lab_short_name', '');

        $fallbackPdf = $this->actingAs($this->adminUser)->get(route('tests.download-prices'));
        $fallbackPdf->assertOk();
        $this->assertStringContainsString("LAB_Price_List_{$today}.pdf", (string) $fallbackPdf->headers->get('Content-Disposition'));

        $fallbackExcel = $this->actingAs($this->adminUser)->get(route('tests.export-excel'));
        $fallbackExcel->assertOk();
        $this->assertStringContainsString("LAB_Price_List_{$today}.xlsx", (string) $fallbackExcel->headers->get('Content-Disposition'));
    }
}
