<?php

namespace App\Http\Controllers;

use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Result;
use App\Models\ResultVersion;
use App\Models\ReferenceRange;
use App\Models\MatrixColumn;
use App\Models\CalculationProvenance;
use App\Models\LabCalculator;
use App\Services\CalculatorEngineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ResultController extends Controller
{
    protected CalculatorEngineService $calculatorEngine;

    public function __construct(CalculatorEngineService $calculatorEngine)
    {
        $this->calculatorEngine = $calculatorEngine;
    }

    // Search queue of orders needing results
    public function entry(Request $request)
    {
        $this->authorize('results.enter');

        $search = $request->input('search');
        $filter = $request->input('filter'); // corrections, pending

        $query = LabOrder::with(['patient', 'orderTests.test'])
            ->whereIn('status', ['pending', 'sample_collected', 'processing', 'resulted']);

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhereHas('patient', function($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%")
                        ->orWhere('patient_id', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%");
                  });
            });
        }

        if ($filter === 'corrections') {
            $query->whereHas('orderTests', function($q) {
                $q->where('result_status', 'correction_required');
            });
        }

        $perPage = (int)$request->input('per_page', 15);
        if (!in_array($perPage, [15, 25, 50, 100])) {
            $perPage = 15;
        }

        $orders = $query->latest()->paginate($perPage)->withQueryString();

        return view('laboratory.result_queue', compact('orders', 'search', 'filter'));
    }

    // Displays parameter fields for result inputs
    public function editResult($orderId)
    {
        $this->authorize('results.enter');

        $order = LabOrder::with([
            'patient',
            'referralPartner',
            'orderTests.test.testDepartment',
            'orderTests.test.matrixColumns',
            'orderTests.test.calculators.sources',
            'orderTests.test.calculators.targetParameter',
            'orderTests.test.parameters.parameterTest.referenceRanges',
            'orderTests.results.parameter.parameterTest',
            'orderTests.results.parameter.reportSection',
            'orderTests.results.matrixColumn',
            'orderTests.results.orderTest.test',
            'orderTests.results.calculator',
        ])
        ->find($orderId);

        if (!$order) {
            return redirect()->route('results.entry')->with('error', 'Test Request not found.');
        }

        if ($order->status === 'cancelled') {
            return redirect()->route('orders.show', $order->id)->with('error', 'This Test Request has been cancelled.');
        }

        if (in_array($order->status, ['released', 'verified'])) {
            if (auth()->user()->hasPermission('reports.view') || auth()->user()->hasRole('admin')) {
                return redirect()->route('reports.pdf', $order->id);
            }
            return redirect()->route('orders.show', $order->id)->with('info', 'This Test Request has already been verified and released.');
        }

        $activeTests = $order->orderTests->where('result_status', '!=', 'cancelled');
        if ($activeTests->isEmpty()) {
            return redirect()->route('orders.show', $order->id)->with('error', 'All tests in this request have been cancelled.');
        }

        // For matrix tests: auto-initialize missing antigen×column result rows
        foreach ($order->orderTests as $ot) {
            if ($ot->result_status === 'cancelled') {
                continue;
            }
            if (($ot->test->report_type ?? 'standard') === 'matrix') {
                $matrixCols  = $ot->test->matrixColumns;
                $parameters  = $ot->test->parameters()->where('is_active', true)->get();
                foreach ($parameters as $param) {
                    foreach ($matrixCols as $col) {
                        Result::firstOrCreate(
                            [
                                'order_test_id'    => $ot->id,
                                'test_parameter_id' => $param->id,
                                'matrix_column_id'  => $col->id,
                            ],
                            [
                                'value'      => null,
                                'unit'       => null,
                                'flag'       => 'normal',
                                'entered_by' => null,
                            ]
                        );
                    }
                }
                // Refresh results relation
                $ot->load('results.parameter', 'results.matrixColumn');
            }
        }

        return view('laboratory.result_entry', compact('order'));
    }

    /**
     * AJAX debounced auto-calculation for Technician Result Entry.
     */
    public function calculateAjax(Request $request, $orderId)
    {
        $this->authorize('results.enter');

        $order = LabOrder::with([
            'patient',
            'orderTests.test.calculators.sources',
            'orderTests.results.parameter.parameterTest.referenceRanges',
            'orderTests.results.parameter.referenceRanges',
            'orderTests.results.orderTest.test.referenceRanges',
        ])->findOrFail($orderId);

        if (in_array($order->status, ['released', 'cancelled', 'verified'])) {
            return response()->json([
                'success' => false,
                'message' => 'Results cannot be recalculated for a ' . $order->status . ' request.',
            ], 422);
        }

        $patient = $order->patient;
        $gender = $patient ? ($patient->gender ?: 'all') : 'all';
        $ageDetail = $patient ? $patient->getAgeDetailOn($order->created_at) : ['years' => 0];
        $age = $ageDetail['years'];

        $submittedResults = $request->input('results', []);
        $calculatedResults = [];

        foreach ($order->orderTests as $ot) {
            if ($ot->result_status === 'cancelled') {
                continue;
            }

            $test = $ot->test;
            if (!$test || $test->calculators->where('is_active', true)->isEmpty()) {
                continue;
            }

            // Build map of [parameter_id => entered_value] and [parameter_id => result_id]
            $paramValues = [];
            $paramToResult = [];

            foreach ($ot->results as $res) {
                if ($res->test_parameter_id) {
                    $pid = $res->test_parameter_id;
                    $paramToResult[$pid] = $res;
                    // Check if technician submitted a value in current payload
                    if (isset($submittedResults[$res->id]['value'])) {
                        $paramValues[$pid] = $submittedResults[$res->id]['value'];
                    } elseif ($res->value !== null) {
                        $paramValues[$pid] = $res->value;
                    } else {
                        $paramValues[$pid] = null;
                    }
                }
            }

            // Execute engine recalculation
            $calcOutputs = $this->calculatorEngine->recalculateTestCalculators($test->id, $paramValues);

            foreach ($calcOutputs as $targetParamId => $output) {
                if (isset($paramToResult[$targetParamId])) {
                    $targetResult = $paramToResult[$targetParamId];

                    $flagData = [
                        'flag' => 'normal',
                        'normal_range' => $targetResult->normal_range,
                    ];

                    if ($output['status'] === 'calculated' && is_numeric($output['formatted_value'])) {
                        $flagData = $this->evaluateReferenceRangeFlag(
                            $targetResult,
                            $output['formatted_value'],
                            $gender,
                            $age
                        );
                    }

                    $calculatedResults[$targetResult->id] = [
                        'result_id' => $targetResult->id,
                        'parameter_id' => $targetParamId,
                        'parameter_name' => $targetResult->display_name,
                        'status' => $output['status'],
                        'value' => $output['formatted_value'] ?? null,
                        'formatted_value' => $output['formatted_value'] ?? null,
                        'computed_value' => $output['computed_value'] ?? $output['value'] ?? null,
                        'flag' => $flagData['flag'],
                        'range_guide' => $flagData['normal_range'] ?: ($targetResult->normal_range ?? '—'),
                        'error_message' => $output['error_message'] ?? null,
                        'missing_parameters' => $output['missing_parameters'] ?? [],
                    ];
                }
            }
        }

        return response()->json([
            'success' => true,
            'request_seq' => $request->input('request_seq'),
            'calculated_results' => $calculatedResults,
        ]);
    }

    // Saves entered parameter results & triggers auto-flag comparative analysis
    public function storeResult(Request $request, $orderId)
    {
        $this->authorize('results.enter');

        $order = LabOrder::with(['patient', 'orderTests.test.calculators.sources', 'orderTests.results.parameter'])->find($orderId);
        if (!$order) {
            return redirect()->route('results.entry')->with('error', 'Test Request not found.');
        }

        if (in_array($order->status, ['released', 'cancelled', 'verified'])) {
            return redirect()->route('orders.show', $order->id)->with('error', 'Results cannot be entered for a ' . $order->status . ' request.');
        }

        $request->validate([
            'results' => 'required|array',
            'results.*.value' => 'nullable|string|max:100',
            'results.*.comment' => 'nullable|string|max:255',
            'results.*.result_format_mode' => 'nullable|string|in:auto,force_bold,force_regular',
            'test_comments' => 'nullable|array',
            'test_comments.*' => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($request, $order) {
            $patient = $order->patient;
            $gender = $patient ? ($patient->gender ?: 'all') : 'all';
            $ageDetail = $patient ? $patient->getAgeDetailOn($order->created_at) : ['years' => 0];
            $age = $ageDetail['years'];

            // 1. Authoritative server recalculation for all tests in the order
            $calculatedOutputsByResultId = [];

            foreach ($order->orderTests as $ot) {
                if ($ot->result_status === 'cancelled') {
                    continue;
                }
                $test = $ot->test;
                if (!$test || $test->calculators->where('is_active', true)->isEmpty()) {
                    continue;
                }

                $paramValues = [];
                $paramToResult = [];
                foreach ($ot->results as $res) {
                    if ($res->test_parameter_id) {
                        $pid = $res->test_parameter_id;
                        $paramToResult[$pid] = $res;
                        if (isset($request->results[$res->id]['value'])) {
                            $paramValues[$pid] = $request->results[$res->id]['value'];
                        } elseif ($res->value !== null) {
                            $paramValues[$pid] = $res->value;
                        } else {
                            $paramValues[$pid] = null;
                        }
                    }
                }

                $calcOutputs = $this->calculatorEngine->recalculateTestCalculators($test->id, $paramValues);
                foreach ($calcOutputs as $targetParamId => $output) {
                    if (isset($paramToResult[$targetParamId])) {
                        $calculatedOutputsByResultId[$paramToResult[$targetParamId]->id] = [
                            'output' => $output,
                            'calculator' => LabCalculator::find($output['calculator_id']),
                            'param_values' => $paramValues,
                        ];
                    }
                }
            }

            // 2. Persist submitted & calculated results
            static $hasFormatModeCol = null;
            static $hasCalcCol = null;
            static $hasProvenanceTable = null;

            if ($hasFormatModeCol === null) {
                $hasFormatModeCol = \Illuminate\Support\Facades\Schema::hasColumn('results', 'result_format_mode');
            }
            if ($hasCalcCol === null) {
                $hasCalcCol = \Illuminate\Support\Facades\Schema::hasColumn('results', 'is_calculated');
            }
            if ($hasProvenanceTable === null) {
                $hasProvenanceTable = \Illuminate\Support\Facades\Schema::hasTable('calculation_provenances');
            }

            foreach ($request->results as $resultId => $data) {
                $result = Result::with('parameter')->findOrFail($resultId);
                $oldValue = $result->value;
                $newValue = $data['value'] ?? null;
                $isCalculated = false;
                $calcStatus = null;
                $calculatorId = null;

                // If this parameter is governed by an active calculator, enforce server calculation
                if (isset($calculatedOutputsByResultId[$resultId])) {
                    $calcData = $calculatedOutputsByResultId[$resultId];
                    $calcOutput = $calcData['output'];
                    $calculator = $calcData['calculator'];

                    $isCalculated = true;
                    $calcStatus = $calcOutput['status'];
                    $calculatorId = $calcOutput['calculator_id'];

                    if ($calcOutput['status'] === 'calculated' && $calcOutput['formatted_value'] !== null) {
                        $newValue = $calcOutput['formatted_value'];
                    } elseif ($calcOutput['status'] === 'pending' || $calcOutput['status'] === 'error') {
                        // Do not keep stale calculated value if upstream inputs are missing/invalid
                        $newValue = null;
                    }

                    // Record Calculation Provenance log
                    if ($calculator && $hasProvenanceTable) {
                        CalculationProvenance::create([
                            'result_id' => $result->id,
                            'calculator_id' => $calculator->id,
                            'calculator_version' => $calculator->version,
                            'formula_snapshot' => $calculator->formula_expression,
                            'input_snapshots' => $calcOutput['inputs_used'] ?? [],
                            'calculated_value' => $newValue,
                            'status' => $calcOutput['status'] === 'calculated' ? 'success' : $calcOutput['status'],
                            'error_message' => $calcOutput['error_message'] ?? null,
                            'executed_by' => Auth::id(),
                            'executed_at' => now(),
                        ]);
                    }
                }

                // Reference ranges & flag evaluation
                $flagData = $this->evaluateReferenceRangeFlag($result, $newValue, $gender, $age);

                $formatMode = $data['result_format_mode'] ?? $result->result_format_mode ?? 'auto';
                if (!in_array($formatMode, ['auto', 'force_bold', 'force_regular'], true)) {
                    $formatMode = 'auto';
                }
                $oldFormatMode = $result->result_format_mode ?? 'auto';

                // Update result row
                $resultUpdateData = [
                    'value' => $newValue,
                    'flag' => $flagData['flag'],
                    'normal_range' => $flagData['normal_range'],
                    'entered_by' => Auth::id(),
                    'entered_at' => now(),
                ];

                if ($hasFormatModeCol) {
                    $resultUpdateData['result_format_mode'] = $formatMode;
                }
                if ($hasCalcCol) {
                    $resultUpdateData['is_calculated'] = $isCalculated;
                    $resultUpdateData['calculation_status'] = $calcStatus;
                    $resultUpdateData['calculator_id'] = $calculatorId;
                }

                if (isset($data['comment'])) {
                    $resultUpdateData['comment'] = $data['comment'];
                }
                $result->update($resultUpdateData);

                // Record correction audit version log if value was changed
                if ($oldValue !== null && $oldValue !== $newValue) {
                    ResultVersion::create([
                        'result_id' => $result->id,
                        'old_value' => $oldValue,
                        'new_value' => $newValue,
                        'correction_reason' => $request->correction_reason ?: ($isCalculated ? 'Recalculated by formula engine' : 'Revised result entry'),
                        'corrected_by' => Auth::id(),
                    ]);
                } elseif ($hasFormatModeCol && $oldFormatMode !== $formatMode) {
                    ResultVersion::create([
                        'result_id' => $result->id,
                        'old_value' => 'format_mode:' . $oldFormatMode,
                        'new_value' => 'format_mode:' . $formatMode,
                        'correction_reason' => 'Formatting override mode changed from ' . $oldFormatMode . ' to ' . $formatMode,
                        'corrected_by' => Auth::id(),
                    ]);
                }
            }

            // Update status & test-level comments of all orderTests matching this order
            $submittedComments = $request->input('test_comments', []);
            foreach ($order->orderTests as $ot) {
                $updatePayload = ['result_status' => 'submitted'];
                if (array_key_exists($ot->id, $submittedComments)) {
                    $updatePayload['comments'] = $submittedComments[$ot->id];
                }
                $ot->update($updatePayload);
            }

            // Transition main order state to 'processing'
            $order->update(['status' => 'processing']);

            // Create notification for pathologists
            $pathologists = \App\Models\User::whereHas('roles', function($q) {
                $q->where('slug', 'pathologist');
            })->get();

            foreach ($pathologists as $patho) {
                \App\Models\InAppNotification::create([
                    'user_id' => $patho->id,
                    'title' => 'Results Submitted',
                    'message' => 'Lab order ' . $order->order_number . ' has been submitted for verification.',
                    'action_url' => route('reports.verification') . '?order_id=' . $order->id,
                ]);
            }
        });

        return redirect()->route('results.entry')->with('success', 'Diagnostic results saved and submitted to Pathologist for verification.');
    }

    /**
     * Evaluate reference range flag and formatted range for a result value.
     */
    protected function evaluateReferenceRangeFlag($result, $value, string $gender, int $age): array
    {
        $flag = 'normal';
        $normalRange = $result->normal_range;

        if (is_numeric($value)) {
            $val = floatval($value);
            $range = $result->matchingRange($gender, $age);

            if ($range) {
                if ($range->critical_low !== null && $val <= floatval($range->critical_low)) {
                    $flag = 'critical_low';
                } elseif ($range->critical_high !== null && $val >= floatval($range->critical_high)) {
                    $flag = 'critical_high';
                } else {
                    $refType = $range->reference_type ?: 'between';
                    if ($refType === 'less_than') {
                        if ($val >= floatval($range->normal_max)) {
                            $flag = 'high';
                        }
                    } elseif ($refType === 'less_than_equal') {
                        if ($val > floatval($range->normal_max)) {
                            $flag = 'high';
                        }
                    } elseif ($refType === 'greater_than') {
                        if ($val <= floatval($range->normal_min)) {
                            $flag = 'low';
                        }
                    } elseif ($refType === 'greater_than_equal') {
                        if ($val < floatval($range->normal_min)) {
                            $flag = 'low';
                        }
                    } elseif ($refType === 'between') {
                        if ($range->normal_min !== null && $val < floatval($range->normal_min)) {
                            $flag = 'low';
                        } elseif ($range->normal_max !== null && $val > floatval($range->normal_max)) {
                            $flag = 'high';
                        }
                    }
                }
                $normalRange = $range->formatted_range;
            }
        }

        return [
            'flag' => $flag,
            'normal_range' => $normalRange,
        ];
    }
}
