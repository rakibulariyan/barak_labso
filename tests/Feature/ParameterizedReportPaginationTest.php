<?php

namespace Tests\Feature;

use App\Models\LabOrder;
use App\Models\MatrixColumn;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Report;
use App\Models\Result;
use App\Models\Role;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\TestParameter;
use App\Models\User;
use App\Services\ReportRenderingService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ParameterizedReportPaginationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $pathologist;
    protected Patient $patient;
    protected TestDepartment $deptBio;
    protected TestDepartment $deptHem;
    protected TestDepartment $deptPath;
    protected TestDepartment $deptSer;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['slug' => 'pathologist'], ['name' => 'Pathologist', 'is_active' => true]);
        $permView = Permission::firstOrCreate(['slug' => 'reports.view'], ['name' => 'View Reports', 'module' => 'Reports']);
        $role->permissions()->syncWithoutDetaching([$permView->id]);

        $this->pathologist = User::factory()->create(['status' => 'active', 'name' => 'Dr. Test Pathologist']);
        $this->pathologist->roles()->sync([$role->id]);

        $this->patient = Patient::create([
            'patient_id' => 'PAT-PG-' . uniqid(),
            'name' => 'Pagination Test Patient',
            'gender' => 'male',
            'age' => 35,
            'registered_by' => $this->pathologist->id,
        ]);

        $this->deptBio = TestDepartment::firstOrCreate(['code' => 'BIO'], ['name' => 'Biochemistry', 'is_active' => true]);
        $this->deptHem = TestDepartment::firstOrCreate(['code' => 'HEM'], ['name' => 'Hematology', 'is_active' => true]);
        $this->deptPath = TestDepartment::firstOrCreate(['code' => 'PAT'], ['name' => 'Clinical Pathology', 'is_active' => true]);
        $this->deptSer = TestDepartment::firstOrCreate(['code' => 'SER'], ['name' => 'Serology', 'is_active' => true]);
    }

    protected function extractPageStreams(string $pdfBinary): array
    {
        $pages = [];
        $chunks = explode('/Type /Page', $pdfBinary);
        array_shift($chunks);

        foreach ($chunks as $chunk) {
            if (strpos($chunk, '/Count ') !== false) {
                continue;
            }
            $sPos = strpos($chunk, "stream\r\n");
            $offset = 8;
            if ($sPos === false) {
                $sPos = strpos($chunk, "stream\n");
                $offset = 7;
            }
            if ($sPos === false) {
                continue;
            }
            $ePos = strpos($chunk, "endstream");
            $data = substr($chunk, $sPos + $offset, $ePos - ($sPos + $offset));
            $decomp = @gzuncompress($data);
            $pages[] = str_replace("\x00", '', $decomp !== false ? $decomp : $data);
        }

        return $pages;
    }

    protected function renderOrderPdf(LabOrder $order): array
    {
        $report = Report::create([
            'lab_order_id' => $order->id,
            'version' => 1,
            'status' => 'released',
            'verified_by' => $this->pathologist->id,
            'verified_at' => now(),
            'released_by' => $this->pathologist->id,
            'released_at' => now(),
        ]);

        $eligible = ReportRenderingService::getEligibleOrderTests($order);
        $order->load([
            'patient',
            'referralPartner',
            'secondaryReferralPartner',
            'collectionCentre',
        ]);
        $order->setRelation('orderTests', $eligible);

        $html = view('pdf.report', [
            'order' => $order,
            'report' => $report,
            'version' => 1,
            'pathologist' => $this->pathologist,
            'comment' => null,
            'headerStyle' => 'standard',
        ])->render();

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $dompdf = new Dompdf($options);
        $dompdf->setPaper('a4', 'portrait');
        $dompdf->loadHtml($html);
        $dompdf->render();

        $binary = $dompdf->output();
        $pageCount = $dompdf->getCanvas()->get_page_count();
        $pageStreams = $this->extractPageStreams($binary);

        return [
            'pageCount' => $pageCount,
            'pageStreams' => $pageStreams,
            'html' => $html,
        ];
    }

    protected function createProfileTest(string $name, string $code, TestDepartment $dept, array $paramNames): array
    {
        $test = Test::create([
            'test_department_id' => $dept->id,
            'test_code' => $code . '_' . uniqid(),
            'test_name' => $name,
            'test_type' => 'profile',
            'report_type' => 'standard',
            'price' => 500,
            'is_active' => true,
        ]);

        $params = [];
        foreach ($paramNames as $idx => $pName) {
            $params[] = TestParameter::create([
                'test_id' => $test->id,
                'parameter_name' => $pName,
                'result_type' => 'numeric',
                'unit' => 'mg/dL',
                'sort_order' => $idx + 1,
                'is_active' => true,
            ]);
        }

        return ['test' => $test, 'params' => $params];
    }

    protected function attachProfileToOrder(LabOrder $order, array $testBundle): void
    {
        $ot = OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $testBundle['test']->id,
            'price' => 500,
            'status' => 'completed',
            'result_status' => 'verified',
        ]);

        foreach ($testBundle['params'] as $idx => $param) {
            Result::create([
                'order_test_id' => $ot->id,
                'test_parameter_id' => $param->id,
                'value' => (string)(10 + $idx),
                'unit' => $param->unit,
                'flag' => 'normal',
                'normal_range' => '5–50',
            ]);
        }
    }

    protected function createMatrixWidalTest(): array
    {
        $test = Test::create([
            'test_department_id' => $this->deptSer->id,
            'test_code' => 'WIDAL_' . uniqid(),
            'test_name' => 'Widal Test',
            'test_type' => 'profile',
            'report_type' => 'matrix',
            'price' => 300,
            'is_active' => true,
        ]);

        $cols = [
            MatrixColumn::create(['test_id' => $test->id, 'header_name' => '1:20', 'display_order' => 1]),
            MatrixColumn::create(['test_id' => $test->id, 'header_name' => '1:40', 'display_order' => 2]),
            MatrixColumn::create(['test_id' => $test->id, 'header_name' => '1:80', 'display_order' => 3]),
            MatrixColumn::create(['test_id' => $test->id, 'header_name' => '1:160', 'display_order' => 4]),
        ];

        $params = [];
        foreach (['S. typhi O', 'S. typhi H', 'S. paratyphi AH', 'S. paratyphi BH'] as $idx => $name) {
            $params[] = TestParameter::create([
                'test_id' => $test->id,
                'parameter_name' => $name,
                'result_type' => 'text',
                'sort_order' => $idx + 1,
                'is_active' => true,
            ]);
        }

        return ['test' => $test, 'cols' => $cols, 'params' => $params];
    }

    protected function attachMatrixToOrder(LabOrder $order, array $widalBundle): void
    {
        $ot = OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $widalBundle['test']->id,
            'price' => 300,
            'status' => 'completed',
            'result_status' => 'verified',
        ]);

        foreach ($widalBundle['params'] as $param) {
            foreach ($widalBundle['cols'] as $cIdx => $col) {
                Result::create([
                    'order_test_id' => $ot->id,
                    'test_parameter_id' => $param->id,
                    'matrix_column_id' => $col->id,
                    'value' => $cIdx < 2 ? '+' : '-',
                    'flag' => 'normal',
                ]);
            }
        }
    }

    /**
     * Assert that every parameter of a test appears on the exact same page as the test heading.
     */
    protected function assertTestNotSplitAcrossPages(array $pageStreams, string $headingFragment, array $paramNames): void
    {
        $foundOnPage = null;
        foreach ($pageStreams as $idx => $stream) {
            if (stripos($stream, $headingFragment) !== false) {
                $foundOnPage = $idx;
                break;
            }
        }

        $this->assertNotNull($foundOnPage, "Test heading '{$headingFragment}' was not found on any page.");

        foreach ($paramNames as $pName) {
            $this->assertStringContainsString(
                $pName,
                $pageStreams[$foundOnPage],
                "Parameter '{$pName}' of '{$headingFragment}' was split off page " . ($foundOnPage + 1)
            );
        }
    }

    public function test_urine_re_only_fits_complete_on_one_page(): void
    {
        $order = LabOrder::create([
            'order_number' => 'ORD-URINE-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'released',
            'total_amount' => 500,
            'net_amount' => 500,
            'created_by' => $this->pathologist->id,
        ]);

        $urineParams = [
            'Urine Colour', 'Urine Appearance', 'Urine pH', 'Specific Gravity',
            'Urine Protein', 'Urine Glucose', 'Urine Ketones', 'Urine Bilirubin',
            'Urobilinogen', 'Nitrite', 'Pus Cells', 'RBCs', 'Epithelial Cells',
            'Casts', 'Crystals', 'Bacteria',
        ];
        $urine = $this->createProfileTest('Urine R/E', 'URE', $this->deptPath, $urineParams);
        $this->attachProfileToOrder($order, $urine);

        $pdf = $this->renderOrderPdf($order);

        $this->assertEquals(1, $pdf['pageCount'], 'Urine R/E only should fit completely on 1 page.');
        $this->assertTestNotSplitAcrossPages($pdf['pageStreams'], 'Urine R/E', $urineParams);
    }

    public function test_cbc_urine_re_and_widal_are_never_split_across_pages(): void
    {
        $order = LabOrder::create([
            'order_number' => 'ORD-COMBO-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'released',
            'total_amount' => 1300,
            'net_amount' => 1300,
            'created_by' => $this->pathologist->id,
        ]);

        $cbcParams = [
            'Hemoglobin', 'RBC Count', 'WBC Count', 'Platelet Count', 'Hematocrit',
            'MCV', 'MCH', 'MCHC', 'Neutrophils', 'Lymphocytes', 'Monocytes', 'Eosinophils',
        ];
        $urineParams = [
            'Urine Colour', 'Urine Appearance', 'Urine pH', 'Specific Gravity',
            'Urine Protein', 'Urine Glucose', 'Pus Cells', 'RBCs', 'Epithelial Cells',
            'Casts', 'Crystals', 'Bacteria',
        ];

        $cbc = $this->createProfileTest('Complete Blood Count', 'CBC', $this->deptHem, $cbcParams);
        $urine = $this->createProfileTest('Urine R/E', 'URE', $this->deptPath, $urineParams);
        $widal = $this->createMatrixWidalTest();

        $this->attachProfileToOrder($order, $cbc);
        $this->attachProfileToOrder($order, $urine);
        $this->attachMatrixToOrder($order, $widal);

        $pdf = $this->renderOrderPdf($order);

        $this->assertGreaterThanOrEqual(2, $pdf['pageCount']);
        $this->assertTestNotSplitAcrossPages($pdf['pageStreams'], 'Complete Blood Count', $cbcParams);
        $this->assertTestNotSplitAcrossPages($pdf['pageStreams'], 'Urine R/E', $urineParams);
        $this->assertTestNotSplitAcrossPages($pdf['pageStreams'], 'Widal Test', ['S. typhi O', 'S. typhi H', 'S. paratyphi AH', 'S. paratyphi BH']);

        // Every page must preserve patient header & order number
        foreach ($pdf['pageStreams'] as $idx => $stream) {
            $this->assertStringContainsString('Pagination Test Patient', $stream, 'Missing patient name on page ' . ($idx + 1));
            $this->assertStringContainsString($order->order_number, $stream, 'Missing order number on page ' . ($idx + 1));
        }
    }

    public function test_six_parameterized_tests_produce_one_consolidated_pdf_with_no_split_tests(): void
    {
        $order = LabOrder::create([
            'order_number' => 'ORD-SIX-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'released',
            'total_amount' => 3000,
            'net_amount' => 3000,
            'created_by' => $this->pathologist->id,
        ]);

        $bundles = [
            ['LFT', ['Total Bilirubin', 'Direct Bilirubin', 'Indirect Bilirubin', 'SGOT', 'SGPT', 'ALP', 'Total Protein', 'Albumin', 'Globulin']],
            ['KFT', ['Blood Urea', 'Serum Creatinine', 'Uric Acid', 'Sodium', 'Potassium', 'Chloride', 'Calcium']],
            ['Lipid Profile', ['Total Cholesterol', 'Triglycerides', 'HDL Cholesterol', 'LDL Cholesterol', 'VLDL Cholesterol']],
            ['CBC', ['Hemoglobin', 'RBC Count', 'WBC Count', 'Platelet Count', 'Hematocrit', 'MCV', 'MCH', 'MCHC']],
            ['Thyroid Profile', ['TSH', 'Free T3', 'Free T4', 'Total T3', 'Total T4']],
            ['Urine R/E', ['Urine Colour', 'Urine Appearance', 'Urine pH', 'Specific Gravity', 'Urine Protein', 'Urine Glucose', 'Pus Cells', 'RBCs']],
        ];

        foreach ($bundles as $i => [$name, $params]) {
            $b = $this->createProfileTest($name, 'T' . $i, $this->deptBio, $params);
            $this->attachProfileToOrder($order, $b);
        }

        $pdf = $this->renderOrderPdf($order);

        $this->assertGreaterThanOrEqual(2, $pdf['pageCount']);
        foreach ($bundles as [$name, $params]) {
            $this->assertTestNotSplitAcrossPages($pdf['pageStreams'], $name, $params);
        }
    }

    public function test_oversized_parameterized_test_gets_dedicated_pages_without_mixing_next_test(): void
    {
        $order = LabOrder::create([
            'order_number' => 'ORD-LONG-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'released',
            'total_amount' => 1000,
            'net_amount' => 1000,
            'created_by' => $this->pathologist->id,
        ]);

        $longParams = [];
        for ($i = 1; $i <= 38; $i++) {
            $longParams[] = "Extended Panel Parameter {$i}";
        }
        $longTest = $this->createProfileTest('Comprehensive Metabolic Panel', 'CMP', $this->deptBio, $longParams);
        $shortTest = $this->createProfileTest('Electrolytes Panel', 'ELEC', $this->deptBio, ['Sodium Elec', 'Potassium Elec', 'Chloride Elec']);

        $this->attachProfileToOrder($order, $longTest);
        $this->attachProfileToOrder($order, $shortTest);

        $pdf = $this->renderOrderPdf($order);

        $this->assertGreaterThanOrEqual(2, $pdf['pageCount']);

        // Find the last page containing Extended Panel Parameter 38
        $lastLongPage = null;
        foreach ($pdf['pageStreams'] as $idx => $stream) {
            if (strpos($stream, 'Extended Panel Parameter 38') !== false) {
                $lastLongPage = $idx;
            }
        }
        $this->assertNotNull($lastLongPage);

        // Electrolytes Panel must NOT appear on the continuation page of the oversized test
        $this->assertStringNotContainsString(
            'Electrolytes Panel',
            $pdf['pageStreams'][$lastLongPage],
            'Following test must not mix into continuation page of oversized test.'
        );
        $this->assertTestNotSplitAcrossPages($pdf['pageStreams'], 'Electrolytes Panel', ['Sodium Elec', 'Potassium Elec', 'Chloride Elec']);
    }
}
