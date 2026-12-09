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
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RefundsDirectoryTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $refundUser;
    protected User $unauthUser;
    protected Patient $patientOne;
    protected Patient $patientTwo;
    protected CollectionCentre $centre;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create(['status' => 'active', 'name' => 'Refund Admin']);
        $adminRole = Role::where('slug', 'admin')->first() ?: Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->refundUser = User::factory()->create(['status' => 'active', 'name' => 'Refund Officer']);
        $refundPerm = Permission::firstOrCreate(['slug' => 'billing.refund'], ['name' => 'Process Refunds', 'module' => 'billing']);
        $role = Role::create(['name' => 'Refund Officer Role', 'slug' => 'refund_officer_' . uniqid()]);
        $role->permissions()->attach($refundPerm->id);
        $this->refundUser->roles()->attach($role->id);

        $this->unauthUser = User::factory()->create(['status' => 'active']);

        $this->centre = CollectionCentre::first() ?: CollectionCentre::create(['name' => 'Main Centre', 'is_active' => true]);

        $this->patientOne = Patient::create([
            'patient_id' => 'PID-REF-01',
            'name' => 'Arjun Sen',
            'gender' => 'male',
            'mobile' => '9876541111',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);

        $this->patientTwo = Patient::create([
            'patient_id' => 'PID-REF-02',
            'name' => 'Kavita Paul',
            'gender' => 'female',
            'mobile' => '9876542222',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);
    }

    protected function makePaidInvoice(Patient $patient, string $code, float $amount, string $method = 'cash'): Invoice
    {
        $order = LabOrder::create([
            'order_number' => 'ORD-REF-' . $code,
            'patient_id' => $patient->id,
            'collection_centre_id' => $this->centre->id,
            'registered_at' => now(),
            'status' => 'pending',
            'total_amount' => $amount,
            'discount_amount' => 0,
            'discount_type' => 'flat',
            'net_amount' => $amount,
            'created_by' => $this->adminUser->id,
        ]);

        $inv = Invoice::create([
            'invoice_number' => 'INV-REF-' . $code,
            'lab_order_id' => $order->id,
            'patient_id' => $patient->id,
            'subtotal' => $amount,
            'discount_amount' => 0,
            'discount_type' => 'flat',
            'tax_amount' => 0,
            'total' => $amount,
            'payment_status' => 'pending',
            'amount_paid' => 0,
            'amount_due' => $amount,
            'created_by' => $this->adminUser->id,
        ]);

        PaymentService::recordPayment($inv, $amount, $method, 'PAY-' . $code, null, $this->adminUser->id, 'completed');
        return $inv->fresh();
    }

    public function test_refunds_kpis_full_partial_classification_and_filters(): void
    {
        $inv1 = $this->makePaidInvoice($this->patientOne, 'F1', 500.00, 'cash');
        $inv2 = $this->makePaidInvoice($this->patientTwo, 'P1', 800.00, 'online');

        // Full cash refund ₹500 by adminUser
        $rFull = PaymentService::recordRefund($inv1, 500.00, 'Test cancelled', 'cash', 'RFD-CASH-1', $this->adminUser->id);
        // Partial online refund ₹200 by refundUser
        $rPartial = PaymentService::recordRefund($inv2, 200.00, 'Partial adjustment', 'online', 'RFD-UPI-2', $this->refundUser->id);

        // Page load checks
        $page = $this->actingAs($this->adminUser)->get(route('refunds.index'));
        $page->assertOk();
        $page->assertSee('Refunds');
        $page->assertSee('Total Refunded');
        $page->assertSee('Refund Transactions');
        $page->assertSee('Cash Refunds');
        $page->assertSee('Online Refunds');
        $page->assertSee('<option value="last_3_days" selected>', false);
        $page->assertSee($rFull->refund_code);
        $page->assertSee($rPartial->refund_code);

        // AJAX KPIs over complete filtered dataset
        $ajaxAll = $this->actingAs($this->adminUser)->getJson(route('refunds.index', ['ajax' => 1]));
        $ajaxAll->assertOk();
        $ajaxAll->assertJsonPath('kpis.totalRefundedFormatted', '700.00');
        $ajaxAll->assertJsonPath('kpis.refundTransactions', 2);
        $ajaxAll->assertJsonPath('kpis.cashRefundsFormatted', '500.00');
        $ajaxAll->assertJsonPath('kpis.onlineRefundsFormatted', '200.00');

        // Filter by refund_type = full
        $fullFilter = $this->actingAs($this->adminUser)->getJson(route('refunds.index', [
            'ajax' => 1,
            'refund_type' => 'full',
        ]));
        $fullFilter->assertOk();
        $fullFilter->assertJsonPath('kpis.refundTransactions', 1);
        $fullFilter->assertJsonPath('kpis.totalRefundedFormatted', '500.00');
        $this->assertStringContainsString($rFull->refund_code, $fullFilter->json('html'));
        $this->assertStringNotContainsString($rPartial->refund_code, $fullFilter->json('html'));

        // Filter by refund_type = partial & processed_by = refundUser
        $partialFilter = $this->actingAs($this->adminUser)->getJson(route('refunds.index', [
            'ajax' => 1,
            'refund_type' => 'partial',
            'processed_by' => $this->refundUser->id,
        ]));
        $partialFilter->assertOk();
        $partialFilter->assertJsonPath('kpis.refundTransactions', 1);
        $partialFilter->assertJsonPath('kpis.onlineRefundsFormatted', '200.00');

        // Search by refund_code
        $searchFilter = $this->actingAs($this->adminUser)->getJson(route('refunds.index', [
            'ajax' => 1,
            'search' => $rPartial->refund_code,
        ]));
        $searchFilter->assertOk();
        $searchFilter->assertJsonPath('kpis.refundTransactions', 1);
    }

    public function test_refund_cannot_exceed_eligible_amount_and_date_range_works(): void
    {
        $tz = PaymentService::getTimezone();
        $inv = $this->makePaidInvoice($this->patientOne, 'EX1', 300.00, 'cash');

        // Attempt refund > 300.00 must throw
        $this->expectException(\InvalidArgumentException::class);
        PaymentService::recordRefund($inv, 350.00, 'Too high', 'cash', null, $this->adminUser->id);
    }

    public function test_refund_date_range_receipt_exports_and_permissions(): void
    {
        $tz = PaymentService::getTimezone();
        $inv = $this->makePaidInvoice($this->patientOne, 'RC1', 600.00, 'online');
        $ref = PaymentService::recordRefund($inv, 150.00, 'Overpayment', 'online', 'TXN-R1', $this->refundUser->id);

        // Backdate refund to 5 days ago
        $ref->created_at = Carbon::now($tz)->subDays(5)->utc();
        $ref->save();

        // Default last_3_days excludes 5-day-old refund
        $ajax3 = $this->actingAs($this->refundUser)->getJson(route('refunds.index', ['ajax' => 1]));
        $ajax3->assertOk();
        $ajax3->assertJsonPath('kpis.refundTransactions', 0);

        // last_7_days includes it
        $ajax7 = $this->actingAs($this->refundUser)->getJson(route('refunds.index', [
            'ajax' => 1,
            'date_range' => 'last_7_days',
        ]));
        $ajax7->assertOk();
        $ajax7->assertJsonPath('kpis.refundTransactions', 1);
        $ajax7->assertJsonPath('kpis.totalRefundedFormatted', '150.00');

        // Receipt PDF (stream & download)
        $receiptResp = $this->actingAs($this->refundUser)->get(route('refunds.receipt', $ref->id));
        $receiptResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $receiptResp->headers->get('content-type'));

        // Exports
        $pdfExport = $this->actingAs($this->refundUser)->get(route('refunds.export.pdf', ['date_range' => 'last_7_days']));
        $pdfExport->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfExport->headers->get('content-type'));

        $excelExport = $this->actingAs($this->refundUser)->get(route('refunds.export.excel', ['date_range' => 'last_7_days']));
        $excelExport->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $excelExport->headers->get('content-type'));

        // Unauthorized user blocked
        $this->actingAs($this->unauthUser)->get(route('refunds.index'))->assertForbidden();
        $this->actingAs($this->unauthUser)->get(route('refunds.receipt', $ref->id))->assertForbidden();
        $this->actingAs($this->unauthUser)->get(route('refunds.export.pdf'))->assertForbidden();
        $this->actingAs($this->unauthUser)->get(route('refunds.export.excel'))->assertForbidden();
    }
}
