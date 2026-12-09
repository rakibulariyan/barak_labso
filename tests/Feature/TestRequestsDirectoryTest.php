<?php

namespace Tests\Feature;

use App\Models\CollectionCentre;
use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\ReferralPartner;
use App\Models\Role;
use App\Models\Test as LabTest;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TestRequestsDirectoryTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $viewerUser;
    protected Patient $patientOne;
    protected Patient $patientTwo;
    protected CollectionCentre $centre;
    protected ReferralPartner $partner;
    protected LabTest $sampleTest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create(['status' => 'active', 'name' => 'Admin Registrar']);
        $adminRole = Role::where('slug', 'admin')->first() ?: Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->viewerUser = User::factory()->create(['status' => 'active', 'name' => 'Viewer User']);
        $viewPerm = Permission::firstOrCreate(['slug' => 'orders.view'], ['name' => 'View Orders', 'module' => 'orders']);
        $viewerRole = Role::create(['name' => 'Order Viewer', 'slug' => 'order_viewer_test_' . uniqid()]);
        $viewerRole->permissions()->attach($viewPerm->id);
        $this->viewerUser->roles()->attach($viewerRole->id);

        $this->centre = CollectionCentre::first() ?: CollectionCentre::create([
            'name' => 'Main Centre',
            'is_active' => true,
        ]);

        $partnerType = \App\Models\ReferralPartnerType::first() ?: \App\Models\ReferralPartnerType::create([
            'name' => 'Doctor',
            'slug' => 'doctor',
            'is_active' => true,
        ]);

        $this->partner = ReferralPartner::first() ?: ReferralPartner::create([
            'partner_id' => 'RP-TEST-' . rand(1000, 9999),
            'partner_type_id' => $partnerType->id,
            'name' => 'Dr. Sen Clinic',
            'is_active' => true,
        ]);

        $this->sampleTest = LabTest::first() ?: LabTest::create([
            'test_code' => 'TST-ORD-' . rand(100, 999),
            'test_name' => 'Lipid Profile',
            'price' => 500.00,
            'is_active' => true,
        ]);

        $this->patientOne = Patient::create([
            'patient_id' => 'PID-ORD-101',
            'name' => 'Rohan Verma',
            'age' => 34,
            'gender' => 'male',
            'mobile' => '9876543211',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);

        $this->patientTwo = Patient::create([
            'patient_id' => 'PID-ORD-202',
            'name' => 'Meera Roy',
            'age' => 29,
            'gender' => 'female',
            'mobile' => '9876543222',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);
    }

    protected function createOrderWithInvoice(
        Patient $patient,
        string $orderNum,
        string $status,
        float $total,
        ?int $partnerId = null,
        string $testResultStatus = 'pending'
    ): LabOrder {
        $order = LabOrder::create([
            'order_number' => $orderNum,
            'patient_id' => $patient->id,
            'referral_partner_id' => $partnerId,
            'collection_centre_id' => $this->centre->id,
            'registered_at' => now(),
            'status' => $status,
            'total_amount' => $total,
            'discount_amount' => 0,
            'discount_type' => 'flat',
            'net_amount' => $total,
            'created_by' => $this->adminUser->id,
        ]);

        OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $this->sampleTest->id,
            'price' => $total,
            'result_status' => $testResultStatus,
        ]);

        Invoice::create([
            'invoice_number' => 'INV-' . $orderNum,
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

        return $order->fresh(['invoice']);
    }

    public function test_kpis_search_filters_and_sorting_work(): void
    {
        $this->createOrderWithInvoice($this->patientOne, 'REQ-101', 'pending', 500.00, $this->partner->id);
        $o2 = $this->createOrderWithInvoice($this->patientTwo, 'REQ-102', 'processing', 600.00, null);
        PaymentService::recordPayment($o2->invoice, 300.00, 'cash', null, 'Partial', $this->adminUser->id);
        $this->createOrderWithInvoice($this->patientTwo, 'REQ-103', 'resulted', 400.00, null, 'submitted');
        $this->createOrderWithInvoice($this->patientOne, 'REQ-104', 'released', 800.00, null, 'verified');
        $this->createOrderWithInvoice($this->patientOne, 'REQ-105', 'cancelled', 0.00, null, 'cancelled');

        $resp = $this->actingAs($this->adminUser)->get(route('orders.index'));
        $resp->assertOk();
        $resp->assertSee('New Registration');
        $resp->assertSee('Total Requests');
        $resp->assertSee('Pending Verif.');
        $resp->assertSee('REQ-101');
        $resp->assertSee('34 yrs · Male');

        // AJAX search by mobile number
        $searchResp = $this->actingAs($this->adminUser)->getJson(route('orders.index', [
            'ajax' => 1,
            'search' => '9876543222',
        ]));
        $searchResp->assertOk();
        $searchResp->assertJsonPath('kpis.totalRequests', 2);
        $searchResp->assertJsonPath('kpis.processing', 1);
        $searchResp->assertJsonPath('kpis.pendingVerification', 1);
        $this->assertStringContainsString('REQ-102', $searchResp->json('html'));
        $this->assertStringNotContainsString('REQ-101', $searchResp->json('html'));

        // Filter by referral partner & payment status
        $partnerResp = $this->actingAs($this->adminUser)->getJson(route('orders.index', [
            'ajax' => 1,
            'referral_partner_id' => $this->partner->id,
        ]));
        $partnerResp->assertOk();
        $partnerResp->assertJsonPath('kpis.totalRequests', 1);
        $this->assertStringContainsString('REQ-101', $partnerResp->json('html'));

        $payResp = $this->actingAs($this->adminUser)->getJson(route('orders.index', [
            'ajax' => 1,
            'payment_status' => 'partial',
        ]));
        $payResp->assertOk();
        $payResp->assertJsonPath('kpis.totalRequests', 1);
        $this->assertStringContainsString('REQ-102', $payResp->json('html'));
    }

    public function test_cancelled_request_payment_statuses_never_show_misleading_settled(): void
    {
        // 1. Cancelled zero-value invoice with 0 paid -> Voided / No Charge (never Settled)
        $this->createOrderWithInvoice($this->patientOne, 'REQ-CANC-01', 'cancelled', 0.00, null, 'cancelled');

        // 2. Cancelled zero-value invoice with ₹400 paid (unrefunded) -> Refund Due + Excess
        $oRefund = $this->createOrderWithInvoice($this->patientTwo, 'REQ-CANC-02', 'pending', 400.00, null, 'pending');
        PaymentService::recordPayment($oRefund->invoice, 400.00, 'cash', null, 'Pre-cancel payment', $this->adminUser->id);
        $oRefund->update(['status' => 'cancelled', 'total_amount' => 0.00, 'net_amount' => 0.00]);
        $oRefund->invoice->update(['subtotal' => 0.00, 'total' => 0.00]);
        PaymentService::reconcileInvoice($oRefund->invoice);

        $resp = $this->actingAs($this->adminUser)->getJson(route('orders.index', [
            'ajax' => 1,
            'status' => 'cancelled',
        ]));
        $resp->assertOk();
        $html = $resp->json('html');
        $this->assertStringNotContainsString('Settled', $html);
        $this->assertStringContainsString('Voided', $html);
        $this->assertStringContainsString('No Charge', $html);
        $this->assertStringContainsString('Refund Due', $html);
        $this->assertStringContainsString('Excess: ₹400.00', $html);
    }

    public function test_conditional_actions_and_bulk_delete_eligibility(): void
    {
        $this->createOrderWithInvoice($this->patientOne, 'REQ-ACT-01', 'pending', 500.00);
        $this->createOrderWithInvoice($this->patientTwo, 'REQ-ACT-02', 'released', 500.00, null, 'verified');

        // Viewer only has orders.view: no Edit, Cancel, Delete, Receipt, or Bulk Delete
        $viewerResp = $this->actingAs($this->viewerUser)->getJson(route('orders.index', ['ajax' => 1]));
        $viewerResp->assertOk();
        $viewerHtml = $viewerResp->json('html');
        $this->assertStringNotContainsString('btn-cancel-order', $viewerHtml);
        $this->assertStringNotContainsString('btn-delete-single-order', $viewerHtml);
        $this->assertStringNotContainsString('order-row-checkbox', $viewerHtml);

        // Admin sees checkbox for pending, disabled checkbox for released, and View Diagnostic Report for released
        $adminResp = $this->actingAs($this->adminUser)->getJson(route('orders.index', ['ajax' => 1]));
        $adminResp->assertOk();
        $adminHtml = $adminResp->json('html');
        $this->assertStringContainsString('order-row-checkbox', $adminHtml);
        $this->assertStringContainsString('Released requests cannot be deleted', $adminHtml);
        $this->assertStringContainsString('View Diagnostic Report', $adminHtml);
    }

    public function test_orders_pdf_and_excel_exports_respect_filters_and_permissions(): void
    {
        $this->createOrderWithInvoice($this->patientOne, 'REQ-EXP-01', 'pending', 500.00);

        $pdfResp = $this->actingAs($this->adminUser)->get(route('orders.export.pdf', ['search' => 'REQ-EXP-01']));
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));

        $excelResp = $this->actingAs($this->adminUser)->get(route('orders.export.excel', ['search' => 'REQ-EXP-01']));
        $excelResp->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $excelResp->headers->get('content-type'));

        $unauthUser = User::factory()->create(['status' => 'active']);
        $this->actingAs($unauthUser)->get(route('orders.export.pdf'))->assertForbidden();
        $this->actingAs($unauthUser)->get(route('orders.export.excel'))->assertForbidden();
    }
}
