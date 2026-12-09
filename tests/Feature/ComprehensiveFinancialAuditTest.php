<?php

namespace Tests\Feature;

use App\Models\CollectionCentre;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\IncentiveRule;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Referral;
use App\Models\ReferralPartner;
use App\Models\ReferralPartnerType;
use App\Models\Refund;
use App\Models\Role;
use App\Models\Test as LabTest;
use App\Models\TestDepartment;
use App\Models\User;
use App\Services\DiscountService;
use App\Services\InvoicePaginationService;
use App\Services\LabOrderService;
use App\Services\PaymentService;
use App\Services\ReferralSettlementService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class ComprehensiveFinancialAuditTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected CollectionCentre $centre;
    protected Patient $patient;
    protected TestDepartment $dept;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::where('status', 'active')->first() ?: User::factory()->create(['status' => 'active']);
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole && !$this->adminUser->roles->contains($adminRole->id)) {
            $this->adminUser->roles()->attach($adminRole->id);
        }

        $this->centre = CollectionCentre::first() ?: CollectionCentre::create([
            'name' => 'Audit Main Centre',
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'patient_id' => 'PID-AUD-' . rand(100000, 999999),
            'name' => 'Financial Audit Patient',
            'gender' => 'male',
            'age' => 35,
            'mobile' => '9876500001',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);

        $this->dept = TestDepartment::first() ?: TestDepartment::create([
            'name' => 'Biochemistry Audit',
            'is_active' => true,
        ]);
    }

    protected function makeTest(string $code, string $name, float $price): LabTest
    {
        return LabTest::create([
            'test_department_id' => $this->dept->id,
            'test_code' => $code . '-' . rand(100, 999),
            'test_name' => $name,
            'price' => $price,
            'test_type' => 'single',
            'is_active' => true,
        ]);
    }

    protected function makeOrderWithInvoice(array $testsWithPrices, ?string $discountType = null, float $discountAmount = 0.0): array
    {
        $subtotal = round(array_sum(array_map(fn($t) => (float) $t->price, $testsWithPrices)), 2);
        $calc = DiscountService::calculate($subtotal, $discountType, $discountAmount);

        $order = LabOrder::create([
            'order_number' => 'ORD-AUD-' . Str::upper(Str::random(6)),
            'patient_id' => $this->patient->id,
            'collection_centre_id' => $this->centre->id,
            'registered_at' => now(),
            'status' => 'pending',
            'total_amount' => $calc['subtotal'],
            'discount_amount' => $calc['discount_amount'],
            'discount_type' => $calc['discount_type'],
            'net_amount' => $calc['net_amount'],
            'created_by' => $this->adminUser->id,
        ]);

        foreach ($testsWithPrices as $test) {
            OrderTest::create([
                'lab_order_id' => $order->id,
                'test_id' => $test->id,
                'price' => $test->price,
                'result_status' => 'pending',
            ]);
        }

        $invoice = Invoice::create([
            'invoice_number' => 'INV-AUD-' . Str::upper(Str::random(6)),
            'lab_order_id' => $order->id,
            'patient_id' => $this->patient->id,
            'subtotal' => $calc['subtotal'],
            'discount_amount' => $calc['discount_amount'],
            'discount_type' => $calc['discount_type'],
            'tax_amount' => 0.00,
            'total' => $calc['net_amount'],
            'payment_status' => $calc['net_amount'] <= 0 ? 'paid' : 'pending',
            'amount_paid' => 0.00,
            'amount_due' => $calc['net_amount'],
            'created_by' => $this->adminUser->id,
        ]);

        foreach ($testsWithPrices as $test) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'test_id' => $test->id,
                'description' => $test->test_name,
                'amount' => $test->price,
            ]);
        }

        return [$order, $invoice];
    }

    public function test_multiple_partial_payments_mixed_methods_and_due_collection(): void
    {
        $t1 = $this->makeTest('AUD-A', 'Lipid Profile', 1200.00);
        $t2 = $this->makeTest('AUD-B', 'Thyroid Panel', 800.00);
        [$order, $invoice] = $this->makeOrderWithInvoice([$t1, $t2]);

        $this->assertEquals(2000.00, (float) $invoice->total);
        $this->assertEquals(2000.00, (float) $invoice->amount_due);
        $this->assertEquals('pending', $invoice->payment_status);

        // Payment 1: ₹800 cash
        $this->actingAs($this->adminUser)->post(route('invoices.pay', $invoice->id), [
            'amount' => 800.00,
            'payment_method' => 'cash',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertEquals(800.00, (float) $invoice->amount_paid);
        $this->assertEquals(1200.00, (float) $invoice->amount_due);
        $this->assertEquals('partial', $invoice->payment_status);

        // Payment 2: ₹500 online
        $this->actingAs($this->adminUser)->post(route('invoices.pay', $invoice->id), [
            'amount' => 500.00,
            'payment_method' => 'online',
            'reference_number' => 'UPI-AUD-500',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertEquals(1300.00, (float) $invoice->amount_paid);
        $this->assertEquals(700.00, (float) $invoice->amount_due);
        $this->assertEquals('partial', $invoice->payment_status);

        // Payment 3: ₹700 online
        $this->actingAs($this->adminUser)->post(route('invoices.pay', $invoice->id), [
            'amount' => 700.00,
            'payment_method' => 'online',
            'reference_number' => 'UPI-AUD-700',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertEquals(2000.00, (float) $invoice->amount_paid);
        $this->assertEquals(0.00, (float) $invoice->amount_due);
        $this->assertEquals('paid', $invoice->payment_status);
        $this->assertEquals(3, $invoice->completedPayments()->count());
    }

    public function test_overpayment_duplicate_submission_and_cancelled_invoice_payment_blocked(): void
    {
        $t1 = $this->makeTest('AUD-C', 'CBC Audit', 500.00);
        [$order, $invoice] = $this->makeOrderWithInvoice([$t1]);

        // Duplicate idempotency key blocked
        $idem = (string) Str::uuid();
        $this->actingAs($this->adminUser)->post(route('invoices.pay', $invoice->id), [
            'amount' => 200.00,
            'payment_method' => 'cash',
            'idempotency_key' => $idem,
        ])->assertSessionHas('success');

        $this->actingAs($this->adminUser)->post(route('invoices.pay', $invoice->id), [
            'amount' => 200.00,
            'payment_method' => 'cash',
            'idempotency_key' => $idem,
        ])->assertSessionHas('error');

        $invoice->refresh();
        $this->assertEquals(200.00, (float) $invoice->amount_paid);
        $this->assertEquals(300.00, (float) $invoice->amount_due);

        // Overpayment blocked at service layer
        $this->expectException(\InvalidArgumentException::class);
        PaymentService::recordPayment($invoice, 350.00, 'cash');
    }

    public function test_payment_rejected_on_cancelled_order(): void
    {
        $t1 = $this->makeTest('AUD-D', 'LFT Audit', 600.00);
        [$order, $invoice] = $this->makeOrderWithInvoice([$t1]);

        $order->update(['status' => 'cancelled']);

        $this->actingAs($this->adminUser)->post(route('invoices.pay', $invoice->id), [
            'amount' => 600.00,
            'payment_method' => 'cash',
        ])->assertSessionHas('error');

        $invoice->refresh();
        $this->assertEquals(0.00, (float) $invoice->amount_paid);
    }

    public function test_historical_test_prices_preserved_when_master_price_changes(): void
    {
        $t1 = $this->makeTest('AUD-E', 'Renal Panel', 500.00);
        [$order, $invoice] = $this->makeOrderWithInvoice([$t1]);

        // Master price increases from 500 to 900 later
        $t1->update(['price' => 900.00]);

        // Applying a 10% discount must still use historical ₹500 subtotal, NOT ₹900
        $result = DiscountService::applyDiscountToOrderAndInvoice($order, 10, 'percentage', 'Senior citizen discount', $this->adminUser->id);

        $this->assertEquals(500.00, (float) $result['invoice']->subtotal);
        $this->assertEquals(50.00, (float) $result['invoice']->discount_amount);
        $this->assertEquals(450.00, (float) $result['invoice']->total);
    }

    public function test_repeated_partial_test_cancellations_preserve_percentage_discount_and_sync_invoice_pdf(): void
    {
        $t1 = $this->makeTest('AUD-F1', 'Test One', 500.00);
        $t2 = $this->makeTest('AUD-F2', 'Test Two', 200.00);
        $t3 = $this->makeTest('AUD-F3', 'Test Three', 300.00);
        [$order, $invoice] = $this->makeOrderWithInvoice([$t1, $t2, $t3], 'percentage', 10.0);

        $this->assertEquals(1000.00, (float) $invoice->subtotal);
        $this->assertEquals(100.00, (float) $invoice->discount_amount);
        $this->assertEquals(900.00, (float) $invoice->total);

        $ot1 = $order->orderTests()->where('test_id', $t1->id)->first();
        $ot2 = $order->orderTests()->where('test_id', $t2->id)->first();

        // Cancel Test 1 (₹500) -> remaining ₹500, 10% discount = ₹50, net = ₹450
        $this->actingAs($this->adminUser)->post(route('orders.cancel', $order->id), [
            'order_test_ids' => [$ot1->id],
            'cancellation_reason' => 'Patient declined',
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertEquals(500.00, (float) $invoice->subtotal);
        $this->assertEquals(50.00, (float) $invoice->discount_amount);
        $this->assertEquals(450.00, (float) $invoice->total);

        // Cancel Test 2 (₹200) -> remaining ₹300, 10% discount MUST still be ₹30 (not ₹15!), net = ₹270
        $this->actingAs($this->adminUser)->post(route('orders.cancel', $order->id), [
            'order_test_ids' => [$ot2->id],
            'cancellation_reason' => 'Sample insufficient',
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertEquals(300.00, (float) $invoice->subtotal);
        $this->assertEquals(30.00, (float) $invoice->discount_amount);
        $this->assertEquals(270.00, (float) $invoice->total);

        // Verify InvoicePaginationService excludes cancelled items
        $invoice->load(['labOrder.orderTests.test', 'items', 'completedPayments']);
        $plan = app(InvoicePaginationService::class)->buildRenderPlan($invoice, 'default');
        $this->assertCount(1, $plan['testItems']);
    }

    public function test_zero_value_invoice_from_100_percent_discount(): void
    {
        $t1 = $this->makeTest('AUD-Z', 'Free Camp Test', 400.00);
        [$order, $invoice] = $this->makeOrderWithInvoice([$t1], 'percentage', 100.0);

        $this->assertEquals(400.00, (float) $invoice->subtotal);
        $this->assertEquals(400.00, (float) $invoice->discount_amount);
        $this->assertEquals(0.00, (float) $invoice->total);
        $this->assertEquals(0.00, (float) $invoice->amount_due);
        $this->assertEquals('paid', $invoice->payment_status);
    }

    public function test_daily_collection_uses_payment_date_not_invoice_creation_date(): void
    {
        $tz = PaymentService::getTimezone();
        $yesterdayUtc = Carbon::now($tz)->subDay()->setTime(14, 0)->utc();

        $t1 = $this->makeTest('AUD-DC', 'HbA1c Audit', 2000.00);
        [$order, $invoice] = $this->makeOrderWithInvoice([$t1]);
        $invoice->created_at = $yesterdayUtc;
        $invoice->save();

        // ₹800 paid yesterday
        $p1 = PaymentService::recordPayment($invoice, 800.00, 'cash', 'YEST-1', null, $this->adminUser->id);
        $p1->created_at = $yesterdayUtc;
        $p1->save();

        // ₹1,200 due paid today (online)
        $p2 = PaymentService::recordPayment($invoice, 1200.00, 'online', 'TODAY-1', null, $this->adminUser->id);

        $yesterdayData = PaymentService::getCollectionData(['date_range' => 'yesterday']);
        $todayData = PaymentService::getCollectionData(['date_range' => 'today']);

        $this->assertGreaterThanOrEqual(800.00, $yesterdayData['cashCollection']);
        $this->assertGreaterThanOrEqual(1200.00, $todayData['onlineCollection']);
    }

    public function test_settled_referral_is_protected_when_order_is_cancelled(): void
    {
        $ptype = ReferralPartnerType::first() ?: ReferralPartnerType::create(['name' => 'Doctor', 'is_active' => true]);
        $partner = ReferralPartner::create([
            'partner_id' => 'REF-AUD-' . rand(1000, 9999),
            'name' => 'Dr. Audit',
            'partner_type_id' => $ptype->id,
            'is_active' => true,
        ]);
        IncentiveRule::create([
            'partner_id' => $partner->id,
            'test_id' => null,
            'incentive_type' => 'percentage',
            'incentive_value' => 10.00,
            'valid_from' => now()->toDateString(),
            'is_active' => true,
        ]);

        $t1 = $this->makeTest('AUD-REF', 'Thyroid Audit', 1000.00);
        [$order, $invoice] = $this->makeOrderWithInvoice([$t1]);
        $order->update(['referral_partner_id' => $partner->id]);

        LabOrderService::createReferralIncentives($order, $order->orderTests, [$partner->id]);
        $settlement = ReferralSettlementService::settlePartner($partner, 100.00, 'cash', null, 'Full payout', $this->adminUser->id);

        $ot1 = $order->orderTests()->first();
        $this->actingAs($this->adminUser)->post(route('orders.cancel', $order->id), [
            'order_test_ids' => [$ot1->id],
            'cancellation_reason' => 'Patient cancelled',
        ])->assertRedirect();

        // Settled referral & its allocation item MUST still exist and reconcile
        $audit = ReferralSettlementService::auditPartnerLedger($partner);
        $this->assertTrue($audit['isReconciled']);
        $this->assertEquals(100.00, $audit['totalSettled']);
    }

    public function test_finance_audit_command_runs_read_only_and_passes_on_clean_data(): void
    {
        $this->artisan('finance:audit')->assertSuccessful();
    }
}
