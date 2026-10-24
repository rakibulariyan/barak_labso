<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Test;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class MoneyReceiptWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Gate::before(fn ($user, $ability) => true);
    }

    protected function createMockOrderWithInvoice(float $total, float $amountPaid, string $paymentMethod = 'cash'): array
    {
        $user = \App\Models\User::first();
        $centre = \App\Models\CollectionCentre::first() ?? \App\Models\CollectionCentre::create(['name' => 'Main Lab', 'is_active' => true]);

        $patient = Patient::first() ?? Patient::create([
            'patient_id' => 'BLS' . rand(100000000, 999999999),
            'name' => 'Dipali Sutradhar',
            'gender' => 'female',
            'age' => 45,
            'mobile' => '9876543210',
            'registered_by' => $user->id,
        ]);

        $order = LabOrder::create([
            'order_number' => 'BLS/26/10/' . sprintf('%05d', rand(1, 99999)),
            'patient_id' => $patient->id,
            'collection_centre_id' => $centre->id,
            'registered_at' => now(),
            'status' => 'pending',
            'total_amount' => $total,
            'discount_amount' => 0,
            'net_amount' => $total,
            'created_by' => $user->id,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-2026-' . sprintf('%06d', rand(1, 999999)),
            'lab_order_id' => $order->id,
            'patient_id' => $patient->id,
            'subtotal' => $total,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total' => $total,
            'payment_status' => 'pending',
            'amount_paid' => 0,
            'amount_due' => $total,
            'created_by' => $user->id,
        ]);

        // Add 2 tests
        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Complete Blood Count',
            'amount' => $total / 2,
        ]);
        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Liver Function Test',
            'amount' => $total / 2,
        ]);

        if ($amountPaid > 0) {
            \App\Services\PaymentService::recordPayment(
                $invoice,
                $amountPaid,
                $paymentMethod,
                'TXN' . rand(1000, 9999),
                'Initial payment',
                $user->id
            );
        }

        $invoice->refresh();

        return [$order, $invoice];
    }

    /** Case A: Full Payment */
    public function test_case_a_full_payment_generates_money_receipt(): void
    {
        [$order, $invoice] = $this->createMockOrderWithInvoice(7000.00, 7000.00);

        $this->assertEquals(7000.00, (float)$invoice->total);
        $this->assertEquals(7000.00, (float)$invoice->amount_paid);
        $this->assertEquals(0.00, (float)$invoice->amount_due);
        $this->assertEquals('paid', $invoice->payment_status);

        $html = view('pdf.invoice', ['invoice' => $invoice, 'invoices' => collect([$invoice])])->render();

        // 1. Must contain MONEY RECEIPT
        $this->assertStringContainsString('MONEY RECEIPT', $html);
        $this->assertStringContainsString('Receipt No.', $html);
        $this->assertStringContainsString('Receipt Date', $html);
        $this->assertStringContainsString('PAID', $html);
        $this->assertStringContainsString('Amount Received:', $html);
        $this->assertStringContainsString('Outstanding Balance:', $html);
        $this->assertStringContainsString('Thank you for choosing our laboratory.', $html);
        $this->assertStringContainsString('Computer Generated Money Receipt — No Signature Required', $html);

        // 2. Must NOT contain invoice terminology
        $this->assertStringNotContainsString('PATIENT BILLING INVOICE & RECEIPT', $html);
        $this->assertStringNotContainsString('Patient Billing Invoice', $html);
        $this->assertStringNotContainsString('Invoice Date', $html);
        $this->assertStringNotContainsString('Amount Paid:', $html);
        $this->assertStringNotContainsString('Balance Due:', $html);
        $this->assertStringNotContainsString('Computer Generated Invoice', $html);
    }

    /** Case B: Partial Payment */
    public function test_case_b_partial_payment_generates_money_receipt_with_accurate_balance(): void
    {
        [$order, $invoice] = $this->createMockOrderWithInvoice(7000.00, 5000.00);

        $this->assertEquals(7000.00, (float)$invoice->total);
        $this->assertEquals(5000.00, (float)$invoice->amount_paid);
        $this->assertEquals(2000.00, (float)$invoice->amount_due);
        $this->assertEquals('partial', $invoice->payment_status);

        $html = view('pdf.invoice', ['invoice' => $invoice, 'invoices' => collect([$invoice])])->render();

        $this->assertStringContainsString('MONEY RECEIPT', $html);
        $this->assertStringContainsString('Receipt No.', $html);
        $this->assertStringContainsString('PARTIALLY PAID', $html);
        $this->assertStringContainsString('5,000.00', $html);
        $this->assertStringContainsString('2,000.00', $html);
        $this->assertStringContainsString('Amount Received:', $html);
        $this->assertStringContainsString('Outstanding Balance:', $html);
        $this->assertStringContainsString('Payment Transactions', $html);
        $this->assertStringContainsString('Thank you for choosing our laboratory.', $html);
    }

    /** Case C: Zero Payment */
    public function test_case_c_no_payment_generates_registration_statement_not_money_receipt(): void
    {
        [$order, $invoice] = $this->createMockOrderWithInvoice(7000.00, 0.00);

        $this->assertEquals(7000.00, (float)$invoice->total);
        $this->assertEquals(0.00, (float)$invoice->amount_paid);
        $this->assertEquals(7000.00, (float)$invoice->amount_due);
        $this->assertEquals('pending', $invoice->payment_status);

        $html = view('pdf.invoice', ['invoice' => $invoice, 'invoices' => collect([$invoice])])->render();

        // Must NOT falsely claim to be a money receipt or state paid
        $this->assertStringNotContainsString('MONEY RECEIPT', $html);
        $this->assertStringContainsString('REGISTRATION &amp; BILLING STATEMENT', $html);
        $this->assertStringContainsString('Statement No.', $html);
        $this->assertStringContainsString('Statement Date', $html);
        $this->assertStringContainsString('PENDING', $html);
        $this->assertStringContainsString('Computer Generated Statement — No Signature Required', $html);
        $this->assertStringContainsString('No recorded payments', $html);
        $this->assertStringContainsString('0.00', $html);
        $this->assertStringContainsString('7,000.00', $html);
    }

    /** Test Multiple Payments against same registration */
    public function test_multiple_payments_and_reprinting_consistency(): void
    {
        [$order, $invoice] = $this->createMockOrderWithInvoice(7000.00, 4000.00);
        $initialPaymentCount = $invoice->payments()->count();
        $this->assertEquals(1, $initialPaymentCount);

        // Record second payment of ₹3000
        \App\Services\PaymentService::recordPayment(
            $invoice,
            3000.00,
            'online',
            'TXN-EXTRA-888',
            'Settled remaining balance',
            \App\Models\User::first()->id
        );

        $invoice->refresh();
        $this->assertEquals(2, $invoice->payments()->count());
        $this->assertEquals(7000.00, (float)$invoice->amount_paid);
        $this->assertEquals(0.00, (float)$invoice->amount_due);
        $this->assertEquals('paid', $invoice->payment_status);

        // Reprinting/rendering should not create any new payment or invoice
        $html = view('pdf.invoice', ['invoice' => $invoice, 'invoices' => collect([$invoice])])->render();
        $this->assertStringContainsString('TXN-EXTRA-888', $html);
        $this->assertEquals(2, $invoice->payments()->count());
    }

    /** Test Download Response */
    public function test_download_action_returns_correct_attachment_filename(): void
    {
        [$order, $invoice] = $this->createMockOrderWithInvoice(7000.00, 7000.00);

        $response = $this->actingAs(\App\Models\User::first())
            ->get(route('invoices.patientcopy', $invoice->id) . '?action=download');

        $response->assertStatus(200);
        $this->assertStringContainsString('Receipt_', $response->headers->get('content-disposition'));
    }
}
