<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Activity;

class SettingController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('settings.view');

        $activeTab = $request->query('tab', 'identity');
        $validTabs = ['identity', 'branding', 'reports', 'print', 'signatory', 'documents', 'numbering', 'localization', 'notifications', 'system'];
        if (!in_array($activeTab, $validTabs)) {
            $activeTab = 'identity';
        }

        // Real database audit info
        $lastSetting = Setting::orderBy('updated_at', 'desc')->first();
        $lastActivity = Activity::where('description', 'like', '%Configurations%')->latest()->first();

        // Retrieve actual document prefix configurations from database
        $prefixConfigs = collect([]);
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('prefix_id_configs')) {
                $prefixConfigs = \App\Models\PrefixIdConfig::orderBy('id')->get()->map(function ($config) {
                    $currentNext = \App\Services\PrefixIdService::getCurrentAndNext($config);
                    $config->period_key = $currentNext['period_key'] ?? '';
                    $config->current_number = $currentNext['current_number'] ?? 0;
                    $config->next_number = $currentNext['next_number'] ?? 1;
                    $config->current_id = $currentNext['current_id'] ?? '';
                    $config->next_id = $currentNext['next_id'] ?? '';
                    return $config;
                });
            }
        } catch (\Throwable $e) {
            // Fail gracefully if schema isn't loaded
        }

        // Environment & runtime metrics
        $systemInfo = [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'environment' => app()->environment(),
            'debug_mode' => config('app.debug') ? 'Enabled (Warning)' : 'Disabled (Production)',
            'app_url' => config('app.url'),
            'timezone' => config('app.timezone'),
            'db_driver' => config('database.default'),
            'storage_link' => file_exists(public_path('storage')) ? 'Active & Connected' : 'Unlinked',
        ];

        return view('settings.index', compact('activeTab', 'lastSetting', 'lastActivity', 'prefixConfigs', 'systemInfo'));
    }

    public function update(Request $request)
    {
        $this->authorize('settings.edit');

        $section = $request->input('_section', 'all');

        $rules = [];
        $keysToSave = [];
        $fileKeys = [];

        if ($section === 'identity') {
            $rules = [
                'site_title' => 'required|string|max:255',
                'lab_name' => 'required|string|max:255',
                'lab_short_name' => 'nullable|string|max:50',
                'lab_tagline' => 'nullable|string|max:255',
                'lab_reg_number' => 'nullable|string|max:100',
                'lab_phone' => 'required|string|max:30',
                'lab_email' => 'required|email|max:255',
                'lab_website' => 'nullable|string|max:255',
                'lab_emergency_phone' => 'nullable|string|max:30',
                'lab_address' => 'required|string|max:1000',
                'lab_city' => 'nullable|string|max:100',
                'lab_state' => 'nullable|string|max:100',
                'lab_pincode' => 'nullable|string|max:20',
                'currency_symbol' => 'required|string|max:10',
                'currency_code' => 'nullable|string|max:10',
                'app_timezone' => 'nullable|string|max:100',
                'date_format' => 'nullable|string|max:30',
                'time_format' => 'nullable|string|max:30',
            ];
            $keysToSave = [
                'site_title', 'lab_name', 'lab_short_name', 'lab_tagline', 'lab_reg_number', 'lab_phone', 'lab_email',
                'lab_website', 'lab_emergency_phone', 'lab_address', 'lab_city',
                'lab_state', 'lab_pincode', 'currency_symbol', 'currency_code', 'app_timezone', 'date_format', 'time_format'
            ];
        } elseif ($section === 'branding') {
            $rules = [
                'lab_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
                'lab_favicon' => 'nullable|file|mimes:ico,png,jpg,jpeg,svg|max:512',
                'report_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
                'invoice_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
                'report_watermark' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            ];
            $fileKeys = ['lab_logo', 'lab_favicon', 'report_logo', 'invoice_logo', 'report_watermark'];
        } elseif ($section === 'reports') {
            $rules = [
                'report_footer' => 'nullable|string|max:500',
                'report_header_style' => 'nullable|string|in:letterhead,standard,without_header,letterhead_report',
                'report_letterhead_template' => 'nullable|string|in:classic_medical,corporate_medical,minimal_medical,custom_letterhead',
                'report_default_digital_format' => 'nullable|string|in:letterhead_report,standard,without_header',
                'report_tagline' => 'nullable|string|max:255',
                'report_header_accent_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'report_header_bg_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'report_header_text_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'report_footer_accent_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'report_footer_bg_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'report_footer_text_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'report_logo_size' => 'nullable|numeric|min:10|max:28',
                'report_header_height' => 'nullable|numeric|min:25|max:60',
                'report_footer_height' => 'nullable|numeric|min:8|max:30',
                'report_custom_header_height' => 'nullable|numeric|min:15|max:70',
                'report_custom_footer_height' => 'nullable|numeric|min:10|max:45',
                'report_custom_header_image' => 'nullable|file|mimes:png,jpg,jpeg,svg|max:2048',
                'report_custom_footer_image' => 'nullable|file|mimes:png,jpg,jpeg,svg|max:2048',
                'report_qr_size' => 'nullable|numeric|min:15|max:45',
                'report_qr_caption' => 'nullable|string|max:100',
                'report_qr_caption_position' => 'nullable|in:below,beside',
                'report_qr_placement' => 'nullable|in:bottom_left,bottom_center,bottom_right',
                'report_qr_validity_hours' => 'nullable|integer|min:1|max:8760',
                'report_qr_pages' => 'nullable|in:final_only,every_page',
                'print_top_offset' => 'nullable|numeric|min:0|max:150',
                'print_bottom_offset' => 'nullable|numeric|min:0|max:150',
                'print_left_offset' => 'nullable|numeric|min:0|max:100',
                'print_right_offset' => 'nullable|numeric|min:0|max:100',
                'report_show_patient_info' => 'nullable|in:0,1',
                'report_show_doctor_info' => 'nullable|in:0,1',
                'report_show_ref_range' => 'nullable|in:0,1',
                'report_show_abnormal_flags' => 'nullable|in:0,1',
                'report_bold_abnormal' => 'nullable|in:0,1',
                'report_show_interpretation' => 'nullable|in:0,1',
                'report_show_signature' => 'nullable|in:0,1',
                'report_show_qr_code' => 'nullable|in:0,1',
            ];
            $keysToSave = [
                'report_footer', 'report_header_style', 'report_letterhead_template', 'report_default_digital_format',
                'report_tagline', 'report_header_accent_color', 'report_header_bg_color', 'report_header_text_color',
                'report_footer_accent_color', 'report_footer_bg_color', 'report_footer_text_color',
                'report_logo_size', 'report_header_height', 'report_footer_height',
                'report_custom_header_height', 'report_custom_footer_height',
                'report_qr_size', 'report_qr_caption', 'report_qr_caption_position', 'report_qr_placement',
                'report_qr_validity_hours', 'report_qr_pages',
                'print_top_offset', 'print_bottom_offset', 'print_left_offset', 'print_right_offset',
            ];
        } elseif ($section === 'print') {
            $rules = [
                'print_paper_size' => 'required|in:A4,Letter,Legal,A5',
                'print_orientation' => 'required|in:portrait,landscape',
                'print_top_offset' => 'required|numeric|min:0|max:150',
                'print_bottom_offset' => 'required|numeric|min:0|max:150',
                'print_left_offset' => 'required|numeric|min:0|max:100',
                'print_right_offset' => 'required|numeric|min:0|max:100',
                'print_font_size' => 'required|numeric|min:6|max:30',
                'print_line_height' => 'required|numeric|min:0.5|max:3.0',
            ];
            $keysToSave = [
                'print_paper_size', 'print_orientation', 'print_top_offset',
                'print_bottom_offset', 'print_left_offset', 'print_right_offset',
                'print_font_size', 'print_line_height'
            ];
        } elseif ($section === 'signatory') {
            $rules = [
                'signatory_name' => 'required|string|max:255',
                'signatory_qualification' => 'nullable|string|max:255',
                'signatory_designation' => 'required|string|max:255',
                'signatory_reg_number' => 'nullable|string|max:100',
                'signatory_signature_enabled' => 'nullable|in:0,1',
                'report_signature_enabled' => 'nullable|in:0,1',
                'signatory_signature' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048|dimensions:max_width=3000,max_height=1500',
            ];
            $keysToSave = ['signatory_name', 'signatory_qualification', 'signatory_designation', 'signatory_reg_number'];
            $fileKeys = ['signatory_signature'];
        } elseif ($section === 'localization') {
            $rules = [
                'currency_symbol' => 'required|string|max:10',
                'currency_code' => 'nullable|string|max:10',
                'app_timezone' => 'required|string|max:100',
                'date_format' => 'required|string|max:30',
                'time_format' => 'required|string|max:30',
            ];
            $keysToSave = ['currency_symbol', 'currency_code', 'app_timezone', 'date_format', 'time_format'];
        } else {
            // Full backward compatibility for 'all' / legacy
            $rules = [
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
            ];
            $keysToSave = [
                'site_title', 'lab_name', 'lab_phone', 'lab_email', 'lab_address', 'report_footer', 'currency_symbol',
                'print_paper_size', 'print_orientation', 'print_top_offset', 'print_bottom_offset',
                'print_left_offset', 'print_right_offset', 'print_font_size', 'print_line_height',
                'signatory_name', 'signatory_designation'
            ];
            $fileKeys = ['lab_logo', 'lab_favicon', 'report_logo', 'report_watermark', 'signatory_signature'];
        }

        $request->validate($rules);

        $oldValues = [];
        $newValues = [];

        // Save standard string/numeric keys
        foreach ($keysToSave as $key) {
            if ($request->has($key)) {
                $oldVal = Setting::get($key);
                $newVal = $request->input($key);
                if ($oldVal != $newVal) {
                    $oldValues[$key] = $oldVal;
                    $newValues[$key] = $newVal;
                }
                Setting::set($key, $newVal);
            }
        }

        // Handle specific boolean toggles
        if ($section === 'signatory' || $section === 'all') {
            $sigEnabled = $request->has('signatory_signature_enabled') ? '1' : '0';
            $oldSigEnabled = Setting::get('signatory_signature_enabled', '1');
            if ($oldSigEnabled != $sigEnabled) {
                $oldValues['signatory_signature_enabled'] = $oldSigEnabled;
                $newValues['signatory_signature_enabled'] = $sigEnabled;
            }
            Setting::set('signatory_signature_enabled', $sigEnabled);

            $repSigEnabled = $request->has('report_signature_enabled') ? '1' : '0';
            $oldRepSigEnabled = Setting::get('report_signature_enabled', '1');
            if ($oldRepSigEnabled != $repSigEnabled) {
                $oldValues['report_signature_enabled'] = $oldRepSigEnabled;
                $newValues['report_signature_enabled'] = $repSigEnabled;
            }
            Setting::set('report_signature_enabled', $repSigEnabled);
        }

        if ($section === 'reports' || $section === 'all') {
            $reportToggles = [
                'report_show_patient_info', 'report_show_doctor_info',
                'report_show_ref_range', 'report_show_abnormal_flags',
                'report_bold_abnormal',
                'report_show_interpretation',
                'report_show_signature', 'report_show_qr_code',
                // Header toggles
                'report_header_enabled', 'report_header_show_logo', 'report_header_show_name',
                'report_header_show_tagline', 'report_header_show_address', 'report_header_show_phone',
                'report_header_show_email', 'report_header_show_website', 'report_header_show_reg_number',
                'report_header_show_accent_line', 'report_header_show_vertical_divider',
                // Footer toggles
                'report_footer_enabled', 'report_footer_show_contact', 'report_footer_show_disclaimer',
                'report_footer_show_accent_line', 'report_footer_show_page_number', 'report_footer_show_end_of_report',
                // QR access toggles
                'report_online_access_enabled', 'report_online_pdf_download_enabled',
                // Doctor signature sub-toggles
                'report_sig_show_image', 'report_sig_show_name', 'report_sig_show_qualification', 'report_sig_show_designation',
                'report_sig_show_reg_number', 'report_sig_show_label',
                // Custom letterhead toggles
                'report_custom_header_enabled', 'report_custom_footer_enabled',
            ];
            foreach ($reportToggles as $tKey) {
                if ($request->has($tKey . '_present')) {
                    $val = $request->has($tKey) ? '1' : '0';
                    $oldVal = Setting::get($tKey, '1');
                    if ($oldVal != $val) {
                        $oldValues[$tKey] = $oldVal;
                        $newValues[$tKey] = $val;
                    }
                    Setting::set($tKey, $val);
                }
            }

            if ($request->has('report_signature_enabled_present')) {
                $repSigVal = $request->has('report_signature_enabled') ? '1' : '0';
                Setting::set('report_signature_enabled', $repSigVal);
            }
        }

        // Handle custom letterhead header/footer uploads with SVG sanitization & dimension checks
        $uploadWarnings = [];
        if ($section === 'reports' || $section === 'all') {
            $letterheadImgService = app(\App\Services\LetterheadImageService::class);

            foreach (['header', 'footer'] as $slot) {
                $settingKey = "report_custom_{$slot}_image";
                $removeKey = "remove_{$settingKey}";

                if ($request->input($removeKey) === '1') {
                    // Clear setting without deleting archived file on disk so older versions stay intact
                    $oldVal = Setting::get($settingKey);
                    Setting::set($settingKey, null, 'reports', 'text');
                    $oldValues[$settingKey] = $oldVal;
                    $newValues[$settingKey] = null;
                } elseif ($request->hasFile($settingKey)) {
                    $result = $letterheadImgService->processUpload($request->file($settingKey), $slot);
                    $oldVal = Setting::get($settingKey);
                    Setting::set($settingKey, $result['path'], 'reports', 'text');
                    $oldValues[$settingKey] = $oldVal;
                    $newValues[$settingKey] = $result['path'];
                    $uploadWarnings = array_merge($uploadWarnings, $result['warnings']);
                }
            }

            // Prevent saving invalid custom configuration when custom header/footer is enabled without artwork
            if (Setting::get('report_custom_header_enabled', '0') === '1' && empty(Setting::get('report_custom_header_image'))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'report_custom_header_image' => 'Custom Header is enabled, but no header image is uploaded. Please upload a header image or disable Custom Header.',
                ]);
            }
            if (Setting::get('report_custom_footer_enabled', '0') === '1' && empty(Setting::get('report_custom_footer_image'))) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'report_custom_footer_image' => 'Custom Footer is enabled, but no footer image is uploaded. Please upload a footer image or disable Custom Footer.',
                ]);
            }
        }

        // Handle file uploads and removals
        foreach ($fileKeys as $fileKey) {
            $folder = ($fileKey === 'signatory_signature') ? 'uploads/signatures' : 'uploads/branding';

            // Check if removal was requested
            if ($request->input('remove_' . $fileKey) === '1') {
                $oldVal = Setting::get($fileKey);
                if ($oldVal && \Illuminate\Support\Facades\Storage::disk('public')->exists($oldVal)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($oldVal);
                }
                Setting::set($fileKey, null);
                $oldValues[$fileKey] = $oldVal;
                $newValues[$fileKey] = null;
            } elseif ($request->hasFile($fileKey)) {
                $oldVal = Setting::get($fileKey);
                if ($oldVal && \Illuminate\Support\Facades\Storage::disk('public')->exists($oldVal)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($oldVal);
                }
                $path = $request->file($fileKey)->store($folder, 'public');
                Setting::set($fileKey, $path);
                $oldValues[$fileKey] = $oldVal;
                $newValues[$fileKey] = $path;
            }
        }

        // Record audit activity if changes occurred
        if (!empty($newValues)) {
            activity()
                ->causedBy(Auth::user())
                ->withProperties(['section' => $section, 'old' => $oldValues, 'new' => $newValues])
                ->log("Lab Configurations ({$section}) updated");
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => ucfirst($section) . ' configurations saved successfully.',
                'warnings' => $uploadWarnings,
                'last_updated' => now()->format('d M Y, h:i A'),
                'user' => Auth::user()->name ?? 'Administrator',
            ]);
        }

        $redirectTab = ($section !== 'all') ? $section : 'identity';
        return redirect()->route('settings.index', ['tab' => $redirectTab])
            ->with('success', ucfirst($redirectTab) . ' configurations saved successfully.');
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
            'reportSettings' => Setting::pluck('value', 'key')->all(),
        ])->setPaper($paperSize, $orientation)
          ->setOption('isPhpEnabled', true)
          ->setOption('isFontSubsettingEnabled', true);

        $disposition = $request->query('download') ? 'attachment' : 'inline';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="Sample_Calibration_Report.pdf"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'X-Frame-Options' => 'SAMEORIGIN',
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
            'test_code' => 'CBC01',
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
            'result_status' => 'approved',
            'comments' => null,
        ];

        // --- 2. PROFILE TEST: Liver Function Test (LFT) ---
        $testLft = (object)[
            'id' => 102,
            'test_code' => 'LFT01',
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
            'result_status' => 'approved',
            'comments' => null,
        ];

        // --- 3. STANDALONE SINGLE TEST: Fasting Blood Sugar (FBS) ---
        $testFbs = (object)[
            'id' => 103,
            'test_code' => 'FBS01',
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
            'result_status' => 'approved',
            'comments' => null,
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

    /**
     * Reset Report & Letterhead settings to recommended defaults.
     */
    public function resetReportDefaults(Request $request)
    {
        $this->authorize('settings.edit');

        $defaults = [
            'report_header_style' => 'letterhead_report',
            'report_letterhead_template' => 'corporate_medical',
            'report_default_digital_format' => 'letterhead_report',
            'report_custom_header_enabled' => '0',
            'report_custom_footer_enabled' => '0',
            'report_custom_header_height' => '40',
            'report_custom_footer_height' => '20',
            'report_header_text_color' => '#0f172a',
            'report_footer_text_color' => '#334155',
            'report_footer' => 'This is an electronically verified laboratory report. Clinical correlation is advised.',
            'report_header_enabled' => '1',
            'report_header_show_logo' => '1',
            'report_header_show_name' => '1',
            'report_header_show_tagline' => '1',
            'report_header_show_address' => '1',
            'report_header_show_phone' => '1',
            'report_header_show_email' => '1',
            'report_header_show_website' => '1',
            'report_header_show_reg_number' => '1',
            'report_header_show_accent_line' => '1',
            'report_header_show_vertical_divider' => '1',
            'report_footer_enabled' => '1',
            'report_footer_show_contact' => '0',
            'report_footer_show_disclaimer' => '1',
            'report_footer_show_accent_line' => '1',
            'report_footer_show_page_number' => '1',
            'report_footer_show_end_of_report' => '1',
            'report_show_qr_code' => '1',
            'report_online_access_enabled' => '1',
            'report_online_pdf_download_enabled' => '1',
            'report_qr_size' => '21',
            'report_qr_caption' => 'Scan for Report',
            'report_qr_caption_position' => 'below',
            'report_qr_placement' => 'bottom_left',
            'report_qr_validity_hours' => '168',
            'report_qr_pages' => 'final_only',
            'report_show_signature' => '1',
            'report_signature_enabled' => '1',
            'report_sig_show_image' => '1',
            'report_sig_show_name' => '1',
            'report_sig_show_qualification' => '1',
            'report_sig_show_designation' => '1',
            'report_sig_show_reg_number' => '1',
            'report_sig_show_label' => '1',
            'report_header_accent_color' => '#0f4c81',
            'report_header_bg_color' => '#ffffff',
            'report_header_text_color' => '#0f172a',
            'report_footer_accent_color' => '#0f4c81',
            'report_footer_bg_color' => '#ffffff',
            'report_footer_text_color' => '#334155',
            'report_logo_size' => '21',
            'report_header_height' => '34',
            'report_footer_height' => '12',
            'report_show_patient_info' => '1',
            'report_show_doctor_info' => '1',
            'report_show_ref_range' => '1',
            'report_show_abnormal_flags' => '1',
            'report_bold_abnormal' => '1',
            'report_show_interpretation' => '1',
        ];

        foreach ($defaults as $key => $val) {
            Setting::set($key, $val, 'reports', 'text');
        }

        activity()
            ->causedBy(Auth::user())
            ->log('Report & Letterhead settings reset to defaults');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Report & Letterhead settings reset to recommended defaults.',
            ]);
        }

        return redirect()->route('settings.index', ['tab' => 'reports'])
            ->with('success', 'Report & Letterhead settings reset to defaults.');
    }
}
