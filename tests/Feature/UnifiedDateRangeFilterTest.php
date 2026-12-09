<?php

namespace Tests\Feature;

use App\Models\CollectionCentre;
use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UnifiedDateRangeFilterTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected Patient $patient;
    protected CollectionCentre $centre;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create(['status' => 'active']);
        $adminRole = Role::where('slug', 'admin')->first() ?: Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->centre = CollectionCentre::first() ?: CollectionCentre::create([
            'name' => 'Main Centre',
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'patient_id' => 'PID-DR-' . rand(1000, 9999),
            'name' => 'Date Range Patient',
            'gender' => 'male',
            'mobile' => '9876501234',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);
    }

    protected function createDatedOrderAndInvoice(string $code, Carbon $localCreatedAt, float $amount): array
    {
        $utc = $localCreatedAt->copy()->utc();

        $order = new LabOrder([
            'order_number' => 'ORD-DR-' . $code,
            'patient_id' => $this->patient->id,
            'collection_centre_id' => $this->centre->id,
            'registered_at' => $utc,
            'status' => 'pending',
            'total_amount' => $amount,
            'discount_amount' => 0,
            'discount_type' => 'flat',
            'net_amount' => $amount,
            'created_by' => $this->adminUser->id,
        ]);
        $order->created_at = $utc;
        $order->updated_at = $utc;
        $order->save();

        $invoice = new Invoice([
            'invoice_number' => 'INV-DR-' . $code,
            'lab_order_id' => $order->id,
            'patient_id' => $this->patient->id,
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
        $invoice->created_at = $utc;
        $invoice->updated_at = $utc;
        $invoice->save();

        return [$order, $invoice];
    }

    public function test_default_last_3_days_and_presets_on_both_directories(): void
    {
        $tz = PaymentService::getTimezone();
        $now = Carbon::now($tz);

        // Today, 2 days ago (included in Last 3 Days), 3 days ago (excluded from Last 3 Days, included in Last 7 Days), 10 days ago (included in Last 30 Days)
        $this->createDatedOrderAndInvoice('TODAY', $now->copy()->startOfDay()->addHours(9), 100.00);
        $this->createDatedOrderAndInvoice('DAY2', $now->copy()->subDays(2)->startOfDay()->addMinutes(5), 200.00);
        $this->createDatedOrderAndInvoice('DAY3', $now->copy()->subDays(3)->endOfDay()->subMinute(), 300.00);
        $this->createDatedOrderAndInvoice('DAY10', $now->copy()->subDays(10)->startOfDay()->addHours(12), 400.00);

        // 1. Default HTML load on Billing Invoices Directory selects Last 3 Days and excludes DAY3 / DAY10
        $invPage = $this->actingAs($this->adminUser)->get(route('invoices.index'));
        $invPage->assertOk();
        $invPage->assertSee('<option value="last_3_days" selected>', false);
        $invPage->assertSee('INV-DR-TODAY');
        $invPage->assertSee('INV-DR-DAY2');
        $invPage->assertDontSee('INV-DR-DAY3');
        $invPage->assertDontSee('INV-DR-DAY10');

        // 2. Default HTML load on Test Requests Directory selects Last 3 Days and excludes DAY3 / DAY10
        $ordPage = $this->actingAs($this->adminUser)->get(route('orders.index'));
        $ordPage->assertOk();
        $ordPage->assertSee('<option value="last_3_days" selected>', false);
        $ordPage->assertSee('ORD-DR-TODAY');
        $ordPage->assertSee('ORD-DR-DAY2');
        $ordPage->assertDontSee('ORD-DR-DAY3');
        $ordPage->assertDontSee('ORD-DR-DAY10');

        // 3. AJAX Last 7 Days includes TODAY, DAY2, DAY3 (total 3, billed 600.00)
        $inv7 = $this->actingAs($this->adminUser)->getJson(route('invoices.index', ['ajax' => 1, 'date_range' => 'last_7_days']));
        $inv7->assertOk();
        $inv7->assertJsonPath('kpis.totalInvoices', 3);
        $inv7->assertJsonPath('kpis.totalBilledFormatted', '600.00');

        $ord7 = $this->actingAs($this->adminUser)->getJson(route('orders.index', ['ajax' => 1, 'date_range' => 'last_7_days']));
        $ord7->assertOk();
        $ord7->assertJsonPath('kpis.totalRequests', 3);

        // 4. AJAX All Time includes all 4 (billed 1,000.00)
        $invAll = $this->actingAs($this->adminUser)->getJson(route('invoices.index', ['ajax' => 1, 'date_range' => 'all']));
        $invAll->assertOk();
        $invAll->assertJsonPath('kpis.totalInvoices', 4);
        $invAll->assertJsonPath('kpis.totalBilledFormatted', '1,000.00');

        // 5. Custom inclusive date range (DAY10 only)
        $day10Str = $now->copy()->subDays(10)->toDateString();
        $invCustom = $this->actingAs($this->adminUser)->getJson(route('invoices.index', [
            'ajax' => 1,
            'date_range' => 'custom',
            'date_from' => $day10Str,
            'date_to' => $day10Str,
        ]));
        $invCustom->assertOk();
        $invCustom->assertJsonPath('kpis.totalInvoices', 1);
        $invCustom->assertJsonPath('kpis.totalBilledFormatted', '400.00');

        $ordCustom = $this->actingAs($this->adminUser)->getJson(route('orders.index', [
            'ajax' => 1,
            'date_range' => 'custom',
            'date_from' => $day10Str,
            'date_to' => $day10Str,
        ]));
        $ordCustom->assertOk();
        $ordCustom->assertJsonPath('kpis.totalRequests', 1);
        $this->assertStringContainsString('ORD-DR-DAY10', $ordCustom->json('html'));
    }
}
