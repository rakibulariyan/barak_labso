<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Invoice;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceA4HalvesPrintTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Gate::before(fn ($user, $ability) => true);
    }

    protected function getTestInvoices(): array
    {
        $inv1 = Invoice::with(['patient', 'labOrder.orderTests.test', 'items', 'payments'])->first();
        if (!$inv1) {
            $this->markTestSkipped('No invoice available in database for testing.');
        }

        $inv2 = clone $inv1;
        $inv2->id = 88888;
        $inv2->invoice_number = 'INV-2026-MOCK-02';
        $p2 = clone $inv1->patient;
        $p2->name = 'Mock Patient Two';
        $p2->patient_id = 'PAT-MOCK-02';
        $inv2->patient = $p2;

        $inv3 = clone $inv1;
        $inv3->id = 77777;
        $inv3->invoice_number = 'INV-2026-MOCK-03';
        $p3 = clone $inv1->patient;
        $p3->name = 'Mock Patient Three';
        $p3->patient_id = 'PAT-MOCK-03';
        $inv3->patient = $p3;

        return [$inv1, $inv2, $inv3];
    }

    public function test_single_patient_invoice_prints_on_a4_occupying_one_half_without_overflow(): void
    {
        [$inv1] = $this->getTestInvoices();

        $pdf = Pdf::loadView('pdf.invoice', [
            'invoice' => $inv1,
            'invoices' => collect([$inv1]),
        ])->setPaper('a4', 'portrait');

        $pdf->render();
        $pageCount = $pdf->getDomPDF()->getCanvas()->get_page_count();

        $this->assertEquals(1, $pageCount, 'Single invoice must fit on exactly 1 page of A4 paper.');

        $html = view('pdf.invoice', [
            'invoice' => $inv1,
            'invoices' => collect([$inv1]),
        ])->render();

        $this->assertStringContainsString('CUT ALONG DOTTED LINE', $html);
        $this->assertStringContainsString('top-half', $html);
        $this->assertStringContainsString('bottom-half', $html);
    }

    public function test_two_different_patient_invoices_fit_vertically_on_one_a4_sheet(): void
    {
        [$inv1, $inv2] = $this->getTestInvoices();

        $pdf = Pdf::loadView('pdf.invoice', [
            'invoice' => $inv1,
            'invoices' => collect([$inv1, $inv2]),
        ])->setPaper('a4', 'portrait');

        $pdf->render();
        $pageCount = $pdf->getDomPDF()->getCanvas()->get_page_count();

        $this->assertEquals(1, $pageCount, 'Two invoices must fit on exactly 1 A4 portrait sheet without spilling to page 2.');

        $html = view('pdf.invoice', [
            'invoice' => $inv1,
            'invoices' => collect([$inv1, $inv2]),
        ])->render();

        $this->assertStringContainsString($inv1->invoice_number, $html);
        $this->assertStringContainsString($inv2->invoice_number, $html);
        $this->assertStringContainsString($inv1->patient->name, $html);
        $this->assertStringContainsString($inv2->patient->name, $html);
        $this->assertStringContainsString('CUT ALONG DOTTED LINE', $html);
    }

    public function test_three_invoices_span_exactly_two_a4_sheets_in_pairs(): void
    {
        [$inv1, $inv2, $inv3] = $this->getTestInvoices();

        $pdf = Pdf::loadView('pdf.invoice', [
            'invoice' => $inv1,
            'invoices' => collect([$inv1, $inv2, $inv3]),
        ])->setPaper('a4', 'portrait');

        $pdf->render();
        $pageCount = $pdf->getDomPDF()->getCanvas()->get_page_count();

        $this->assertEquals(2, $pageCount, 'Three invoices must span exactly 2 A4 sheets.');
    }

    public function test_single_lab_copy_occupies_top_half_on_a4_sheet(): void
    {
        [$inv1] = $this->getTestInvoices();

        $pdf = Pdf::loadView('pdf.lab_copy', [
            'invoice' => $inv1,
            'invoices' => collect([$inv1]),
        ])->setPaper('a4', 'portrait');

        $pdf->render();
        $pageCount = $pdf->getDomPDF()->getCanvas()->get_page_count();

        $this->assertEquals(1, $pageCount, 'Single lab copy must fit on exactly 1 A4 sheet without overflow.');

        $html = view('pdf.lab_copy', [
            'invoice' => $inv1,
            'invoices' => collect([$inv1]),
        ])->render();

        $this->assertStringContainsString('CUT ALONG DOTTED LINE', $html);
        $this->assertStringContainsString('top-half', $html);
    }

    public function test_two_lab_copies_fit_on_one_a4_sheet(): void
    {
        [$inv1, $inv2] = $this->getTestInvoices();

        $pdf = Pdf::loadView('pdf.lab_copy', [
            'invoice' => $inv1,
            'invoices' => collect([$inv1, $inv2]),
        ])->setPaper('a4', 'portrait');

        $pdf->render();
        $pageCount = $pdf->getDomPDF()->getCanvas()->get_page_count();

        $this->assertEquals(1, $pageCount, 'Two lab copies must fit on exactly 1 A4 sheet without spilling to page 2.');
    }

    public function test_controller_endpoints_stream_a4_portrait_invoices_and_lab_copies(): void
    {
        [$inv1] = $this->getTestInvoices();
        $user = User::first();
        if (!$user) {
            $user = User::factory()->create();
        }

        $responseInvoice = $this->actingAs($user)->get(route('invoices.patientcopy', $inv1->id));
        $responseInvoice->assertStatus(200);
        $responseInvoice->assertHeader('content-type', 'application/pdf');

        $responseLab = $this->actingAs($user)->get(route('invoices.labcopy', $inv1->id));
        $responseLab->assertStatus(200);
        $responseLab->assertHeader('content-type', 'application/pdf');
    }

    public function test_rendered_pdf_does_not_overflow_a4_page_width_horizontally(): void
    {
        [$inv1, $inv2] = $this->getTestInvoices();

        // 1. Check Invoice PDF bounds
        $pdfInvoice = Pdf::loadView('pdf.invoice', [
            'invoice' => $inv1,
            'invoices' => collect([$inv1, $inv2]),
        ])->setPaper('a4', 'portrait');
        $pdfInvoice->render();

        $cpdfInv = $pdfInvoice->getDomPDF()->getCanvas()->get_cpdf();
        $cpdfInv->options['compression'] = 0;
        $outputInv = $cpdfInv->output();

        preg_match_all('/([0-9\.\-]+)\s+([0-9\.\-]+)\s+([0-9\.\-]+)\s+([0-9\.\-]+)\s+re/', $outputInv, $rectMatches, PREG_SET_ORDER);
        $maxRight = 0;
        foreach ($rectMatches as $rm) {
            $x = floatval($rm[1]);
            $w = floatval($rm[3]);
            if ($x + $w > $maxRight) {
                $maxRight = $x + $w;
            }
        }
        $this->assertLessThanOrEqual(595.28, round($maxRight, 2), 'Invoice rendered rectangles must not exceed 210mm (595.28 pt) page width.');

        // 2. Check Lab Copy PDF bounds
        $pdfLab = Pdf::loadView('pdf.lab_copy', [
            'invoice' => $inv1,
            'invoices' => collect([$inv1, $inv2]),
        ])->setPaper('a4', 'portrait');
        $pdfLab->render();

        $cpdfLab = $pdfLab->getDomPDF()->getCanvas()->get_cpdf();
        $cpdfLab->options['compression'] = 0;
        $outputLab = $cpdfLab->output();

        preg_match_all('/([0-9\.\-]+)\s+([0-9\.\-]+)\s+([0-9\.\-]+)\s+([0-9\.\-]+)\s+re/', $outputLab, $rectMatchesLab, PREG_SET_ORDER);
        $maxRightLab = 0;
        foreach ($rectMatchesLab as $rm) {
            $x = floatval($rm[1]);
            $w = floatval($rm[3]);
            if ($x + $w > $maxRightLab) {
                $maxRightLab = $x + $w;
            }
        }
        $this->assertLessThanOrEqual(595.28, round($maxRightLab, 2), 'Lab copy rendered rectangles must not exceed 210mm (595.28 pt) page width.');
    }
}
