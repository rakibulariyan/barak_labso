<?php

namespace App\Http\Controllers;

use App\Models\Test;
use App\Models\TestParameter;
use App\Models\ReferenceRange;
use App\Models\TestPrice;
use App\Models\ReportSection;
use App\Models\MatrixColumn;
use App\Services\InterpretationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TestController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('settings.view');

        $search = $request->input('search');
        $status = $request->input('status');

        $query = Test::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('test_code', 'like', "%{$search}%")
                  ->orWhere('test_name', 'like', "%{$search}%");
            });
        }

        if ($status !== null && $status !== '') {
            $query->where('is_active', $status === 'active');
        }

        $perPage = (int)$request->input('per_page', 15);
        if (!in_array($perPage, [15, 25, 50, 100])) {
            $perPage = 15;
        }

        $tests = $query->with(['testDepartment'])
            ->withCount('parameters')
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        if ($request->ajax() || $request->input('ajax') == 1) {
            $html = view('tests.partials.table', compact('tests'))->render();

            if ($request->input('with_summary') == 1) {
                return response()->json([
                    'html' => $html,
                    'totalTests' => Test::count(),
                    'activeTests' => Test::where('is_active', true)->count(),
                    'inactiveTests' => Test::where('is_active', false)->count(),
                ]);
            }

            return $html;
        }

        // Calculate summary cards
        $totalTests = Test::count();
        $activeTests = Test::where('is_active', true)->count();
        $inactiveTests = Test::where('is_active', false)->count();
        $departments = \App\Models\TestDepartment::where('is_active', true)->orderBy('name')->get();

        return view('tests.index', compact('tests', 'search', 'status', 'totalTests', 'activeTests', 'inactiveTests', 'departments'));
    }

    public function create()
    {
        $this->authorize('settings.edit');
        $departments = \App\Models\TestDepartment::where('is_active', true)->orderBy('name')->get();
        return view('tests.create', compact('departments'));
    }

    public function store(Request $request)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'test_code' => 'required|string|unique:tests,test_code|max:20',
            'test_name' => 'required|string|max:255',
            'test_type' => 'required|in:single,parameterized,manual_external',
            'test_department_id' => 'required|exists:test_departments,id',
            'result_type' => 'required_if:test_type,single|nullable|string|max:50',
            'unit' => 'nullable|string|max:20',
            'sample_type' => 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'effective_from' => 'required|date',
        ]);

        $test = DB::transaction(function () use ($request) {
            $test = Test::create([
                'test_code' => strtoupper($request->input('test_code')),
                'test_name' => $request->input('test_name'),
                'test_type' => $request->input('test_type'),
                'report_type' => $request->input('report_type', 'standard'),
                'test_department_id' => $request->input('test_department_id'),
                'result_type' => $request->input('test_type') === 'single' ? ($request->input('result_type') ?: 'numeric') : null,
                'unit' => $request->input('test_type') === 'single' ? $request->input('unit') : null,
                'sample_type' => $request->input('sample_type'),
                'price' => $request->input('price'),
                'is_active' => true,
            ]);

            TestPrice::create([
                'test_id' => $test->id,
                'price' => $request->input('price'),
                'effective_from' => $request->input('effective_from'),
                'is_current' => true,
            ]);

            return $test;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Test created successfully.',
                'test' => $test,
            ], 201);
        }

        return redirect()->route('tests.show', $test->id)->with('success', 'Test created successfully.');
    }

    public function show($id)
    {
        $this->authorize('settings.view');

        $test = Test::with([
            'testDepartment',
            'reportSections',
            'matrixColumns',
            'parameters' => function ($q) {
                $q->orderBy('sort_order');
            },
            'parameters.referenceRanges',
            'parameters.parameterTest.referenceRanges',
            'referenceRanges',
            'prices' => function ($q) {
                $q->orderBy('effective_from', 'desc');
            },
            'calculators' => function ($q) {
                $q->orderBy('calculation_priority');
            },
            'calculators.targetParameter',
            'calculators.sources.sourceParameter',
        ])->findOrFail($id);

        $departments = \App\Models\TestDepartment::where('is_active', true)->orderBy('name')->get();

        // Check if test is used in transactions to lock its test code
        $isUsedInOrders = DB::table('order_tests')->where('test_id', $test->id)->exists();

        return view('tests.show', compact('test', 'isUsedInOrders', 'departments'));
    }

    public function update(Request $request, $id)
    {
        $this->authorize('settings.edit');

        $test = Test::findOrFail($id);
        $isUsedInOrders = DB::table('order_tests')->where('test_id', $test->id)->exists();

        $rules = [
            'test_name' => 'required|string|max:255',
            'test_type' => 'required|in:single,parameterized,manual_external',
            'test_department_id' => 'required|exists:test_departments,id',
            'result_type' => 'required_if:test_type,single|nullable|string|max:50',
            'unit' => 'nullable|string|max:20',
            'sample_type' => 'required|string|max:100',
            'is_active' => 'required|boolean',
        ];

        if (!$isUsedInOrders) {
            $rules['test_code'] = 'required|string|max:20|unique:tests,test_code,' . $id;
        }

        $request->validate($rules);

        $test->test_name = $request->input('test_name');
        $test->test_type = $request->input('test_type');
        $test->report_type = $request->input('report_type', 'standard');
        $test->test_department_id = $request->input('test_department_id');
        $test->result_type = $request->input('test_type') === 'single' ? ($request->input('result_type') ?: 'numeric') : null;
        $test->unit = $request->input('test_type') === 'single' ? $request->input('unit') : null;
        $test->sample_type = $request->input('sample_type');
        $test->is_active = $request->input('is_active');

        if (!$isUsedInOrders) {
            $test->test_code = strtoupper($request->input('test_code'));
        }

        $test->save();

        return redirect()->route('tests.show', $test->id)->with('success', 'Test details updated successfully.');
    }

    public function edit($id)
    {
        $this->authorize('settings.edit');
        $test = Test::findOrFail($id);
        return redirect()->route('tests.show', $test->id);
    }

    public function destroy($id)
    {
        $this->authorize('settings.edit');
        $test = Test::findOrFail($id);
        
        $isUsedInOrders = DB::table('order_tests')->where('test_id', $test->id)->exists();
        $isUsedAsParam = DB::table('test_parameters')->where('parameter_test_id', $test->id)->exists();

        if ($isUsedInOrders || $isUsedAsParam) {
            $test->update(['is_active' => false]);
            $reason = $isUsedInOrders ? 'is associated with existing patient orders' : 'is used as a parameter in profile tests';
            return redirect()->route('tests.show', $test->id)->with('success', "Test '{$test->test_name}' {$reason} and has been deactivated.");
        }

        $testName = $test->test_name;
        $testCode = $test->test_code;

        DB::transaction(function () use ($test) {
            $test->prices()->delete();
            $test->parameters()->delete();
            $test->reportSections()->delete();
            $test->delete();
        });

        if (function_exists('activity')) {
            activity('settings')
                ->causedBy(auth()->user())
                ->withProperties(['test_code' => $testCode, 'test_name' => $testName])
                ->log("Deleted unreferenced test {$testName} ({$testCode})");
        }

        return redirect()->route('tests.index')->with('success', "Test '{$testName}' ({$testCode}) deleted successfully.");
    }

    public function changePrice(Request $request, $id)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'price' => 'required|numeric|min:0',
            'effective_from' => 'required|date',
        ]);

        $test = Test::findOrFail($id);
        $newPrice = $request->input('price');
        $effectiveFrom = $request->input('effective_from');

        DB::transaction(function () use ($test, $newPrice, $effectiveFrom) {
            // End date current price
            TestPrice::where('test_id', $test->id)
                ->where('is_current', true)
                ->update([
                    'is_current' => false,
                    'effective_to' => date('Y-m-d', strtotime($effectiveFrom . ' -1 day')),
                ]);

            // Add new price
            TestPrice::create([
                'test_id' => $test->id,
                'price' => $newPrice,
                'effective_from' => $effectiveFrom,
                'is_current' => true,
            ]);

            // Update local test current price field
            $test->update(['price' => $newPrice]);
        });

        return redirect()->route('tests.show', $test->id)->with('success', 'Price updated successfully.');
    }

    public function addParameter(Request $request, $id)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'parameter_test_id' => 'nullable|integer|exists:tests,id',
            'parameter_test_ids' => 'nullable|array',
            'parameter_test_ids.*' => 'integer|exists:tests,id',
            'parameter_name' => 'required_without_all:parameter_test_id,parameter_test_ids|nullable|string|max:255',
            'result_type' => 'required_without_all:parameter_test_id,parameter_test_ids|nullable|string|max:50',
            'unit' => 'nullable|string|max:20',
            'report_section_id' => 'nullable|integer|exists:report_sections,id',
        ]);

        $test = Test::findOrFail($id);

        if ($test->test_type === 'manual_external') {
            $errorMsg = 'Manual / External tests do not accept parameters.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg
                ], 422);
            }
            return redirect()->back()->withErrors(['parameter_name' => $errorMsg]);
        }

        $testIds = [];
        if ($request->filled('parameter_test_ids') && is_array($request->input('parameter_test_ids'))) {
            $testIds = array_values(array_filter($request->input('parameter_test_ids')));
        } elseif ($request->filled('parameter_test_id')) {
            $testIds = [$request->input('parameter_test_id')];
        }

        if (!empty($testIds)) {
            $existingParamTestIds = TestParameter::where('test_id', $test->id)
                ->whereNotNull('parameter_test_id')
                ->pluck('parameter_test_id')
                ->toArray();

            $nextSort = (TestParameter::where('test_id', $test->id)->max('sort_order') ?? 0);
            $addedCount = 0;
            $errors = [];

            foreach ($testIds as $paramTestId) {
                if ($paramTestId == $test->id) {
                    $errors[] = 'A profile cannot include itself as a parameter.';
                    continue;
                }

                if (in_array($paramTestId, $existingParamTestIds)) {
                    continue; // Skip if already added
                }

                $paramTest = Test::find($paramTestId);
                if (!$paramTest) {
                    continue;
                }

                if ($paramTest->test_type === 'manual_external') {
                    $errors[] = "Manual / External test '{$paramTest->test_name}' cannot be added as a parameter of a profile test.";
                    continue;
                }

                $nextSort++;
                TestParameter::create([
                    'test_id' => $test->id,
                    'report_section_id' => $request->input('report_section_id'),
                    'parameter_test_id' => $paramTest->id,
                    'parameter_name' => $paramTest->test_name,
                    'result_type' => $paramTest->result_type ?: 'numeric',
                    'unit' => $paramTest->unit,
                    'sort_order' => $nextSort,
                    'is_active' => true,
                ]);

                $existingParamTestIds[] = $paramTestId;
                $addedCount++;
            }

            if ($addedCount === 0) {
                $errorMsg = !empty($errors) ? $errors[0] : 'The selected test(s) are already added as parameters.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $errorMsg
                    ], 422);
                }
                return redirect()->back()->withErrors(['parameter_test_id' => $errorMsg]);
            }
        } else {
            $nextSort = (TestParameter::where('test_id', $test->id)->max('sort_order') ?? 0) + 1;

            TestParameter::create([
                'test_id' => $test->id,
                'report_section_id' => $request->input('report_section_id'),
                'parameter_test_id' => null,
                'parameter_name' => $request->input('parameter_name'),
                'result_type' => $request->input('result_type'),
                'unit' => $request->input('unit'),
                'sort_order' => $nextSort,
                'is_active' => true,
            ]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            $test->load('parameters');
            $html = view('tests.partials.parameters_rows', compact('test'))->render();
            return response()->json([
                'success' => true,
                'message' => 'Parameter(s) added successfully.',
                'html' => $html
            ]);
        }

        return redirect()->route('tests.show', $test->id)->with('success', 'Parameter(s) added to test successfully.');
    }

    public function updateParameter(Request $request, $paramId)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'parameter_name' => 'required|string|max:255',
            'result_type' => 'required|string|max:50',
            'unit' => 'nullable|string|max:20',
            'report_section_id' => 'nullable|integer|exists:report_sections,id',
        ]);

        $param = TestParameter::findOrFail($paramId);
        $param->update([
            'parameter_name' => $request->input('parameter_name'),
            'result_type' => $request->input('result_type'),
            'unit' => $request->input('unit'),
            'report_section_id' => $request->input('report_section_id'),
        ]);

        return redirect()->route('tests.show', $param->test_id)->with('success', 'Parameter updated successfully.');
    }

    public function toggleParameterStatus(Request $request, $paramId)
    {
        $this->authorize('settings.edit');

        $param = TestParameter::findOrFail($paramId);
        $param->is_active = !$param->is_active;
        $param->save();

        return redirect()->route('tests.show', $param->test_id)->with('success', 'Parameter status toggled successfully.');
    }

    public function deleteParameter(Request $request, $paramId)
    {
        $this->authorize('settings.edit');

        $param = TestParameter::findOrFail($paramId);
        $testId = $param->test_id;

        // Delete the test-parameter association record
        $param->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Parameter removed from test successfully.'
            ]);
        }

        return redirect()->route('tests.show', $testId)->with('success', 'Parameter removed from test successfully.');
    }

    public function reorderParameters(Request $request)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:test_parameters,id',
        ]);

        $ids = $request->input('ids');
        
        DB::transaction(function () use ($ids) {
            foreach ($ids as $index => $id) {
                TestParameter::where('id', $id)->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Parameters order updated.']);
    }

    public function saveReferenceRange(Request $request, $paramId)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'range_id' => 'nullable|integer|exists:reference_ranges,id',
            'replace_range_ids' => 'nullable|array',
            'replace_range_ids.*' => 'integer|exists:reference_ranges,id',
            'gender' => 'required|in:male,female,all',
            'age_group_label' => 'nullable|string|max:100',
            'age_min' => 'nullable|integer|min:0',
            'age_max' => 'nullable|integer|min:0',
            'reference_type' => 'required|in:between,less_than,less_than_equal,greater_than,greater_than_equal,text,interpretation',
            'normal_min' => 'required_if:reference_type,between,greater_than,greater_than_equal|nullable|numeric',
            'normal_max' => 'required_if:reference_type,between,less_than,less_than_equal|nullable|numeric',
            'critical_low' => 'nullable|numeric',
            'critical_high' => 'nullable|numeric',
            'text_reference' => 'required_if:reference_type,text|nullable|string|max:255',
            'auto_interpretation_enabled' => 'nullable|boolean',
            'interpretations' => 'required_if:reference_type,interpretation|array|min:1',
            'interpretations.*.normal_min' => 'nullable|numeric',
            'interpretations.*.min_operator' => 'nullable|in:>=,>',
            'interpretations.*.normal_max' => 'nullable|numeric',
            'interpretations.*.max_operator' => 'nullable|in:<=,<',
            'interpretations.*.interpretation_label' => 'required_if:reference_type,interpretation|string|max:255',
            'interpretations.*.interpretation_flag' => 'nullable|in:normal,low,high,critical_low,critical_high,abnormal',
        ]);

        $referenceType = $request->input('reference_type');
        $normalMin = $request->input('normal_min');
        $normalMax = $request->input('normal_max');
        $textReference = $request->input('text_reference');
        $ageGroupLabel = $request->filled('age_group_label') ? trim($request->input('age_group_label')) : null;
        $rangeId = $request->input('range_id');

        $isTestScope = str_starts_with((string) $paramId, 'test-');
        if ($isTestScope) {
            $testId = str_replace('test-', '', (string) $paramId);
            $owner = Test::findOrFail($testId);
            if ($owner->test_type === 'manual_external') {
                throw ValidationException::withMessages([
                    'reference_type' => 'Reference ranges are not applicable to Manual / External tests.'
                ]);
            }
            $redirectTestId = $owner->id;
            $ownerCol = 'test_id';
        } else {
            $owner = TestParameter::findOrFail($paramId);
            $redirectTestId = $owner->test_id;
            $ownerCol = 'test_parameter_id';
        }

        if ($request->has('auto_interpretation_enabled')) {
            $owner->update([
                'auto_interpretation_enabled' => $request->boolean('auto_interpretation_enabled'),
            ]);
        }

        if ($referenceType === 'interpretation') {
            $rows = array_values($request->input('interpretations', []));
            $validation = InterpretationService::validateIntervals($rows);
            if (!empty($validation['errors'])) {
                throw ValidationException::withMessages([
                    'interpretations' => $validation['errors'],
                ]);
            }

            $replaceIds = collect($request->input('replace_range_ids', []))
                ->merge($rangeId ? [$rangeId] : [])
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            // Check overlap with any existing interpretation ranges in the same demographic scope not being replaced
            $existingScopeQuery = ReferenceRange::where($ownerCol, $owner->id)
                ->where('reference_type', 'interpretation')
                ->where('gender', $request->input('gender'))
                ->where('age_min', $request->input('age_min'))
                ->where('age_max', $request->input('age_max'))
                ->where('age_group_label', $ageGroupLabel);
            if (!empty($replaceIds)) {
                $existingScopeQuery->whereNotIn('id', $replaceIds);
            }
            $existingScopeRows = $existingScopeQuery->get();

            foreach ($rows as $rowIdx => $newRow) {
                foreach ($existingScopeRows as $existingRow) {
                    if (InterpretationService::intervalsOverlap($newRow, $existingRow->toArray())) {
                        throw ValidationException::withMessages([
                            'interpretations' => [
                                'Row #' . ($rowIdx + 1) . ' (' . InterpretationService::formatInterval($newRow)
                                . ') overlaps with existing interpretation "' . $existingRow->formatted_range . '".',
                            ],
                        ]);
                    }
                }
            }

            DB::transaction(function () use ($ownerCol, $owner, $request, $ageGroupLabel, $rows, $replaceIds) {
                if (!empty($replaceIds)) {
                    ReferenceRange::where($ownerCol, $owner->id)
                        ->whereIn('id', $replaceIds)
                        ->delete();
                }

                foreach ($rows as $idx => $row) {
                    $hasMin = isset($row['normal_min']) && $row['normal_min'] !== '' && $row['normal_min'] !== null;
                    $hasMax = isset($row['normal_max']) && $row['normal_max'] !== '' && $row['normal_max'] !== null;

                    ReferenceRange::create([
                        'test_id' => $ownerCol === 'test_id' ? $owner->id : null,
                        'test_parameter_id' => $ownerCol === 'test_parameter_id' ? $owner->id : null,
                        'gender' => $request->input('gender'),
                        'age_group_label' => $ageGroupLabel,
                        'age_min' => $request->input('age_min'),
                        'age_max' => $request->input('age_max'),
                        'reference_type' => 'interpretation',
                        'normal_min' => $hasMin ? $row['normal_min'] : null,
                        'min_operator' => $hasMin ? ($row['min_operator'] ?? '>=') : null,
                        'normal_max' => $hasMax ? $row['normal_max'] : null,
                        'max_operator' => $hasMax ? ($row['max_operator'] ?? '<=') : null,
                        'critical_low' => $request->input('critical_low'),
                        'critical_high' => $request->input('critical_high'),
                        'text_reference' => null,
                        'interpretation_label' => trim((string) $row['interpretation_label']),
                        'interpretation_flag' => !empty($row['interpretation_flag']) ? $row['interpretation_flag'] : null,
                        'sort_order' => $idx,
                    ]);
                }
            });

            $redirect = redirect()->route('tests.show', $redirectTestId)
                ->with('success', 'Interpretation ranges configured successfully.');
            if (!empty($validation['warnings'])) {
                $redirect->with('warning', implode(' ', $validation['warnings']));
            }
            return $redirect;
        }

        if ($referenceType === 'between') {
            if ($normalMin !== null && $normalMax !== null && $normalMin > $normalMax) {
                throw ValidationException::withMessages([
                    'normal_min' => 'Minimum value must not be greater than maximum value.'
                ]);
            }
        } elseif ($referenceType === 'less_than' || $referenceType === 'less_than_equal') {
            $normalMin = null;
            $textReference = null;
        } elseif ($referenceType === 'greater_than' || $referenceType === 'greater_than_equal') {
            $normalMax = null;
            $textReference = null;
        } elseif ($referenceType === 'text') {
            $normalMin = null;
            $normalMax = null;
        }

        $attributes = [
            'test_id' => $ownerCol === 'test_id' ? $owner->id : null,
            'test_parameter_id' => $ownerCol === 'test_parameter_id' ? $owner->id : null,
            'gender' => $request->input('gender'),
            'age_group_label' => $ageGroupLabel,
            'age_min' => $request->input('age_min'),
            'age_max' => $request->input('age_max'),
            'reference_type' => $referenceType,
            'normal_min' => $normalMin,
            'min_operator' => null,
            'normal_max' => $normalMax,
            'max_operator' => null,
            'critical_low' => $request->input('critical_low'),
            'critical_high' => $request->input('critical_high'),
            'text_reference' => $textReference,
            'interpretation_label' => null,
            'interpretation_flag' => null,
            'sort_order' => 0,
        ];

        if ($rangeId) {
            $range = ReferenceRange::where('id', $rangeId)->where($ownerCol, $owner->id)->firstOrFail();
            $range->update($attributes);
        } else {
            ReferenceRange::create($attributes);
        }

        return redirect()->route('tests.show', $redirectTestId)->with('success', 'Reference range configured successfully.');
    }

    public function deleteReferenceRange($rangeId)
    {
        $this->authorize('settings.edit');

        $range = ReferenceRange::findOrFail($rangeId);
        $testId = $range->test_id;
        if (!$testId && $range->parameter) {
            $testId = $range->parameter->test_id;
        }

        $range->delete();

        return redirect()->route('tests.show', $testId)->with('success', 'Reference range deleted successfully.');
    }

    // Generate and download laboratory test price list as PDF
    public function downloadPriceList(Request $request)
    {
        $this->authorize('settings.view');

        $data = $this->getPriceListExportData($request);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.price_list', $data)->setPaper('a4', 'portrait');

        return $pdf->download($data['filePrefix'] . '.pdf');
    }

    // Generate and download laboratory test price list as Excel (.xlsx)
    public function exportPriceListExcel(Request $request)
    {
        $this->authorize('settings.view');

        $data = $this->getPriceListExportData($request);

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\TestPriceListExport(
                tests: $data['tests'],
                labName: $data['labName'],
                exportDate: $data['exportDate'],
                currencySymbol: $data['currencySymbol'],
                filterSummary: $data['filterSummary'],
            ),
            $data['filePrefix'] . '.xlsx'
        );
    }

    private function getPriceListExportData(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status');

        $query = Test::query()->with('testDepartment');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('test_code', 'like', "%{$search}%")
                  ->orWhere('test_name', 'like', "%{$search}%");
            });
        }

        if ($status === 'inactive') {
            $query->where('is_active', false);
        } elseif ($status === 'all') {
            // Include both active and inactive when explicitly requested
        } else {
            // Default to active tests (preserving previous price list behavior)
            $query->where('is_active', true);
        }

        $tests = $query->get()->sortBy([
            fn ($a, $b) => strcmp($a->testDepartment->name ?? 'General', $b->testDepartment->name ?? 'General'),
            fn ($a, $b) => strcmp($a->test_name, $b->test_name),
        ])->values();

        $rawShortCode = (string) \App\Models\Setting::get('lab_short_name', '');
        $sanitizedShortCode = strtoupper((string) preg_replace('/[^A-Za-z0-9_-]/', '', trim($rawShortCode)));
        if ($sanitizedShortCode === '') {
            $sanitizedShortCode = 'LAB';
        }

        $exportDate = date('Y-m-d');
        $filePrefix = "{$sanitizedShortCode}_Price_List_{$exportDate}";

        $filterParts = [];
        if ($search !== '') {
            $filterParts[] = "Search: \"{$search}\"";
        }
        if ($status === 'inactive') {
            $filterParts[] = 'Status: Inactive';
        } elseif ($status === 'active') {
            $filterParts[] = 'Status: Active';
        }

        $logoDataUri = null;
        $labLogo = \App\Models\Setting::get('lab_logo');
        if ($labLogo) {
            $logoPath = storage_path('app/public/' . ltrim($labLogo, '/'));
            if (is_file($logoPath)) {
                $mime = mime_content_type($logoPath) ?: 'image/png';
                $logoDataUri = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($logoPath));
            }
        }

        return [
            'tests' => $tests,
            'labName' => (string) \App\Models\Setting::get('lab_name', 'Barak Pathology Lab'),
            'labAddress' => (string) \App\Models\Setting::get('lab_address', ''),
            'labPhone' => (string) \App\Models\Setting::get('lab_phone', ''),
            'labEmail' => (string) \App\Models\Setting::get('lab_email', ''),
            'currencySymbol' => (string) \App\Models\Setting::get('currency_symbol', '₹'),
            'logoDataUri' => $logoDataUri,
            'exportDate' => $exportDate,
            'generatedAt' => date('d-M-Y H:i'),
            'filterSummary' => empty($filterParts) ? null : implode(', ', $filterParts),
            'filePrefix' => $filePrefix,
        ];
    }

    public function addSection(Request $request, $id)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'display_order' => 'nullable|integer',
        ]);

        $test = Test::findOrFail($id);

        $nextSort = ReportSection::where('test_id', $test->id)->max('display_order') + 1;

        ReportSection::create([
            'test_id' => $test->id,
            'name' => $request->input('name'),
            'code' => $request->input('code') ?: strtoupper(str_replace(' ', '_', $request->input('name'))),
            'display_order' => $request->input('display_order') ?? $nextSort,
            'status' => 'active',
        ]);

        return redirect()->route('tests.show', $test->id)->with('success', 'Report section added successfully.');
    }

    public function updateSection(Request $request, $sectionId)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50',
            'display_order' => 'required|integer',
        ]);

        $section = ReportSection::findOrFail($sectionId);
        $section->update([
            'name' => $request->input('name'),
            'code' => $request->input('code'),
            'display_order' => $request->input('display_order'),
        ]);

        return redirect()->route('tests.show', $section->test_id)->with('success', 'Report section updated successfully.');
    }

    public function deleteSection(Request $request, $sectionId)
    {
        $this->authorize('settings.edit');

        $section = ReportSection::findOrFail($sectionId);
        
        // Dissociate parameters
        TestParameter::where('report_section_id', $section->id)->update(['report_section_id' => null]);
        
        $testId = $section->test_id;
        $section->delete();

        return redirect()->route('tests.show', $testId)->with('success', 'Report section deleted successfully.');
    }

    public function reorderSections(Request $request)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:report_sections,id',
        ]);

        $ids = $request->input('ids');
        
        DB::transaction(function () use ($ids) {
            foreach ($ids as $index => $id) {
                ReportSection::where('id', $id)->update(['display_order' => $index + 1]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Sections order updated.']);
    }

    // ============================================================
    // MATRIX COLUMNS CRUD (for report_type = 'matrix')
    // ============================================================

    public function addMatrixColumn(Request $request, $id)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'header_name' => 'required|string|max:50',
            'display_order' => 'nullable|integer',
        ]);

        $test = Test::findOrFail($id);
        $nextOrder = MatrixColumn::where('test_id', $test->id)->max('display_order') + 1;

        MatrixColumn::create([
            'test_id' => $test->id,
            'header_name' => $request->input('header_name'),
            'display_order' => $request->input('display_order') ?? $nextOrder,
            'status' => 'active',
        ]);

        return redirect()->route('tests.show', $test->id)->with('success', 'Dilution ratio added.');
    }

    public function updateMatrixColumn(Request $request, $colId)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'header_name' => 'required|string|max:50',
            'display_order' => 'nullable|integer',
        ]);

        $col = MatrixColumn::findOrFail($colId);
        $col->update([
            'header_name' => $request->input('header_name'),
            'display_order' => $request->input('display_order') ?? $col->display_order,
        ]);

        return redirect()->route('tests.show', $col->test_id)->with('success', 'Dilution ratio updated.');
    }

    public function deleteMatrixColumn(Request $request, $colId)
    {
        $this->authorize('settings.edit');

        $col = MatrixColumn::findOrFail($colId);
        $testId = $col->test_id;
        $col->delete();

        return redirect()->route('tests.show', $testId)->with('success', 'Dilution ratio deleted.');
    }

    public function reorderMatrixColumns(Request $request)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:matrix_columns,id',
        ]);

        $ids = $request->input('ids');

        DB::transaction(function () use ($ids) {
            foreach ($ids as $index => $id) {
                MatrixColumn::where('id', $id)->update(['display_order' => $index + 1]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Column order updated.']);
    }
}
