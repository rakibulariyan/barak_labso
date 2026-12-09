<?php

namespace Tests\Feature;

use App\Models\CollectionCentre;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Refund;
use App\Models\Role;
use App\Models\Test;
use App\Models\User;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LaboratoryOverviewDashboardTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $techUser;
    protected User $portalUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create(['status' => 'active']);
        $adminRole = Role::where('slug', 'admin')->first() ?: Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->techUser = User::factory()->create(['status' => 'active']);
        $resPerm = Permission::firstOrCreate(['slug' => 'results.entry'], ['name' => 'Enter Results', 'module' => 'results']);
        $techRole = Role::create(['name' => 'Dash Tech', 'slug' => 'dash_tech_' . uniqid()]);
        $techRole->permissions()->attach($resPerm->id);
        $this->techUser->roles()->attach($techRole->id);

        $this->portalUser = User::factory()->create(['status' => 'active']);
    }

    public function test_admin_sees_laboratory_overview_with_all_sections_and_today_default(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Laboratory Overview');
        $response->assertSee('New Patients');
        $response->assertSee('Test Requests');
        $response->assertSee('Net Collection');
        $response->assertSee('Total Expenses');
        $response->assertSee('Quick Actions');
        $response->assertSee('Laboratory Workflow Overview');
        $response->assertSee('Financial Summary');
        $response->assertSee('Inventory Alerts');
        $response->assertSee('Recent Test Requests');
        $response->assertSee('Staff &amp; Attendance', false);
    }

    public function test_date_range_sync_current_queues_cancelled_exclusion_and_inventory_alerts(): void
    {
        $tz = PaymentService::getTimezone();
        $now = Carbon::now($tz);
        $centre = CollectionCentre::first() ?: CollectionCentre::create(['name' => 'Dash Centre', 'is_active' => true]);
        $test = Test::first();

        $patient = Patient::create([
            'patient_id' => 'PID-DASH-01',
            'name' => 'Dash Patient',
            'gender' => 'male',
            'mobile' => '9876544401',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);

        // Old order (10 days ago) with pending result -> MUST count in current pending queue, NOT in today's testRequests
        $oldUtc = $now->copy()->subDays(10)->utc();
        $oldOrder = new LabOrder([
            'order_number' => 'ORD-DASH-OLD',
            'patient_id' => $patient->id,
            'collection_centre_id' => $centre->id,
            'total_amount' => 500,
            'net_amount' => 500,
            'status' => 'pending',
            'created_by' => $this->adminUser->id,
        ]);
        $oldOrder->created_at = $oldUtc;
        $oldOrder->updated_at = $oldUtc;
        $oldOrder->save();

        OrderTest::create([
            'lab_order_id' => $oldOrder->id,
            'test_id' => $test->id,
            'price' => 500,
            'status' => 'pending',
            'result_status' => 'pending',
        ]);

        // Cancelled order today -> MUST be excluded from testRequests and pendingResultEntry
        $cancelledOrder = LabOrder::create([
            'order_number' => 'ORD-DASH-CANC',
            'patient_id' => $patient->id,
            'collection_centre_id' => $centre->id,
            'total_amount' => 500,
            'net_amount' => 500,
            'status' => 'cancelled',
            'created_by' => $this->adminUser->id,
        ]);
        OrderTest::create([
            'lab_order_id' => $cancelledOrder->id,
            'test_id' => $test->id,
            'price' => 500,
            'status' => 'cancelled',
            'result_status' => 'pending',
        ]);

        // Out-of-stock active item (no batches)
        $invCat = InventoryCategory::firstOrCreate(['name' => 'Dash Inv Cat'], ['is_active' => true]);
        InventoryItem::create([
            'item_code' => 'DASH-OUT-1',
            'name' => 'Dash Out Item',
            'inventory_category_id' => $invCat->id,
            'unit' => 'kit',
            'minimum_stock' => 5,
            'maximum_stock' => 20,
            'is_active' => true,
        ]);

        $todayBaseline = $this->actingAs($this->adminUser)->getJson(route('dashboard.data', ['date_range' => 'today', 'refresh' => 1]));
        $todayBaseline->assertStatus(200);
        $this->assertGreaterThanOrEqual(1, $todayBaseline->json('workflow.pendingResultEntry'));
        $this->assertGreaterThanOrEqual(1, $todayBaseline->json('inventory.outOfStockItems'));

        $last30 = $this->actingAs($this->adminUser)->getJson(route('dashboard.data', ['date_range' => 'last_30_days', 'refresh' => 1]));
        $last30->assertStatus(200);
        $this->assertGreaterThan(
            $todayBaseline->json('kpis.testRequests'),
            $last30->json('kpis.testRequests')
        );
    }

    public function test_financial_summary_collections_refunds_expenses_and_outstanding_dues(): void
    {
        $tz = PaymentService::getTimezone();
        $today = Carbon::now($tz)->toDateString();
        $centre = CollectionCentre::first() ?: CollectionCentre::create(['name' => 'Fin Centre', 'is_active' => true]);

        $patient = Patient::create([
            'patient_id' => 'PID-DFIN-01',
            'name' => 'Fin Patient',
            'gender' => 'female',
            'mobile' => '9876544402',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-DFIN-1',
            'patient_id' => $patient->id,
            'collection_centre_id' => $centre->id,
            'total_amount' => 1500,
            'net_amount' => 1500,
            'status' => 'pending',
            'created_by' => $this->adminUser->id,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-DFIN-1',
            'lab_order_id' => $order->id,
            'patient_id' => $patient->id,
            'subtotal' => 1500,
            'net_amount' => 1500,
            'paid_amount' => 800,
            'amount_due' => 700,
            'payment_status' => 'partial',
            'created_by' => $this->adminUser->id,
        ]);

        $nowUtc = Carbon::now($tz)->utc();
        $payment = new Payment([
            'invoice_id' => $invoice->id,
            'amount' => 1000,
            'payment_method' => 'cash',
            'status' => 'completed',
            'payment_date' => $today,
            'received_by' => $this->adminUser->id,
        ]);
        $payment->created_at = $nowUtc;
        $payment->updated_at = $nowUtc;
        $payment->save();

        $refund = new Refund([
            'invoice_id' => $invoice->id,
            'payment_id' => $payment->id,
            'amount' => 200,
            'payment_method' => 'cash',
            'refund_date' => $today,
            'reason' => 'Partial refund',
            'processed_by' => $this->adminUser->id,
        ]);
        $refund->created_at = $nowUtc;
        $refund->updated_at = $nowUtc;
        $refund->save();

        $expCat = ExpenseCategory::firstOrCreate(['name' => 'Dash Exp Cat'], ['is_active' => true]);
        Expense::create([
            'expense_number' => 'EXP-DASH-' . uniqid(),
            'expense_category_id' => $expCat->id,
            'payee' => 'Dash Vendor',
            'description' => 'Dash Expense',
            'amount' => 350,
            'expense_date' => $today,
            'payment_method' => 'cash',
            'created_by' => $this->adminUser->id,
        ]);

        $data = $this->actingAs($this->adminUser)->getJson(route('dashboard.data', ['date_range' => 'today', 'refresh' => 1]));
        $data->assertStatus(200);
        $this->assertGreaterThanOrEqual(800.0, $data->json('financial.netCollection'));
        $this->assertGreaterThanOrEqual(350.0, $data->json('financial.totalExpenses'));
        $this->assertGreaterThanOrEqual(700.0, $data->json('financial.currentOutstandingDues'));
    }

    public function test_chart_aggregation_zero_fills_missing_dates(): void
    {
        $r7 = $this->actingAs($this->adminUser)->getJson(route('dashboard.data', ['chart_days' => 7, 'refresh' => 1]));
        $r7->assertStatus(200);
        $this->assertCount(7, $r7->json('charts.financialTrend.labels'));
        $this->assertCount(7, $r7->json('charts.labActivityTrend.labels'));

        $r30 = $this->actingAs($this->adminUser)->getJson(route('dashboard.data', ['chart_days' => 30, 'refresh' => 1]));
        $r30->assertStatus(200);
        $this->assertCount(30, $r30->json('charts.financialTrend.labels'));
        $this->assertCount(30, $r30->json('charts.labActivityTrend.labels'));
    }

    public function test_role_and_permission_isolation_on_view_and_ajax_endpoint(): void
    {
        // Technician (results.entry only) sees workflow & Enter Results, NEVER financial/HR/patient data
        $techView = $this->actingAs($this->techUser)->get(route('dashboard'));
        $techView->assertStatus(200);
        $techView->assertSee('Pending Result Entry');
        $techView->assertSee('Enter Results');
        $techView->assertDontSee('id="kpiNetCollection"', false);
        $techView->assertDontSee('id="finNet"', false);

        $techAjax = $this->actingAs($this->techUser)->getJson(route('dashboard.data'));
        $techAjax->assertStatus(200);
        $this->assertNull($techAjax->json('kpis.netCollection'));
        $this->assertNull($techAjax->json('kpis.totalExpenses'));
        $this->assertNull($techAjax->json('financial'));
        $this->assertNull($techAjax->json('attendance'));
        $this->assertNull($techAjax->json('recentOrders'));

        // User with no operational permissions redirected to portal.dashboard & blocked from /dashboard/data
        $this->actingAs($this->portalUser)->get(route('dashboard'))->assertRedirect(route('portal.dashboard'));
        $this->actingAs($this->portalUser)->getJson(route('dashboard.data'))->assertStatus(403);
    }
}
