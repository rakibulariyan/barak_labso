<?php

namespace Tests\Feature;

use App\Models\CollectionCentre;
use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BillingInvoicesDirectoryTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $viewerUser;
    protected Patient $patientAlpha;
    protected Patient $patientBeta;
    protected CollectionCentre $centre;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create(['status' => 'active']);
        $adminRole = Role::where('slug', 'admin')->first();
        if (!$adminRole) {
            $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        }
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->viewerUser = User::factory()->create(['status' => 'active']);
        $viewPerm = Permission::firstOrCreate(['slug' => 'billing.view'], ['name' => 'View Billing', 'module' => 'billing']);
        $viewerRole = Role::create(['name' => 'Billing Viewer', 'slug' => 'billing_viewer_test_' . uniqid()]);
        $viewerRole->permissions()->attach($viewPerm->id);
        $this->viewerUser->roles()->attach($viewerRole->id);

        $this->centre = CollectionCentre::first() ?: CollectionCentre::create([
            'name' => 'Main Centre',
            'is_active' => true,
        ]);

        $this->patientAlpha = Patient::create([
            'patient_id' => 'PID-ALPHA-' . rand(1000, 9999),
            'name' => 'Aarav Sharma',
            'gender' => 'male',
            'mobile' => '9876500001',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);

        $this->patientBeta = Patient::create([
            'patient_id' => 'PID-BETA-' . rand(1000, 9999),
            'name' => 'Priya Das',
            'gender' => 'female',
            'mobile' => '9876500002',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);
    }

    protected function makeOrderAndInvoice(Patient $patient, string $orderNum, string $invNum, float $total, string $orderStatus = 'pending'): Invoice
    {
        $order = LabOrder::create([
            'order_number' => $orderNum,
            'patient_id' => $patient->id,
            'collection_centre_id' => $this->centre->id,
            'registered_at' => now(),
            'status' => $orderStatus,
            'total_amount' => $total,
            'discount_amount' => 0,
            'discount_type' => 'flat',
            'net_amount' => $total,
            'created_by' => $this->adminUser->id,
        ]);

        return Invoice::create([
            'invoice_number' => $invNum,
            'lab_order_id' => $order->id,
            'patient_id' => $patient->id,
            'subtotal' => $total,
            'discount_amount' => 0,
            'discount_type' => 'flat',
            'tax_amount' => 0,
            'total' => $total,
            'payment_status' => $total <= 0 ? 'paid' : 'pending',
            'amount_paid' => 0,
            'amount_due' => $total,
            'created_by' => $this->adminUser->id,
        ]);
    }

    public function test_kpis_and_ajax_search_and_filters_work_accurately(): void
    {
        $inv1 = $this->makeOrderAndInvoice($this->patientAlpha, 'ORD-ALPHA-101', 'INV-ALPHA-101', 1000.00);
        PaymentService::recordPayment($inv1, 1000.00, 'cash', null, 'Full cash', $this->adminUser->id);

        $inv2 = $this->makeOrderAndInvoice($this->patientBeta, 'ORD-BETA-202', 'INV-BETA-202', 600.00);
        PaymentService::recordPayment($inv2, 250.00, 'online', 'UPI-202', 'Partial online', $this->adminUser->id);

        $inv3 = $this->makeOrderAndInvoice($this->patientBeta, 'ORD-BETA-303', 'INV-BETA-303', 400.00);

        // Initial page load
        $response = $this->actingAs($this->adminUser)->get(route('invoices.index'));
        $response->assertOk();
        $response->assertSee('INV-ALPHA-101');
        $response->assertSee('INV-BETA-202');
        $response->assertSee('INV-BETA-303');
        $response->assertSee('Total Invoices');
        $response->assertSee('Total Billed');
        $response->assertSee('Total Received');
        $response->assertSee('Outstanding Balance');

        // AJAX search by patient name
        $ajaxSearch = $this->actingAs($this->adminUser)->getJson(route('invoices.index', [
            'ajax' => 1,
            'search' => 'Aarav',
        ]));
        $ajaxSearch->assertOk();
        $ajaxSearch->assertJsonPath('kpis.totalInvoices', 1);
        $ajaxSearch->assertJsonPath('kpis.totalBilledFormatted', '1,000.00');
        $ajaxSearch->assertJsonPath('kpis.totalReceivedFormatted', '1,000.00');
        $ajaxSearch->assertJsonPath('kpis.outstandingBalanceFormatted', '0.00');
        $this->assertStringContainsString('INV-ALPHA-101', $ajaxSearch->json('html'));
        $this->assertStringNotContainsString('INV-BETA-202', $ajaxSearch->json('html'));

        // AJAX search by test request ID
        $ajaxOrderSearch = $this->actingAs($this->adminUser)->getJson(route('invoices.index', [
            'ajax' => 1,
            'search' => 'ORD-BETA-202',
        ]));
        $ajaxOrderSearch->assertOk();
        $ajaxOrderSearch->assertJsonPath('kpis.totalInvoices', 1);
        $this->assertStringContainsString('INV-BETA-202', $ajaxOrderSearch->json('html'));

        // Filter by payment_status = partial
        $statusFilter = $this->actingAs($this->adminUser)->getJson(route('invoices.index', [
            'ajax' => 1,
            'payment_status' => 'partial',
        ]));
        $statusFilter->assertOk();
        $statusFilter->assertJsonPath('kpis.totalInvoices', 1);
        $this->assertStringContainsString('INV-BETA-202', $statusFilter->json('html'));

        // Filter by payment_method = online
        $methodFilter = $this->actingAs($this->adminUser)->getJson(route('invoices.index', [
            'ajax' => 1,
            'payment_method' => 'online',
        ]));
        $methodFilter->assertOk();
        $methodFilter->assertJsonPath('kpis.totalInvoices', 1);
        $this->assertStringContainsString('INV-BETA-202', $methodFilter->json('html'));
    }

    public function test_conditional_actions_respect_permissions_and_status(): void
    {
        $invPending = $this->makeOrderAndInvoice($this->patientAlpha, 'ORD-PERM-01', 'INV-PERM-01', 500.00);
        $invCancelled = $this->makeOrderAndInvoice($this->patientBeta, 'ORD-PERM-02', 'INV-PERM-02', 0.00, 'cancelled');

        // Viewer with only billing.view should NOT see Collect, Discount, or Refund buttons in table HTML
        $viewerResp = $this->actingAs($this->viewerUser)->getJson(route('invoices.index', ['ajax' => 1]));
        $viewerResp->assertOk();
        $viewerHtml = $viewerResp->json('html');
        $this->assertStringNotContainsString('pay-btn', $viewerHtml);
        $this->assertStringNotContainsString('list-discount-btn', $viewerHtml);
        $this->assertStringNotContainsString('refund-btn', $viewerHtml);

        // Admin should see Collect and Discount for active pending invoice
        $adminResp = $this->actingAs($this->adminUser)->getJson(route('invoices.index', ['ajax' => 1, 'search' => 'INV-PERM-01']));
        $adminResp->assertOk();
        $adminHtml = $adminResp->json('html');
        $this->assertStringContainsString('pay-btn', $adminHtml);
        $this->assertStringContainsString('list-discount-btn', $adminHtml);

        // Cancelled order should NOT show Collect, Discount, or Lab Copy
        $cancelledResp = $this->actingAs($this->adminUser)->getJson(route('invoices.index', ['ajax' => 1, 'search' => 'INV-PERM-02']));
        $cancelledResp->assertOk();
        $cancelledHtml = $cancelledResp->json('html');
        $this->assertStringNotContainsString('pay-btn', $cancelledHtml);
        $this->assertStringNotContainsString('list-discount-btn', $cancelledHtml);
        $this->assertStringNotContainsString('Print Lab Copy', $cancelledHtml);
    }

    public function test_pdf_and_excel_exports_respect_filters_and_permissions(): void
    {
        $this->makeOrderAndInvoice($this->patientAlpha, 'ORD-EXP-01', 'INV-EXP-01', 750.00);

        $pdfResp = $this->actingAs($this->adminUser)->get(route('invoices.export.pdf', [
            'search' => 'INV-EXP-01',
        ]));
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));

        $excelResp = $this->actingAs($this->adminUser)->get(route('invoices.export.excel', [
            'search' => 'INV-EXP-01',
        ]));
        $excelResp->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $excelResp->headers->get('content-type'));

        // User without billing.view is forbidden
        $unauthUser = User::factory()->create(['status' => 'active']);
        $this->actingAs($unauthUser)->get(route('invoices.export.pdf'))->assertForbidden();
        $this->actingAs($unauthUser)->get(route('invoices.export.excel'))->assertForbidden();
    }

    public function test_reconcile_invoice_handles_floating_point_precision_cleanly(): void
    {
        $inv = $this->makeOrderAndInvoice($this->patientAlpha, 'ORD-FLT-01', 'INV-FLT-01', 300.10);

        PaymentService::recordPayment($inv, 100.20, 'cash', null, 'Part 1', $this->adminUser->id);
        PaymentService::recordPayment($inv, 199.90, 'online', 'TXN-FLT', 'Part 2', $this->adminUser->id);

        $inv->refresh();
        $this->assertEquals(300.10, (float) $inv->amount_paid);
        $this->assertEquals(0.00, (float) $inv->amount_due);
        $this->assertEquals('paid', $inv->payment_status);
    }
}
