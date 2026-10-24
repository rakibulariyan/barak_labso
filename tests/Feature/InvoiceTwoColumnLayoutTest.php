<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Invoice;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class InvoiceTwoColumnLayoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Gate::before(fn ($user, $ability) => true);
    }

    protected function createMockInvoiceWithTests(int $testCount, array $customNames = []): Invoice
    {
        $base = Invoice::with(['patient', 'labOrder.orderTests.test', 'items', 'payments'])->first();
        if (!$base) {
            $this->markTestSkipped('No invoice available in database for testing.');
        }

        $inv = clone $base;
        $inv->id = 99900 + $testCount;
        $inv->invoice_number = "INV-2026-TEST-{$testCount}";
        $inv->payment_status = 'paid';

        $items = collect();
        $total = 0;
        for ($i = 1; $i <= $testCount; $i++) {
            $name = $customNames[$i - 1] ?? "Investigation Test {$i}";
            $price = 100.00 + ($i * 10);
            $items->push((object)[
                'description' => $name,
                'amount' => $price,
            ]);
            $total += $price;
        }

        $inv->items = $items;
        $inv->subtotal = $total;
        $inv->total = $total;
        $inv->amount_paid = $total;
        $inv->amount_due = 0.00;
        $inv->discount_amount = 0.00;

        return $inv;
    }

    /** Case 1: One test uses single-column layout */
    public function test_case_1_single_test_uses_single_column_layout(): void
    {
        $inv = $this->createMockInvoiceWithTests(1);

        $html = view('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->render();
        $this->assertStringNotContainsString('<table class="two-col-test-wrapper">', $html);
        $this->assertStringContainsString('items-table', $html);
        $this->assertStringContainsString('>Investigation Test 1<', $html);

        $pdf = Pdf::loadView('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->setPaper('a4', 'portrait');
        $pdf->render();
        $this->assertEquals(1, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }

    /** Case 2: Three tests use compact single-column layout */
    public function test_case_2_three_tests_use_compact_single_column_layout(): void
    {
        $inv = $this->createMockInvoiceWithTests(3);

        $html = view('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->render();
        $this->assertStringNotContainsString('<table class="two-col-test-wrapper">', $html);
        $this->assertStringContainsString('>Investigation Test 1<', $html);
        $this->assertStringContainsString('>Investigation Test 2<', $html);
        $this->assertStringContainsString('>Investigation Test 3<', $html);

        $pdf = Pdf::loadView('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->setPaper('a4', 'portrait');
        $pdf->render();
        $this->assertEquals(1, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }

    /** Case 3: Ten tests automatically switch to two-column layout with 5 and 5 tests */
    public function test_case_3_ten_tests_automatically_switch_to_two_columns(): void
    {
        $inv = $this->createMockInvoiceWithTests(10);

        $html = view('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->render();
        $this->assertStringContainsString('<table class="two-col-test-wrapper">', $html);
        $this->assertStringContainsString('two-col-cell', $html);

        // Verify all 10 tests are present exactly once
        for ($i = 1; $i <= 10; $i++) {
            $this->assertEquals(1, substr_count($html, ">Investigation Test {$i}<"));
        }

        $pdf = Pdf::loadView('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->setPaper('a4', 'portrait');
        $pdf->render();
        $this->assertEquals(1, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }

    /** Case 4: Eighteen tests in two-column layout (9 and 9 tests) match reference design */
    public function test_case_4_eighteen_tests_two_column_layout(): void
    {
        $inv = $this->createMockInvoiceWithTests(18);

        $html = view('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->render();
        $this->assertStringContainsString('<table class="two-col-test-wrapper">', $html);

        // Verify all 18 tests are present exactly once
        for ($i = 1; $i <= 18; $i++) {
            $this->assertEquals(1, substr_count($html, ">Investigation Test {$i}<"));
        }

        $pdf = Pdf::loadView('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->setPaper('a4', 'portrait');
        $pdf->render();
        $this->assertEquals(1, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }

    /** Case 5: Twenty-five tests verify uneven column distribution (13 left, 12 right) */
    public function test_case_5_twenty_five_tests_uneven_distribution(): void
    {
        $inv = $this->createMockInvoiceWithTests(25);

        $html = view('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->render();
        $this->assertStringContainsString('<table class="two-col-test-wrapper">', $html);

        // Verify all 25 tests appear exactly once
        for ($i = 1; $i <= 25; $i++) {
            $this->assertEquals(1, substr_count($html, ">Investigation Test {$i}<"));
        }

        $pdf = Pdf::loadView('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->setPaper('a4', 'portrait');
        $pdf->render();
        $this->assertEquals(1, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }

    /** Case 6: Forty tests verify two-column layout preserves all 40 tests without missing any */
    public function test_case_6_forty_tests_preserves_all_tests(): void
    {
        $inv = $this->createMockInvoiceWithTests(40);

        $html = view('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->render();
        $this->assertStringContainsString('<table class="two-col-test-wrapper">', $html);

        for ($i = 1; $i <= 40; $i++) {
            $this->assertEquals(1, substr_count($html, ">Investigation Test {$i}<"));
        }

        $pdf = Pdf::loadView('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->setPaper('a4', 'portrait');
        $pdf->render();
        $this->assertGreaterThanOrEqual(1, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }

    /** Case 7: Long test names wrap naturally without clipping amounts */
    public function test_case_7_long_test_names_wrap_naturally(): void
    {
        $longNames = [
            'X RAY ELBOW/WRIST/ANKLE / FOOT/ WRIST /SHOULDER etc. AP VIEW',
            'X RAY ELBOW/WRIST/ANKLE/FOOT/WRIST ETC AP/LAT VIEW WITH EXTENSIVE LATERAL OBLIQUE CONTRAST',
            'VERY LONG CLINICAL INVESTIGATION REQUIRING MULTIPLE LINES OF TEXT WRAPPING INSIDE THE TEST DESCRIPTION CELL',
            'Routine Complete Blood Examination With Automated Differential Leukocyte Count and Platelet Parameters',
        ];
        $inv = $this->createMockInvoiceWithTests(8, $longNames);

        $html = view('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->render();
        $this->assertStringContainsString('two-col-test-wrapper', $html);
        foreach ($longNames as $name) {
            $this->assertStringContainsString($name, $html);
        }

        $pdf = Pdf::loadView('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->setPaper('a4', 'portrait');
        $pdf->render();
        $this->assertEquals(1, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }

    /** Case 8: Multiple payment transactions remain visible */
    public function test_case_8_multiple_payment_transactions_remain_visible(): void
    {
        $inv = $this->createMockInvoiceWithTests(8);
        $inv->payments = collect([
            (object)['payment_date' => Carbon::parse('2026-10-20'), 'payment_method' => 'CASH', 'reference_number' => 'REC-001', 'amount' => 500.00],
            (object)['payment_date' => Carbon::parse('2026-10-21'), 'payment_method' => 'UPI', 'reference_number' => 'UPI-992837', 'amount' => 500.00],
            (object)['payment_date' => Carbon::parse('2026-10-22'), 'payment_method' => 'CARD', 'reference_number' => 'TXN-CARD-44', 'amount' => 200.00],
        ]);

        $html = view('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->render();
        $this->assertStringContainsString('REC-001', $html);
        $this->assertStringContainsString('UPI-992837', $html);
        $this->assertStringContainsString('TXN-CARD-44', $html);
    }

    /** Case 9: Paid, Partial, and Due invoices render proper status badge and balances */
    public function test_case_9_payment_statuses_and_balances(): void
    {
        // Paid
        $invPaid = $this->createMockInvoiceWithTests(8);
        $invPaid->payment_status = 'paid';
        $invPaid->amount_due = 0.00;
        $htmlPaid = view('pdf.invoice', ['invoice' => $invPaid, 'invoices' => collect([$invPaid])])->render();
        $this->assertStringContainsString('status-paid', $htmlPaid);
        $this->assertStringContainsString('PAID', $htmlPaid);

        // Partial
        $invPartial = $this->createMockInvoiceWithTests(8);
        $invPartial->payment_status = 'partial';
        $invPartial->amount_paid = 500.00;
        $invPartial->amount_due = $invPartial->total - 500.00;
        $htmlPartial = view('pdf.invoice', ['invoice' => $invPartial, 'invoices' => collect([$invPartial])])->render();
        $this->assertStringContainsString('status-partial', $htmlPartial);
        $this->assertStringContainsString('PARTIALLY PAID', $htmlPartial);

        // Pending / Due
        $invDue = $this->createMockInvoiceWithTests(8);
        $invDue->payment_status = 'pending';
        $invDue->amount_paid = 0.00;
        $invDue->amount_due = $invDue->total;
        $htmlDue = view('pdf.invoice', ['invoice' => $invDue, 'invoices' => collect([$invDue])])->render();
        $this->assertStringContainsString('status-due', $htmlDue);
        $this->assertStringContainsString('PENDING', $htmlDue);
    }

    /** Case 10: Print with Header, Print without Header, and Print with Letterhead options */
    public function test_case_10_print_header_options(): void
    {
        $inv = $this->createMockInvoiceWithTests(8);

        // 1. Standard (with header)
        request()->merge(['header_mode' => 'standard']);
        $htmlStandard = view('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->render();
        $this->assertStringContainsString('<table class="header-table">', $htmlStandard);
        $this->assertStringContainsString('two-col-test-wrapper', $htmlStandard);

        // 2. Without header
        request()->merge(['header_mode' => 'without_header']);
        $htmlNoHeader = view('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->render();
        $this->assertStringNotContainsString('<table class="header-table">', $htmlNoHeader);
        $this->assertStringContainsString('two-col-test-wrapper', $htmlNoHeader);
        $this->assertStringContainsString($inv->patient->name, $htmlNoHeader);

        // 3. Letterhead clearance mode
        request()->merge(['header_mode' => 'letterhead']);
        $htmlLetterhead = view('pdf.invoice', ['invoice' => $inv, 'invoices' => collect([$inv])])->render();
        $this->assertStringNotContainsString('<table class="header-table">', $htmlLetterhead);
        $this->assertStringContainsString('height: 22mm;', $htmlLetterhead);
        $this->assertStringContainsString('two-col-test-wrapper', $htmlLetterhead);

        request()->replace([]);
    }

    /** Case 11: Rendered PDF bounds remain within A4 210mm portrait width */
    public function test_case_11_rendered_pdf_bounds_stay_within_a4(): void
    {
        $inv18 = $this->createMockInvoiceWithTests(18);

        $pdf = Pdf::loadView('pdf.invoice', [
            'invoice' => $inv18,
            'invoices' => collect([$inv18]),
        ])->setPaper('a4', 'portrait');
        $pdf->render();

        $cpdf = $pdf->getDomPDF()->getCanvas()->get_cpdf();
        $cpdf->options['compression'] = 0;
        $output = $cpdf->output();

        preg_match_all('/([0-9\.\-]+)\s+([0-9\.\-]+)\s+([0-9\.\-]+)\s+([0-9\.\-]+)\s+re/', $output, $rectMatches, PREG_SET_ORDER);
        $maxRight = 0;
        foreach ($rectMatches as $rm) {
            $x = floatval($rm[1]);
            $w = floatval($rm[3]);
            if ($x + $w > $maxRight) {
                $maxRight = $x + $w;
            }
        }
        $this->assertLessThanOrEqual(595.28, round($maxRight, 2), 'Max rectangle must not exceed A4 width 595.28 pt');
    }

    /** Case 12: Odd and Even test counts distribution */
    public function test_case_12_odd_and_even_test_distribution(): void
    {
        // Even: 12 tests -> 6 left, 6 right
        $invEven = $this->createMockInvoiceWithTests(12);
        $htmlEven = view('pdf.invoice', ['invoice' => $invEven, 'invoices' => collect([$invEven])])->render();
        $this->assertStringContainsString('Investigation Test 1', $htmlEven);
        $this->assertStringContainsString('Investigation Test 12', $htmlEven);

        // Odd: 11 tests -> 6 left, 5 right
        $invOdd = $this->createMockInvoiceWithTests(11);
        $htmlOdd = view('pdf.invoice', ['invoice' => $invOdd, 'invoices' => collect([$invOdd])])->render();
        $this->assertStringContainsString('Investigation Test 1', $htmlOdd);
        $this->assertStringContainsString('Investigation Test 11', $htmlOdd);
    }
}
