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

class CollectionsDashboardTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $staffTwo;
    protected User $unauthUser;
    protected Patient $patientA;
    protected Patient $patientB;
    protected CollectionCentre $centre;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create(['status' => 'active', 'name' => 'Collector One']);
        $adminRole = Role::where('slug', 'admin')->first() ?: Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->staffTwo = User::factory()->create(['status' => 'active', 'name' => 'Collector Two']);
        $viewPerm = Permission::firstOrCreate(['slug' => 'billing.view'], ['name' => 'View Billing', 'module' => 'billing']);
        $staffRole = Role::create(['name' => 'Billing Staff Coll', 'slug' => 'billing_coll_' . uniqid()]);
        $staffRole->permissions()->attach($viewPerm->id);
        $this->staffTwo->roles()->attach($staffRole->id);

        $this->unauthUser = User::factory()->create(['status' => 'active']);

        $this->centre = CollectionCentre::first() ?: CollectionCentre::create(['name' => 'Main Centre', 'is_active' => true]);

        $this->patientA = Patient::create([
            'patient_id' => 'PID-COL-A',
            'name' => 'Siddharth Roy',
            'gender' => 'male',
            'mobile' => '9876540001',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);

        $this->patientB = Patient::create([
            'patient_id' => 'PID-COL-B',
            'name' => 'Neha Kapoor',
            'gender' => 'female',
            'mobile' => '9876540002',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);
    }

    protected function makeInvoice(Patient $patient, string $code, float $total): Invoice
    {
        $order = LabOrder::create([
            'order_number' => 'ORD-COL-' . $code,
            'patient_id' => $patient->id,
            'collection_centre_id' => $this->centre->id,
            'registered_at' => now(),
            'status' => 'pending',
            'total_amount' => $total,
            'discount_amount' => 0,
            'discount_type' => 'flat',
            'net_amount' => $total,
            'created_by' => $this->adminUser->id,
        ]);

        return Invoice::create([
            'invoice_number' => 'INV-COL-' . $code,
            'lab_order_id' => $order->id,
            'patient_id' => $patient->id,
            'subtotal' => $total,
            'discount_amount' => 0,
            'discount_type' => 'flat',
            'tax_amount' => 0,
            'total' => $total,
            'payment_status' => 'pending',
            'amount_paid' => 0,
            'amount_due' => $total,
            'created_by' => $this->adminUser->id,
        ]);
    }

    public function test_collections_dashboard_kpis_gross_vs_net_and_failed_exclusion(): void
    {
        $invA = $this->makeInvoice($this->patientA, 'A1', 1000.00);
        $invB = $this->makeInvoice($this->patientB, 'B1', 800.00);

        // Cash ₹600 + Refund ₹100 on invA -> Cash Gross = 600, Refunds = 100
        PaymentService::recordPayment($invA, 600.00, 'cash', 'CASH-01', null, $this->adminUser->id, 'completed');
        PaymentService::recordRefund($invA, 100.00, 'Overcharged', 'cash', null, $this->adminUser->id);

        // Online ₹500 on invB (by staffTwo) -> Online Gross = 500
        PaymentService::recordPayment($invB, 500.00, 'online', 'UPI-999', null, $this->staffTwo->id, 'completed');

        // Failed ₹300 on invB -> MUST BE EXCLUDED from all KPIs & charts
        PaymentService::recordPayment($invB, 300.00, 'online', 'FAIL-999', null, $this->staffTwo->id, 'failed');

        // Page render check
        $page = $this->actingAs($this->adminUser)->get(route('payments.index'));
        $page->assertOk();
        $page->assertSee('Collections');
        $page->assertSee('Net Collection');
        $page->assertSee('Cash Collection');
        $page->assertSee('Online Collection');
        $page->assertSee('Total Refunds');
        $page->assertSee('<option value="last_3_days" selected>', false);
        $page->assertDontSee('Apply Filters');

        // AJAX KPI check: Cash Gross = 600, Online Gross = 500, Refunds = 100, Net = 1000
        $ajax = $this->actingAs($this->adminUser)->getJson(route('payments.index', ['ajax' => 1]));
        $ajax->assertOk();
        $ajax->assertJsonPath('kpis.cashCollectionFormatted', '600.00');
        $ajax->assertJsonPath('kpis.onlineCollectionFormatted', '500.00');
        $ajax->assertJsonPath('kpis.totalRefundsFormatted', '100.00');
        $ajax->assertJsonPath('kpis.netCollectionFormatted', '1,000.00');
        $ajax->assertJsonPath('charts.breakdown.cash', 600);
        $ajax->assertJsonPath('charts.breakdown.online', 500);

        // Search filter for Siddharth must isolate BOTH payments AND refunds to Siddharth only
        $searchAjax = $this->actingAs($this->adminUser)->getJson(route('payments.index', [
            'ajax' => 1,
            'search' => 'Siddharth',
        ]));
        $searchAjax->assertOk();
        $searchAjax->assertJsonPath('kpis.cashCollectionFormatted', '600.00');
        $searchAjax->assertJsonPath('kpis.onlineCollectionFormatted', '0.00');
        $searchAjax->assertJsonPath('kpis.totalRefundsFormatted', '100.00');
        $searchAjax->assertJsonPath('kpis.netCollectionFormatted', '500.00');

        // Filter by collected_by = staffTwo
        $staffAjax = $this->actingAs($this->adminUser)->getJson(route('payments.index', [
            'ajax' => 1,
            'collected_by' => $this->staffTwo->id,
            'transaction_status' => 'completed',
        ]));
        $staffAjax->assertOk();
        $staffAjax->assertJsonPath('kpis.onlineCollectionFormatted', '500.00');
        $staffAjax->assertJsonPath('totalCount', 1);
    }

    public function test_collections_date_range_and_exports_and_permissions(): void
    {
        $tz = PaymentService::getTimezone();
        $inv = $this->makeInvoice($this->patientA, 'DT1', 400.00);
        $pOld = PaymentService::recordPayment($inv, 400.00, 'cash', 'OLD-1', null, $this->adminUser->id, 'completed');
        $oldUtc = Carbon::now($tz)->subDays(5)->utc();
        $pOld->created_at = $oldUtc;
        $pOld->save();

        // Default last_3_days excludes 5-day-old payment
        $ajax3 = $this->actingAs($this->adminUser)->getJson(route('payments.index', ['ajax' => 1]));
        $ajax3->assertOk();
        $ajax3->assertJsonPath('kpis.netCollectionFormatted', '0.00');

        // last_7_days includes it
        $ajax7 = $this->actingAs($this->adminUser)->getJson(route('payments.index', [
            'ajax' => 1,
            'date_range' => 'last_7_days',
        ]));
        $ajax7->assertOk();
        $ajax7->assertJsonPath('kpis.netCollectionFormatted', '400.00');

        // PDF & Excel exports
        $pdfResp = $this->actingAs($this->adminUser)->get(route('payments.export.pdf', ['date_range' => 'last_7_days']));
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));

        $excelResp = $this->actingAs($this->adminUser)->get(route('payments.export.excel', ['date_range' => 'last_7_days']));
        $excelResp->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $excelResp->headers->get('content-type'));

        // Unauthorized user blocked
        $this->actingAs($this->unauthUser)->get(route('payments.index'))->assertForbidden();
        $this->actingAs($this->unauthUser)->get(route('payments.export.pdf'))->assertForbidden();
        $this->actingAs($this->unauthUser)->get(route('payments.export.excel'))->assertForbidden();
    }
}
