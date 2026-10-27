<?php

namespace Tests\Feature;

use App\Models\CollectionCentre;
use App\Models\DiscountLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Test as LabTest;
use App\Models\User;
use App\Services\DiscountService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DiscountManagementWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $staffUser;
    protected Patient $patient;
    protected CollectionCentre $centre;
    protected LabTest $testCBC;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::where('status', 'active')->first() ?: User::factory()->create(['status' => 'active']);
        $this->adminUser->status = 'active';
        $this->adminUser->save();
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole && !$this->adminUser->roles->contains($adminRole->id)) {
            $this->adminUser->roles()->attach($adminRole->id);
        }

        $this->staffUser = User::factory()->create(['status' => 'active']);

        $this->centre = CollectionCentre::first() ?: CollectionCentre::create([
            'name' => 'Main Center',
            'is_active' => true,
        ]);

        $this->patient = Patient::first() ?: Patient::create([
            'patient_id' => 'BLS' . rand(100000000, 999999999),
            'name' => 'Dipali Sutradhar',
            'gender' => 'female',
            'age' => 45,
            'mobile' => '9876543210',
            'registered_by' => $this->adminUser->id,
        ]);

        $this->testCBC = LabTest::first() ?: LabTest::create([
            'test_code' => 'CBC01',
            'test_name' => 'Complete Blood Count',
            'price' => 600.00,
            'is_active' => true,
        ]);
    }

    /**
     * Requirement 1:
     * For a ₹600 test total with a 50% discount, the discount must be ₹300,
     * the grand total ₹300, amount received ₹300, and outstanding balance ₹0.
     * Never allow the discount to exceed the test total or display an incorrect negative discount.
     */
    public function test_requirement_1_sixty_hundred_with_fifty_percent_discount(): void
    {
        // 1. Calculate via DiscountService
        $calc = DiscountService::calculate(600.00, 'percentage', 50);
        $this->assertEquals(600.00, $calc['subtotal']);
        $this->assertEquals(300.00, $calc['discount_amount']);
        $this->assertEquals(300.00, $calc['net_amount']);

        // 2. Simulate Registration Controller workflow
        $order = LabOrder::create([
            'order_number' => 'BLS/26/10/TEST01',
            'patient_id' => $this->patient->id,
            'collection_centre_id' => $this->centre->id,
            'registered_at' => now(),
            'status' => 'pending',
            'total_amount' => $calc['subtotal'],
            'discount_amount' => $calc['discount_amount'],
            'discount_type' => 'percentage',
            'net_amount' => $calc['net_amount'],
            'created_by' => $this->adminUser->id,
        ]);

        OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $this->testCBC->id,
            'price' => 600.00,
            'result_status' => 'pending',
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-TEST-0001',
            'lab_order_id' => $order->id,
            'patient_id' => $this->patient->id,
            'subtotal' => 600.00,
            'discount_amount' => 300.00,
            'discount_type' => 'percentage',
            'tax_amount' => 0.00,
            'total' => 300.00,
            'payment_status' => 'pending',
            'amount_paid' => 0.00,
            'amount_due' => 300.00,
            'created_by' => $this->adminUser->id,
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'test_id' => $this->testCBC->id,
            'description' => 'Complete Blood Count',
            'amount' => 600.00,
        ]);

        // 3. Receive ₹300 payment
        PaymentService::recordPayment($invoice, 300.00, 'cash', 'TXN-300', 'Payment at registration', $this->adminUser->id);

        $invoice->refresh();

        // Assert exact numbers required by user
        $this->assertEquals(600.00, (float)$invoice->subtotal);
        $this->assertEquals(300.00, (float)$invoice->discount_amount);
        $this->assertEquals(300.00, (float)$invoice->total);
        $this->assertEquals(300.00, (float)$invoice->amount_paid);
        $this->assertEquals(0.00, (float)$invoice->amount_due);
        $this->assertEquals('paid', $invoice->payment_status);

        // 4. Render Money Receipt view and assert accurate figures and positive status
        $html = view('pdf.invoice', ['invoice' => $invoice, 'invoices' => collect([$invoice])])->render();
        $this->assertStringContainsString('MONEY RECEIPT', $html);
        $this->assertStringContainsString('600.00', $html);
        $this->assertStringContainsString('300.00', $html);
        $this->assertStringContainsString('0.00', $html);
        $this->assertStringContainsString('PAID', $html);
        $this->assertStringNotContainsString('- 1,800', $html);
        $this->assertStringNotContainsString('PARTIALLY PAID', $html);
    }

    /**
     * Requirement 1 constraint: Never allow discount to exceed test total.
     */
    public function test_discount_cannot_exceed_test_total(): void
    {
        // Flat discount ₹1000 on ₹600 test: must be capped at ₹600
        $calcFlat = DiscountService::calculate(600.00, 'flat', 1000.00);
        $this->assertEquals(600.00, $calcFlat['discount_amount']);
        $this->assertEquals(0.00, $calcFlat['net_amount']);

        // Percentage discount 150%: must be capped at 100% (₹600)
        $calcPercent = DiscountService::calculate(600.00, 'percentage', 150.00);
        $this->assertEquals(600.00, $calcPercent['discount_amount']);
        $this->assertEquals(0.00, $calcPercent['net_amount']);

        // Negative discount: must be normalized to 0
        $calcNegative = DiscountService::calculate(600.00, 'flat', -50.00);
        $this->assertEquals(0.00, $calcNegative['discount_amount']);
        $this->assertEquals(600.00, $calcNegative['net_amount']);
    }

    /**
     * Requirement 2: Apply Discounts Later.
     * Allow authorized users to apply or modify discounts on existing registrations/orders with partial or pending payments.
     * Recalculate payable amount and outstanding balance immediately, even after an initial receipt has been generated.
     */
    public function test_requirement_2_apply_discount_later_on_partial_payment(): void
    {
        // Order with ₹600 subtotal, initially ₹0 discount, ₹200 paid, ₹400 balance
        $order = LabOrder::create([
            'order_number' => 'BLS/26/10/LATER01',
            'patient_id' => $this->patient->id,
            'collection_centre_id' => $this->centre->id,
            'registered_at' => now(),
            'status' => 'pending',
            'total_amount' => 600.00,
            'discount_amount' => 0.00,
            'net_amount' => 600.00,
            'created_by' => $this->adminUser->id,
        ]);

        OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $this->testCBC->id,
            'price' => 600.00,
            'result_status' => 'pending',
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-LATER-0001',
            'lab_order_id' => $order->id,
            'patient_id' => $this->patient->id,
            'subtotal' => 600.00,
            'discount_amount' => 0.00,
            'total' => 600.00,
            'payment_status' => 'pending',
            'amount_paid' => 0.00,
            'amount_due' => 600.00,
            'created_by' => $this->adminUser->id,
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'test_id' => $this->testCBC->id,
            'description' => 'Complete Blood Count',
            'amount' => 600.00,
        ]);

        // Record initial partial payment of ₹200
        PaymentService::recordPayment($invoice, 200.00, 'cash', 'TXN-INIT-200', 'Initial partial payment', $this->adminUser->id);

        $invoice->refresh();
        $this->assertEquals(200.00, (float)$invoice->amount_paid);
        $this->assertEquals(400.00, (float)$invoice->amount_due);
        $this->assertEquals('partial', $invoice->payment_status);

        // Authorized user now applies 50% discount later
        $response = $this->actingAs($this->adminUser)
            ->post(route('invoices.discount', $invoice->id), [
                'discount_amount' => 50,
                'discount_type' => 'percentage',
                'reason' => 'Authorized patient concession approved by supervisor',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $invoice->refresh();
        $order->refresh();

        // Immediately recalculated:
        // Subtotal = 600, Discount = 300, Total = 300
        // Amount Paid = 200 (payment history preserved)
        // Outstanding Balance = 100
        // Status = partial
        $this->assertEquals(600.00, (float)$invoice->subtotal);
        $this->assertEquals(300.00, (float)$invoice->discount_amount);
        $this->assertEquals(300.00, (float)$invoice->total);
        $this->assertEquals(200.00, (float)$invoice->amount_paid);
        $this->assertEquals(100.00, (float)$invoice->amount_due);
        $this->assertEquals('partial', $invoice->payment_status);

        $this->assertEquals(300.00, (float)$order->discount_amount);
        $this->assertEquals(300.00, (float)$order->net_amount);

        // Verify payment transaction history is preserved (1 payment record)
        $this->assertEquals(1, $invoice->payments()->count());
        $this->assertEquals(200.00, (float)$invoice->payments()->first()->amount);

        // Verify DiscountLog was recorded
        $log = DiscountLog::where('invoice_id', $invoice->id)->first();
        $this->assertNotNull($log);
        $this->assertEquals(0.00, (float)$log->old_discount_amount);
        $this->assertEquals(300.00, (float)$log->new_discount_amount);
        $this->assertEquals(600.00, (float)$log->old_total);
        $this->assertEquals(300.00, (float)$log->new_total);
        $this->assertEquals(400.00, (float)$log->old_amount_due);
        $this->assertEquals(100.00, (float)$log->new_amount_due);
        $this->assertEquals('Authorized patient concession approved by supervisor', $log->reason);
        $this->assertEquals($this->adminUser->id, $log->changed_by);
    }

    /**
     * Requirement 3: Financial Integrity & Overpayment/Refund Handling.
     * When discount applied later reduces grand total below already paid amount,
     * overpayment is detected and can be automatically refunded.
     */
    public function test_requirement_3_overpayment_and_refund_handling(): void
    {
        // Patient has paid ₹400 on ₹600 order
        $order = LabOrder::create([
            'order_number' => 'BLS/26/10/OVER01',
            'patient_id' => $this->patient->id,
            'collection_centre_id' => $this->centre->id,
            'registered_at' => now(),
            'status' => 'pending',
            'total_amount' => 600.00,
            'discount_amount' => 0.00,
            'net_amount' => 600.00,
            'created_by' => $this->adminUser->id,
        ]);

        OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $this->testCBC->id,
            'price' => 600.00,
            'result_status' => 'pending',
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-OVER-0001',
            'lab_order_id' => $order->id,
            'patient_id' => $this->patient->id,
            'subtotal' => 600.00,
            'discount_amount' => 0.00,
            'total' => 600.00,
            'payment_status' => 'pending',
            'amount_paid' => 0.00,
            'amount_due' => 600.00,
            'created_by' => $this->adminUser->id,
        ]);

        PaymentService::recordPayment($invoice, 400.00, 'cash', 'TXN-400', 'Initial payment', $this->adminUser->id);

        // Apply 50% discount with auto-refund option checked
        $response = $this->actingAs($this->adminUser)
            ->post(route('invoices.discount', $invoice->id), [
                'discount_amount' => 50,
                'discount_type' => 'percentage',
                'reason' => 'Post-billing concession approved with cash refund',
                'issue_refund' => 1,
                'refund_method' => 'cash',
                'refund_reference' => 'REF-CASH-100',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $invoice->refresh();

        // Grand total is ₹300.
        // Patient paid ₹400, so ₹100 refund was created.
        // Net amount paid is now ₹300, balance is ₹0, status is paid.
        $this->assertEquals(300.00, (float)$invoice->total);
        $this->assertEquals(300.00, (float)$invoice->amount_paid);
        $this->assertEquals(0.00, (float)$invoice->amount_due);
        $this->assertEquals('paid', $invoice->payment_status);

        $refund = $invoice->refunds()->first();
        $this->assertNotNull($refund);
        $this->assertEquals(100.00, (float)$refund->amount);
        $this->assertEquals('cash', $refund->payment_method);
        $this->assertEquals('REF-CASH-100', $refund->reference_number);
    }

    /**
     * Requirement 3: Permission enforcement.
     * Unauthorized users cannot change discounts.
     */
    public function test_discount_permission_enforcement(): void
    {
        $order = LabOrder::create([
            'order_number' => 'BLS/26/10/PERM01',
            'patient_id' => $this->patient->id,
            'collection_centre_id' => $this->centre->id,
            'registered_at' => now(),
            'status' => 'pending',
            'total_amount' => 600.00,
            'discount_amount' => 0.00,
            'net_amount' => 600.00,
            'created_by' => $this->adminUser->id,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-PERM-0001',
            'lab_order_id' => $order->id,
            'patient_id' => $this->patient->id,
            'subtotal' => 600.00,
            'discount_amount' => 0.00,
            'total' => 600.00,
            'payment_status' => 'pending',
            'amount_paid' => 0.00,
            'amount_due' => 600.00,
            'created_by' => $this->adminUser->id,
        ]);

        // Staff without billing.edit permission must be forbidden
        $response = $this->actingAs($this->staffUser)
            ->post(route('invoices.discount', $invoice->id), [
                'discount_amount' => 50,
                'discount_type' => 'percentage',
                'reason' => 'Unauthorized discount attempt',
            ]);

        $response->assertStatus(403);
    }
}
