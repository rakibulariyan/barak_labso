<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Test;
use App\Models\User;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PaymentCollectionIntegrityTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected Patient $patient;
    protected LabOrder $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::first() ?: User::factory()->create();

        $this->patient = Patient::first() ?: Patient::create([
            'patient_id' => 'PID-TEST-PC',
            'name' => 'Payment Test Patient',
            'gender' => 'male',
            'registered_by' => $this->adminUser->id,
            'mobile' => '9999999999',
            'is_active' => true,
        ]);

        $this->order = LabOrder::first() ?: LabOrder::create([
            'order_number' => 'ORD-TEST-PC',
            'patient_id' => $this->patient->id,
            'collection_centre_id' => 1,
            'registered_at' => now(),
            'status' => 'pending',
            'total_amount' => 950.00,
            'discount_amount' => 0.00,
            'net_amount' => 950.00,
            'created_by' => $this->adminUser->id,
        ]);
    }

    public function test_single_source_of_truth_and_partial_payment()
    {
        $invoice = Invoice::create([
            'invoice_number' => 'INV-TEST-001',
            'lab_order_id' => $this->order->id,
            'patient_id' => $this->patient->id,
            'subtotal' => 950.00,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total' => 950.00,
            'payment_status' => 'pending',
            'amount_paid' => 0,
            'amount_due' => 950.00,
            'created_by' => $this->adminUser->id,
        ]);

        // Payment 1: ₹500 Cash
        $pay1 = PaymentService::recordPayment($invoice, 500.00, 'cash', 'TXN-1', 'Initial deposit', $this->adminUser->id);

        $invoice->refresh();
        $this->assertEquals(500.00, (float)$invoice->amount_paid);
        $this->assertEquals(450.00, (float)$invoice->amount_due);
        $this->assertEquals('partial', $invoice->payment_status);

        $summary = PaymentService::getCollectionData(['date_range' => 'today']);
        $this->assertGreaterThanOrEqual(500.00, $summary['totalCollection']);
        $this->assertGreaterThanOrEqual(500.00, $summary['cashCollection']);

        // Payment 2: ₹450 Cash
        $pay2 = PaymentService::recordPayment($invoice, 450.00, 'cash', 'TXN-2', 'Final settlement', $this->adminUser->id);

        $invoice->refresh();
        $this->assertEquals(950.00, (float)$invoice->amount_paid);
        $this->assertEquals(0.00, (float)$invoice->amount_due);
        $this->assertEquals('paid', $invoice->payment_status);

        $this->assertEquals(2, $invoice->completedPayments()->count());
    }

    public function test_online_payment_and_failed_payment_exclusion()
    {
        $invoice = Invoice::create([
            'invoice_number' => 'INV-TEST-002',
            'lab_order_id' => $this->order->id,
            'patient_id' => $this->patient->id,
            'subtotal' => 500.00,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total' => 500.00,
            'payment_status' => 'pending',
            'amount_paid' => 0,
            'amount_due' => 500.00,
            'created_by' => $this->adminUser->id,
        ]);

        // Online Completed Payment
        PaymentService::recordPayment($invoice, 500.00, 'online', 'UPI-9876', 'Online payment', $this->adminUser->id, 'completed');

        $invoice->refresh();
        $this->assertEquals(500.00, (float)$invoice->amount_paid);
        $this->assertEquals('paid', $invoice->payment_status);

        // Failed Payment should not affect invoice and collection
        $invoice2 = Invoice::create([
            'invoice_number' => 'INV-TEST-003',
            'lab_order_id' => $this->order->id,
            'patient_id' => $this->patient->id,
            'subtotal' => 300.00,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total' => 300.00,
            'payment_status' => 'pending',
            'amount_paid' => 0,
            'amount_due' => 300.00,
            'created_by' => $this->adminUser->id,
        ]);

        PaymentService::recordPayment($invoice2, 300.00, 'online', 'FAIL-001', 'Failed attempt', $this->adminUser->id, 'failed');

        $invoice2->refresh();
        $this->assertEquals(0.00, (float)$invoice2->amount_paid);
        $this->assertEquals('pending', $invoice2->payment_status);
    }

    public function test_refund_reconciliation()
    {
        $invoice = Invoice::create([
            'invoice_number' => 'INV-TEST-004',
            'lab_order_id' => $this->order->id,
            'patient_id' => $this->patient->id,
            'subtotal' => 500.00,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total' => 500.00,
            'payment_status' => 'pending',
            'amount_paid' => 0,
            'amount_due' => 500.00,
            'created_by' => $this->adminUser->id,
        ]);

        PaymentService::recordPayment($invoice, 500.00, 'cash', 'TXN-REF', null, $this->adminUser->id);

        $invoice->refresh();
        $this->assertEquals(500.00, (float)$invoice->amount_paid);

        // Issue ₹100 refund
        PaymentService::recordRefund($invoice, 100.00, 'Test cancelled', 'cash', null, $this->adminUser->id);

        $invoice->refresh();
        $this->assertEquals(400.00, (float)$invoice->amount_paid);
        $this->assertEquals(100.00, (float)$invoice->amount_due);
        $this->assertEquals('partial', $invoice->payment_status);
    }
}
