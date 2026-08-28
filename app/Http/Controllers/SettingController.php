<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;

class SettingController extends Controller
{
    public function index()
    {
        $this->authorize('settings.view');
        return view('settings.index');
    }

    public function update(Request $request)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'site_title' => 'required|string|max:255',
            'lab_name' => 'required|string|max:255',
            'lab_phone' => 'required|string|max:30',
            'lab_email' => 'required|email|max:255',
            'lab_address' => 'required|string|max:1000',
            'report_footer' => 'nullable|string|max:500',
            'currency_symbol' => 'required|string|max:10',
            'lab_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'lab_favicon' => 'nullable|file|mimes:ico,png,jpg,jpeg,svg|max:512',
            'report_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'report_watermark' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'print_paper_size' => 'required|in:A4,Letter,Legal,A5',
            'print_orientation' => 'required|in:portrait,landscape',
            'print_top_offset' => 'required|numeric|min:0|max:150',
            'print_bottom_offset' => 'required|numeric|min:0|max:150',
            'print_left_offset' => 'required|numeric|min:0|max:100',
            'print_right_offset' => 'required|numeric|min:0|max:100',
            'print_font_size' => 'required|numeric|min:6|max:30',
            'print_line_height' => 'required|numeric|min:0.5|max:3.0',
            'signatory_name' => 'nullable|string|max:255',
            'signatory_designation' => 'nullable|string|max:255',
            'signatory_signature_enabled' => 'nullable|in:0,1',
            'signatory_signature' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048|dimensions:max_width=3000,max_height=1500',
        ]);

        $keys = [
            'site_title', 'lab_name', 'lab_phone', 'lab_email', 'lab_address', 'report_footer', 'currency_symbol',
            'print_paper_size', 'print_orientation', 'print_top_offset', 'print_bottom_offset',
            'print_left_offset', 'print_right_offset', 'print_font_size', 'print_line_height',
            'signatory_name', 'signatory_designation'
        ];

        $oldValues = [];
        $newValues = [];

        foreach ($keys as $key) {
            $oldVal = Setting::get($key);
            $newVal = $request->input($key);
            if ($oldVal != $newVal) {
                $oldValues[$key] = $oldVal;
                $newValues[$key] = $newVal;
            }
            Setting::set($key, $newVal);
        }

        // Handle signature enabled boolean toggle
        $sigEnabled = $request->has('signatory_signature_enabled') ? '1' : '0';
        $oldSigEnabled = Setting::get('signatory_signature_enabled', '1');
        if ($oldSigEnabled != $sigEnabled) {
            $oldValues['signatory_signature_enabled'] = $oldSigEnabled;
            $newValues['signatory_signature_enabled'] = $sigEnabled;
        }
        Setting::set('signatory_signature_enabled', $sigEnabled);

        if ($request->hasFile('lab_logo')) {
            $oldLogo = Setting::get('lab_logo');
            $path = $request->file('lab_logo')->store('uploads/branding', 'public');
            Setting::set('lab_logo', $path);
            $oldValues['lab_logo'] = $oldLogo;
            $newValues['lab_logo'] = $path;
        }

        if ($request->hasFile('lab_favicon')) {
            $oldFavicon = Setting::get('lab_favicon');
            $path = $request->file('lab_favicon')->store('uploads/branding', 'public');
            Setting::set('lab_favicon', $path);
            $oldValues['lab_favicon'] = $oldFavicon;
            $newValues['lab_favicon'] = $path;
        }

        if ($request->hasFile('report_logo')) {
            $oldReportLogo = Setting::get('report_logo');
            $path = $request->file('report_logo')->store('uploads/branding', 'public');
            Setting::set('report_logo', $path);
            $oldValues['report_logo'] = $oldReportLogo;
            $newValues['report_logo'] = $path;
        }

        if ($request->hasFile('report_watermark')) {
            $oldWatermark = Setting::get('report_watermark');
            $path = $request->file('report_watermark')->store('uploads/branding', 'public');
            Setting::set('report_watermark', $path);
            $oldValues['report_watermark'] = $oldWatermark;
            $newValues['report_watermark'] = $path;
        }

        if ($request->hasFile('signatory_signature')) {
            $oldSig = Setting::get('signatory_signature');
            $path = $request->file('signatory_signature')->store('uploads/signatures', 'public');
            Setting::set('signatory_signature', $path);
            $oldValues['signatory_signature'] = $oldSig;
            $newValues['signatory_signature'] = $path;
        }

        // Record audit activity if changes occurred
        if (!empty($newValues)) {
            activity()
                ->causedBy(Auth::user())
                ->withProperties(['old' => $oldValues, 'new' => $newValues])
                ->log('Lab Configurations updated');
        }

        return redirect()->route('settings.index')->with('success', 'System configurations updated successfully.');
    }

    /**
     * Generate a sample Test Print report PDF using pure in-memory mock clinical data.
     * Never creates or modifies any database records.
     */
    public function testPrint(Request $request)
    {
        $this->authorize('settings.view');

        $sampleOrder = $this->getSampleReportData();

        $paperSize = strtolower($request->query('paper_size') ?: Setting::get('print_paper_size', 'A4'));
        $orientation = $request->query('orientation') ?: Setting::get('print_orientation', 'portrait');

        $pdf = Pdf::loadView('pdf.report', [
            'order' => $sampleOrder,
            'version' => 1,
            'pathologist' => Auth::user(),
            'comment' => 'Sample Calibration Report — Testing print margins, typography, and page layout packing.',
            'isTestPrint' => true,
        ])->setPaper($paperSize, $orientation);

        $disposition = $request->query('download') ? 'attachment' : 'inline';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="Sample_Calibration_Report.pdf"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    /**
     * Provide a live preview of the report layout based on form values or current settings.
     */
    public function previewReport(Request $request)
    {
        $this->authorize('settings.view');
        return $this->testPrint($request);
    }

    /**
     * Build an authentic, in-memory mock sample clinical order with complete test parameters.
     * Contains CBC Profile, LFT Profile, and FBS Standalone Single Test.
     * Absolutely zero database persistence.
     */
    public function getSampleReportData()
    {
        // Mock Patient
        $patient = new class {
            public $patient_id = 'PAT-SAMPLE-001';
            public $name = 'Jane Doe (Sample Calibration)';
            public $gender = 'female';
            public $age = 32;

            public function getAgeDisplayOn($date = null)
            {
                return '32 Y / Female';
            }
        };

        // Mock Collection Centre & Referral Partner
        $collectionCentre = (object)['name' => 'Main Diagnostic Lab'];
        $referralPartner = (object)['name' => 'Dr. A. K. Sharma, MD'];

        // Mock Departments
        $deptHematology = (object)['id' => 1, 'name' => 'HEMATOLOGY & CLINICAL PATHOLOGY'];
        $deptBiochemistry = (object)['id' => 2, 'name' => 'CLINICAL BIOCHEMISTRY'];

        // --- 1. PROFILE TEST: Complete Blood Count (CBC) ---
        $testCbc = (object)[
            'id' => 101,
            'name' => 'Complete Blood Count (CBC with ESR)',
            'test_name' => 'Complete Blood Count (CBC with ESR)',
            'method' => 'Automated Hematology Analyzer',
            'test_type' => 'profile',
            'report_type' => 'standard',
            'sample_type' => 'Whole Blood (EDTA)',
            'unit' => null,
            'testDepartment' => $deptHematology,
            'matrixColumns' => collect([]),
            'reportSections' => collect([
                (object)['id' => 1, 'name' => 'RED BLOOD CELLS (RBC) INDICES', 'display_order' => 1],
                (object)['id' => 2, 'name' => 'DIFFERENTIAL LEUCOCYTE COUNT', 'display_order' => 2],
            ]),
        ];

        $secRbc = (object)['id' => 1, 'name' => 'RED BLOOD CELLS (RBC) INDICES', 'display_order' => 1];
        $secWbc = (object)['id' => 2, 'name' => 'DIFFERENTIAL LEUCOCYTE COUNT', 'display_order' => 2];

        $cbcResults = collect([
            (object)[
                'parameter' => (object)[
                    'id' => 1, 'name' => 'Hemoglobin (Hb)', 'parameter_name' => 'Hemoglobin (Hb)',
                    'unit' => 'g/dL', 'test_type' => 'numeric', 'report_type' => 'standard',
                    'reportSection' => $secRbc, 'options' => null, 'display_style' => 'standard',
                    'sort_order' => 1
                ],
                'display_name' => 'Hemoglobin (Hb)',
                'value' => '13.2',
                'display_unit' => 'g/dL',
                'normal_range' => '12.0 - 15.0 g/dL',
                'display_section' => 'RED BLOOD CELLS (RBC) INDICES',
                'result_value' => '13.2',
                'numeric_value' => 13.2,
                'is_abnormal' => false,
                'matrixColumn' => null,
            ],
            (object)[
                'parameter' => (object)[
                    'id' => 2, 'name' => 'Total Leucocyte Count (TLC/WBC)', 'parameter_name' => 'Total Leucocyte Count (TLC/WBC)',
                    'unit' => '/cu.mm', 'test_type' => 'numeric', 'report_type' => 'standard',
                    'reportSection' => $secWbc, 'options' => null, 'display_style' => 'standard',
                    'sort_order' => 2
                ],
                'display_name' => 'Total Leucocyte Count (TLC/WBC)',
                'value' => '7,800',
                'display_unit' => '/cu.mm',
                'normal_range' => '4,000 - 11,000 /cu.mm',
                'display_section' => 'DIFFERENTIAL LEUCOCYTE COUNT',
                'result_value' => '7,800',
                'numeric_value' => 7800,
                'is_abnormal' => false,
                'matrixColumn' => null,
            ],
            (object)[
                'parameter' => (object)[
                    'id' => 3, 'name' => 'Neutrophils', 'parameter_name' => 'Neutrophils',
                    'unit' => '%', 'test_type' => 'numeric', 'report_type' => 'standard',
                    'reportSection' => $secWbc, 'options' => null, 'display_style' => 'standard',
                    'sort_order' => 3
                ],
                'display_name' => 'Neutrophils',
                'value' => '64',
                'display_unit' => '%',
                'normal_range' => '40 - 75 %',
                'display_section' => 'DIFFERENTIAL LEUCOCYTE COUNT',
                'result_value' => '64',
                'numeric_value' => 64,
                'is_abnormal' => false,
                'matrixColumn' => null,
            ],
            (object)[
                'parameter' => (object)[
                    'id' => 4, 'name' => 'Lymphocytes', 'parameter_name' => 'Lymphocytes',
                    'unit' => '%', 'test_type' => 'numeric', 'report_type' => 'standard',
                    'reportSection' => $secWbc, 'options' => null, 'display_style' => 'standard',
                    'sort_order' => 4
                ],
                'display_name' => 'Lymphocytes',
                'value' => '28',
                'display_unit' => '%',
                'normal_range' => '20 - 45 %',
                'display_section' => 'DIFFERENTIAL LEUCOCYTE COUNT',
                'result_value' => '28',
                'numeric_value' => 28,
                'is_abnormal' => false,
                'matrixColumn' => null,
            ],
            (object)[
                'parameter' => (object)[
                    'id' => 5, 'name' => 'Platelet Count', 'parameter_name' => 'Platelet Count',
                    'unit' => 'lakh/cu.mm', 'test_type' => 'numeric', 'report_type' => 'standard',
                    'reportSection' => $secRbc, 'options' => null, 'display_style' => 'standard',
                    'sort_order' => 5
                ],
                'display_name' => 'Platelet Count',
                'value' => '2.45',
                'display_unit' => 'lakh/cu.mm',
                'normal_range' => '1.50 - 4.50 lakh/cu.mm',
                'display_section' => 'RED BLOOD CELLS (RBC) INDICES',
                'result_value' => '2.45',
                'numeric_value' => 2.45,
                'is_abnormal' => false,
                'matrixColumn' => null,
            ],
        ]);

        $orderTestCbc = (object)[
            'id' => 1,
            'test' => $testCbc,
            'results' => $cbcResults,
        ];

        // --- 2. PROFILE TEST: Liver Function Test (LFT) ---
        $testLft = (object)[
            'id' => 102,
            'name' => 'Liver Function Test (LFT Profile)',
            'test_name' => 'Liver Function Test (LFT Profile)',
            'method' => 'Photometric / Enzymatic',
            'test_type' => 'profile',
            'report_type' => 'standard',
            'sample_type' => 'Serum',
            'unit' => null,
            'testDepartment' => $deptBiochemistry,
            'matrixColumns' => collect([]),
            'reportSections' => collect([
                (object)['id' => 3, 'name' => 'BILIRUBIN METABOLISM', 'display_order' => 1],
                (object)['id' => 4, 'name' => 'LIVER ENZYMES', 'display_order' => 2],
            ]),
        ];

        $secBilirubin = (object)['id' => 3, 'name' => 'BILIRUBIN METABOLISM', 'display_order' => 1];
        $secEnzymes = (object)['id' => 4, 'name' => 'LIVER ENZYMES', 'display_order' => 2];

        $lftResults = collect([
            (object)[
                'parameter' => (object)[
                    'id' => 6, 'name' => 'Bilirubin (Total)', 'parameter_name' => 'Bilirubin (Total)',
                    'unit' => 'mg/dL', 'test_type' => 'numeric', 'report_type' => 'standard',
                    'reportSection' => $secBilirubin, 'options' => null, 'display_style' => 'standard',
                    'sort_order' => 1
                ],
                'display_name' => 'Bilirubin (Total)',
                'value' => '0.85',
                'display_unit' => 'mg/dL',
                'normal_range' => '0.2 - 1.2 mg/dL',
                'display_section' => 'BILIRUBIN METABOLISM',
                'result_value' => '0.85',
                'numeric_value' => 0.85,
                'is_abnormal' => false,
                'matrixColumn' => null,
            ],
            (object)[
                'parameter' => (object)[
                    'id' => 7, 'name' => 'SGOT / AST', 'parameter_name' => 'SGOT / AST',
                    'unit' => 'U/L', 'test_type' => 'numeric', 'report_type' => 'standard',
                    'reportSection' => $secEnzymes, 'options' => null, 'display_style' => 'standard',
                    'sort_order' => 2
                ],
                'display_name' => 'SGOT / AST',
                'value' => '28.0',
                'display_unit' => 'U/L',
                'normal_range' => '10.0 - 40.0 U/L',
                'display_section' => 'LIVER ENZYMES',
                'result_value' => '28.0',
                'numeric_value' => 28.0,
                'is_abnormal' => false,
                'matrixColumn' => null,
            ],
            (object)[
                'parameter' => (object)[
                    'id' => 8, 'name' => 'SGPT / ALT', 'parameter_name' => 'SGPT / ALT',
                    'unit' => 'U/L', 'test_type' => 'numeric', 'report_type' => 'standard',
                    'reportSection' => $secEnzymes, 'options' => null, 'display_style' => 'standard',
                    'sort_order' => 3
                ],
                'display_name' => 'SGPT / ALT',
                'value' => '32.5',
                'display_unit' => 'U/L',
                'normal_range' => '10.0 - 45.0 U/L',
                'display_section' => 'LIVER ENZYMES',
                'result_value' => '32.5',
                'numeric_value' => 32.5,
                'is_abnormal' => false,
                'matrixColumn' => null,
            ],
            (object)[
                'parameter' => (object)[
                    'id' => 9, 'name' => 'Alkaline Phosphatase (ALP)', 'parameter_name' => 'Alkaline Phosphatase (ALP)',
                    'unit' => 'U/L', 'test_type' => 'numeric', 'report_type' => 'standard',
                    'reportSection' => $secEnzymes, 'options' => null, 'display_style' => 'standard',
                    'sort_order' => 4
                ],
                'display_name' => 'Alkaline Phosphatase (ALP)',
                'value' => '88.0',
                'display_unit' => 'U/L',
                'normal_range' => '40.0 - 130.0 U/L',
                'display_section' => 'LIVER ENZYMES',
                'result_value' => '88.0',
                'numeric_value' => 88.0,
                'is_abnormal' => false,
                'matrixColumn' => null,
            ],
        ]);

        $orderTestLft = (object)[
            'id' => 2,
            'test' => $testLft,
            'results' => $lftResults,
        ];

        // --- 3. STANDALONE SINGLE TEST: Fasting Blood Sugar (FBS) ---
        $testFbs = (object)[
            'id' => 103,
            'name' => 'Fasting Blood Sugar (FBS)',
            'test_name' => 'Fasting Blood Sugar (FBS)',
            'method' => 'GOD-POD Method',
            'test_type' => 'single',
            'report_type' => 'standard',
            'sample_type' => 'Fluoride Plasma',
            'unit' => 'mg/dL',
            'testDepartment' => $deptBiochemistry,
            'matrixColumns' => collect([]),
            'reportSections' => collect([]),
        ];

        $fbsResults = collect([
            (object)[
                'parameter' => (object)[
                    'id' => 10, 'name' => 'Fasting Blood Sugar (FBS)', 'parameter_name' => 'Fasting Blood Sugar (FBS)',
                    'unit' => 'mg/dL', 'test_type' => 'numeric', 'report_type' => 'standard',
                    'reportSection' => null, 'options' => null, 'display_style' => 'standard',
                    'sort_order' => 1
                ],
                'display_name' => 'Fasting Blood Sugar (FBS)',
                'value' => '94.0',
                'display_unit' => 'mg/dL',
                'normal_range' => '70.0 - 100.0 mg/dL',
                'display_section' => '',
                'result_value' => '94.0',
                'numeric_value' => 94.0,
                'is_abnormal' => false,
                'matrixColumn' => null,
            ],
        ]);

        $orderTestFbs = (object)[
            'id' => 3,
            'test' => $testFbs,
            'results' => $fbsResults,
        ];

        // Complete Order Object
        $sampleOrder = (object)[
            'id' => 999999,
            'order_number' => 'BLS/CALIB/SAMPLE-01',
            'created_at' => now(),
            'patient' => $patient,
            'collectionCentre' => $collectionCentre,
            'referralPartner' => $referralPartner,
            'orderTests' => collect([$orderTestCbc, $orderTestLft, $orderTestFbs]),
        ];

        return $sampleOrder;
    }
}
