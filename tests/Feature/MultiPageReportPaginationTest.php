<?php

namespace Tests\Feature;

use Tests\TestCase;
use Dompdf\Dompdf;
use Dompdf\Options;
use App\Models\Setting;
use App\Models\User;
use App\Http\Controllers\SettingController;

class MultiPageReportPaginationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('report_show_signature', '1');
        Setting::set('report_signature_enabled', '1');
    }
    /**
     * Helper to parse and extract text for each page from DomPDF binary output
     */
    protected function extractPageStreams(string $pdfBinary): array
    {
        $pages = [];
        preg_match_all('/(\d+)\s+0\s+obj\s*<<\s*\/Type\s*\/Page\b(.*?)\bendobj/s', $pdfBinary, $pageObjs, PREG_SET_ORDER);

        foreach ($pageObjs as $p) {
            preg_match('/\/Contents\s+(\d+)\s+0\s+R/', $p[2], $cMatch);
            $contentObjId = $cMatch[1] ?? null;
            if (!$contentObjId) {
                continue;
            }

            $objStart = strpos($pdfBinary, $contentObjId . " 0 obj");
            $objEnd = strpos($pdfBinary, "endobj", $objStart);
            $chunk = substr($pdfBinary, $objStart, $objEnd - $objStart + 6);

            $sPos = strpos($chunk, "stream\r\n");
            $offset = 8;
            if ($sPos === false) {
                $sPos = strpos($chunk, "stream\n");
                $offset = 7;
            }
            $ePos = strpos($chunk, "endstream");
            $data = substr($chunk, $sPos + $offset, $ePos - ($sPos + $offset));
            $decomp = @gzuncompress($data);

            $pages[] = $decomp !== false ? $decomp : $data;
        }

        return $pages;
    }

    /**
     * Helper to render PDF binary for given mock clinical order and header style
     */
    protected function renderPdf($order, string $headerStyle): array
    {
        $html = view('pdf.report', [
            'order' => $order,
            'version' => 1,
            'pathologist' => null,
            'comment' => 'Clinical Pathology Remarks: All test results verified and authenticated.',
            'headerStyle' => $headerStyle,
        ])->render();

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $dompdf = new Dompdf($options);
        $dompdf->setPaper('a4', 'portrait');
        $dompdf->loadHtml($html);
        $dompdf->render();

        $output = $dompdf->output();
        $pageCount = $dompdf->getCanvas()->get_page_count();
        $pageStreams = $this->extractPageStreams($output);

        return [
            'pageCount' => $pageCount,
            'pageStreams' => $pageStreams,
            'binary' => $output,
        ];
    }

    /**
     * Build mock order with enough profile tests to span at least 4 pages
     */
    protected function buildMultiPageMockOrder()
    {
        $controller = new SettingController();
        $mock = $controller->getSampleReportData();

        $baseOt1 = $mock->orderTests[0]; // CBC
        $baseOt2 = $mock->orderTests[1]; // LFT
        $baseOt3 = $mock->orderTests[2]; // FBS

        $tests = [];
        for ($i = 1; $i <= 4; $i++) {
            $c1 = clone $baseOt1;
            $c1Test = clone $baseOt1->test;
            $c1Test->test_name = "COMPLETE BLOOD COUNT (PROFILE " . $i . ")";
            $c1->test = $c1Test;
            $tests[] = $c1;

            $c2 = clone $baseOt2;
            $c2Test = clone $baseOt2->test;
            $c2Test->test_name = "LIVER FUNCTION TEST (PROFILE " . $i . ")";
            $c2->test = $c2Test;
            $tests[] = $c2;
        }
        $tests[] = clone $baseOt3;
        $mock->orderTests = collect($tests);

        return $mock;
    }

    public function test_multipage_report_repeats_patient_information_on_every_page_in_letterhead_mode(): void
    {
        $order = $this->buildMultiPageMockOrder();
        $result = $this->renderPdf($order, 'letterhead');

        $this->assertGreaterThanOrEqual(4, $result['pageCount'], 'Report must span at least 4 pages.');
        $this->assertCount($result['pageCount'], $result['pageStreams']);

        $labNameUpper = strtoupper(Setting::get('lab_name', 'Barak Pathology Lab'));

        foreach ($result['pageStreams'] as $pageIndex => $streamText) {
            $pageNum = $pageIndex + 1;
            // Every page must have patient name, order number, and patient ID
            $this->assertStringContainsString('Jane Doe', $streamText, "Page {$pageNum} is missing patient name.");
            $this->assertStringContainsString('BLS/CALIB/SAMPLE-01', $streamText, "Page {$pageNum} is missing Test Request ID.");
            $this->assertStringContainsString('PAT-SAMPLE-001', $streamText, "Page {$pageNum} is missing Patient ID.");

            // Letterhead mode must NOT duplicate software lab branding
            $this->assertStringNotContainsString($labNameUpper, $streamText, "Page {$pageNum} must not print software lab branding in letterhead clearance mode.");

            // Legal footer disclaimer appears on every page
            $this->assertStringContainsString('Computer Generated', $streamText, "Page {$pageNum} is missing legal footer disclaimer.");

            // End of report marker and signature only on final page
            if ($pageNum < $result['pageCount']) {
                $this->assertStringNotContainsString('*** END OF REPORT ***', $streamText, "Page {$pageNum} must not have END OF REPORT.");
                $this->assertStringNotContainsString('Dr. R. K. Sharma', $streamText, "Page {$pageNum} must not have doctor signature.");
            } else {
                $this->assertStringContainsString('*** END OF REPORT ***', $streamText, "Final page must have END OF REPORT.");
                $this->assertStringContainsString('Dr. R. K. Sharma', $streamText, "Final page must have doctor signature.");
            }
        }
    }

    public function test_multipage_report_renders_software_header_and_repeats_patient_info_in_standard_mode(): void
    {
        $order = $this->buildMultiPageMockOrder();
        $result = $this->renderPdf($order, 'standard');

        $this->assertGreaterThanOrEqual(4, $result['pageCount']);
        $labNameUpper = strtoupper(Setting::get('lab_name', 'Barak Pathology Lab'));

        foreach ($result['pageStreams'] as $pageIndex => $streamText) {
            $pageNum = $pageIndex + 1;
            $this->assertStringContainsString('Jane Doe', $streamText, "Page {$pageNum} must have patient name.");
            $this->assertStringContainsString('BLS/CALIB/SAMPLE-01', $streamText, "Page {$pageNum} must have Test Request ID.");
            $this->assertStringContainsString('PAT-SAMPLE-001', $streamText, "Page {$pageNum} must have Patient ID.");
            $this->assertStringContainsString($labNameUpper, $streamText, "Page {$pageNum} must include lab branding in standard mode.");
            $this->assertStringContainsString('Computer Generated', $streamText, "Page {$pageNum} must include legal footer in standard mode.");
        }
    }

    public function test_multipage_report_renders_without_header_in_none_mode(): void
    {
        $order = $this->buildMultiPageMockOrder();
        $result = $this->renderPdf($order, 'none');

        $this->assertGreaterThanOrEqual(4, $result['pageCount']);
        $labNameUpper = strtoupper(Setting::get('lab_name', 'Barak Pathology Lab'));

        foreach ($result['pageStreams'] as $pageIndex => $streamText) {
            $pageNum = $pageIndex + 1;
            $this->assertStringContainsString('Jane Doe', $streamText, "Page {$pageNum} must have patient name.");
            $this->assertStringContainsString('BLS/CALIB/SAMPLE-01', $streamText, "Page {$pageNum} must have Test Request ID.");
            $this->assertStringNotContainsString($labNameUpper, $streamText, "Page {$pageNum} must not include lab branding in none mode.");
        }
    }

    public function test_single_page_report_does_not_duplicate_patient_info(): void
    {
        $controller = new SettingController();
        $order = $controller->getSampleReportData();
        $order->orderTests = collect([$order->orderTests[2]]); // single FBS test

        $result = $this->renderPdf($order, 'standard');

        $this->assertEquals(1, $result['pageCount'], 'Single test report should be exactly 1 page.');
        $stream = $result['pageStreams'][0];

        // Ensure patient info occurs exactly once
        $this->assertEquals(1, substr_count($stream, 'Jane Doe'));
        $this->assertEquals(1, substr_count($stream, 'BLS/CALIB/SAMPLE-01'));
        $this->assertEquals(1, substr_count($stream, '*** END OF REPORT ***'));
    }
}
