<?php

namespace App\Http\Controllers;

use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Result;
use App\Models\ResultVersion;
use App\Models\ReferenceRange;
use App\Services\InterpretationService;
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

    /**
     * Helper to resolve Date From and Date To range from request.
     */
    protected function resolveDateRange(Request $request): array
    {
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        if (!$dateFrom && !$dateTo) {
            $legacyDate = $request->input('date');
            if ($legacyDate === 'all') {
                return [null, null];
            } elseif ($legacyDate) {
                return [$legacyDate, $legacyDate];
            }
            $today = now()->toDateString();
            return [$today, $today];
        }

        if ($dateFrom && !$dateTo) {
            $dateTo = $dateFrom;
        } elseif (!$dateFrom && $dateTo) {
            $dateFrom = $dateTo;
        }

        return [$dateFrom, $dateTo];
    }

    /**
     * Build base query for date-wise orders matching date range & status filter.
     */
    protected function buildOrdersQuery(?string $dateFrom, ?string $dateTo, string $statusFilter, ?string $search = null)
    {
        $query = LabOrder::with(['patient', 'orderTests.test'])
            ->whereNotIn('status', ['cancelled']);

        if ($dateFrom && $dateTo) {
            $query->where(function($q) use ($dateFrom, $dateTo) {
                $q->where(function($dq) use ($dateFrom, $dateTo) {
                    $dq->whereDate('registered_at', '>=', $dateFrom)
                       ->whereDate('registered_at', '<=', $dateTo);
                })->orWhere(function($sq) use ($dateFrom, $dateTo) {
                    $sq->whereNull('registered_at')
                       ->whereDate('created_at', '>=', $dateFrom)
                       ->whereDate('created_at', '<=', $dateTo);
                });
            });
        } elseif ($dateFrom) {
            $query->where(function($q) use ($dateFrom) {
                $q->whereDate('registered_at', '>=', $dateFrom)
                  ->orWhere(function($sq) use ($dateFrom) {
                      $sq->whereNull('registered_at')->whereDate('created_at', '>=', $dateFrom);
                  });
            });
        } elseif ($dateTo) {
            $query->where(function($q) use ($dateTo) {
                $q->whereDate('registered_at', '<=', $dateTo)
                  ->orWhere(function($sq) use ($dateTo) {
                      $sq->whereNull('registered_at')->whereDate('created_at', '<=', $dateTo);
                  });
            });
        }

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

        if ($statusFilter === 'corrections') {
            $query->whereHas('orderTests', function($q) {
                $q->where('result_status', 'correction_required')
                  ->whereHas('test', fn($t) => $t->where('test_type', '!=', 'manual_external'));
            });
        } elseif ($statusFilter === 'manual_external') {
            $query->whereHas('orderTests', function($q) {
                $q->whereHas('test', fn($t) => $t->where('test_type', 'manual_external'))
                  ->where('result_status', 'pending');
            });
        } elseif ($statusFilter === 'all_active') {
            $query->whereNotIn('status', ['released', 'verified'])
                  ->whereHas('orderTests', function($q) {
                      $q->whereNotIn('result_status', ['cancelled'])
                        ->whereHas('test', fn($t) => $t->where('test_type', '!=', 'manual_external'));
                  });
        } elseif ($statusFilter === 'all') {
            $query->whereHas('orderTests', function($q) {
                $q->whereNotIn('result_status', ['cancelled'])
                  ->whereHas('test', fn($t) => $t->where('test_type', '!=', 'manual_external'));
            });
        } else {
            // Default: 'pending' (orders requiring structured result entry, excluding pure manual/external tests)
            $query->whereNotIn('status', ['released', 'verified'])
                  ->whereHas('orderTests', function($q) {
                      $q->whereNotIn('result_status', ['cancelled', 'verified'])
                        ->whereHas('test', fn($t) => $t->where('test_type', '!=', 'manual_external'))
                        ->where(function($sq) {
                            $sq->whereIn('result_status', ['pending', 'sample_collected', 'processing', 'correction_required', 'submitted'])
                               ->orWhereNull('result_status');
                        });
                  });
        }

        return $query->latest();
    }

    /**
     * LIS Result Entry main page with date range picker, searchable cascading dropdown, and direct form rendering.
     */
    public function entry(Request $request, $orderId = null)
    {
        $this->authorize('results.enter');

        $search = $request->input('search');
        $statusFilter = $request->input('status', $request->input('filter', 'pending'));
        [$dateFrom, $dateTo] = $this->resolveDateRange($request);

        $targetOrderId = $orderId ?: $request->input('order_id');
        $order = null;

        // Retrieve orders for the selector dropdown
        $orders = $this->buildOrdersQuery($dateFrom, $dateTo, $statusFilter, $search)->get();

        // If no specific order was requested, automatically select the first pending order directly
        if (!$targetOrderId && $orders->isNotEmpty()) {
            $targetOrderId = $orders->first()->id;
        }

        if ($targetOrderId) {
            $order = LabOrder::with([
                'patient',
                'referralPartner',
                'orderTests.test.testDepartment',
                'orderTests.test.matrixColumns',
                'orderTests.test.activeResultOptions',
                'orderTests.test.calculators.sources',
                'orderTests.test.calculators.targetParameter',
                'orderTests.test.parameters.parameterTest.referenceRanges',
                'orderTests.test.parameters.parameterTest.activeResultOptions',
                'orderTests.results.parameter.parameterTest.activeResultOptions',
                'orderTests.results.parameter.resultOptions',
                'orderTests.results.parameter.reportSection',
                'orderTests.results.matrixColumn',
                'orderTests.results.orderTest.test.activeResultOptions',
                'orderTests.results.calculator',
            ])->find($targetOrderId);

            if ($order) {
                if ($order->status === 'cancelled') {
                    return redirect()->route('orders.show', $order->id)->with('error', 'This Test Request has been cancelled.');
                }

                $activeTests = $order->orderTests->where('result_status', '!=', 'cancelled');
                $structuredTests = $activeTests->filter(function($ot) {
                    return $ot->test && $ot->test->test_type !== 'manual_external';
                });

                if ($structuredTests->isEmpty()) {
                    if ($orderId) {
                        return redirect()->route('orders.show', $order->id)->with('info', 'This test request only contains manual/external diagnostic tests, which do not require structured parameter entry.');
                    }
                    $order = null;
                } else {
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
                                            'order_test_id'     => $ot->id,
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
                            $ot->load('results.parameter', 'results.matrixColumn');
                        }
                    }

                    // Ensure active order is present in the orders dropdown
                    if (!$orders->contains('id', $order->id)) {
                        $orders->prepend($order);
                    }
                }
            }
        }

        $selectedDate = $dateFrom;
        $isEditMode = false;
        $isAmendmentMode = false;
        $disciplineGroups = collect();

        if ($order) {
            $isAmendmentMode = in_array($order->status, ['verified', 'released'], true);
            $hasEnteredAny = $order->orderTests
                ->where('result_status', '!=', 'cancelled')
                ->contains(fn ($ot) => in_array($ot->result_status, ['submitted', 'correction_required', 'verified'], true)
                    || $ot->results->contains(fn ($r) => $r->entered_at !== null || ($r->value !== null && $r->value !== '')));
            $isEditMode = ($orderId !== null && $hasEnteredAny) || $isAmendmentMode || in_array($order->status, ['processing', 'resulted', 'verified', 'released'], true);

            $disciplineGroups = $order->orderTests
                ->groupBy(function ($ot) {
                    return $ot->test?->testDepartment?->name ?: 'General Diagnostics';
                });
        }

        return view('laboratory.result_entry', compact(
            'order',
            'orders',
            'dateFrom',
            'dateTo',
            'selectedDate',
            'statusFilter',
            'search',
            'isEditMode',
            'isAmendmentMode',
            'disciplineGroups'
        ));
    }

    /**
     * Alias for direct order editing (backward-compatible with results.edit route).
     */
    public function editResult(Request $request, $orderId)
    {
        return $this->entry($request, $orderId);
    }

    /**
     * AJAX endpoint returning JSON list of orders for cascading date/status filter changes.
     */
    public function getOrdersAjax(Request $request)
    {
        $this->authorize('results.enter');

        [$dateFrom, $dateTo] = $this->resolveDateRange($request);
        $statusFilter = $request->input('status', $request->input('filter', 'pending'));
        $search = $request->input('search');

        $orders = $this->buildOrdersQuery($dateFrom, $dateTo, $statusFilter, $search)->get();

        $data = $orders->map(function ($o) use ($dateFrom, $dateTo, $statusFilter) {
            $ageDisplay = $o->patient ? $o->patient->getAgeDisplayOn($o->created_at) : 'N/A';
            $gender = ucfirst($o->patient->gender ?? '-');
            $patientName = $o->patient->name ?? 'Unknown Patient';
            $label = "{$o->order_number} – {$patientName} ({$ageDisplay}, {$gender})";

            $isManualOnly = $o->orderTests->where('result_status', '!=', 'cancelled')->every(function($ot) {
                return $ot->test && $ot->test->test_type === 'manual_external';
            });

            $testsSummary = $o->orderTests->map(fn($ot) => $ot->test->test_code ?? $ot->test->test_name ?? '')->filter()->implode(', ');

            return [
                'id' => $o->id,
                'order_number' => $o->order_number,
                'patient_name' => $patientName,
                'label' => $label,
                'age_gender' => "{$ageDisplay} / {$gender}",
                'tests_summary' => $testsSummary,
                'status' => $o->status,
                'is_manual_only' => $isManualOnly,
                'url' => route('results.edit', $o->id) . "?date_from={$dateFrom}&date_to={$dateTo}&status={$statusFilter}",
            ];
        });

        return response()->json([
            'success' => true,
            'count' => $data->count(),
            'orders' => $data,
        ]);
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

    /**
     * AJAX auto-save draft results with concurrency protection (never submits or releases).
     */
    public function saveDraftAjax(Request $request, $orderId)
    {
        $this->authorize('results.enter');

        $order = LabOrder::with([
            'patient',
            'orderTests.test.calculators.sources',
            'orderTests.results.parameter.parameterTest.referenceRanges',
            'orderTests.results.parameter.referenceRanges',
            'orderTests.results.orderTest.test.referenceRanges',
        ])->findOrFail($orderId);

        if ($order->status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'Drafts cannot be saved for a cancelled request.',
            ], 422);
        }

        if (in_array($order->status, ['verified', 'released'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Finalized or released results require an authorized amendment submission rather than draft auto-save.',
            ], 422);
        }

        $expectedUpdatedAt = $request->input('expected_updated_at');
        $currentUpdatedAt = $order->updated_at ? $order->updated_at->toIso8601String() : null;
        if ($expectedUpdatedAt && $currentUpdatedAt && $expectedUpdatedAt !== $currentUpdatedAt && !$request->boolean('force_overwrite')) {
            return response()->json([
                'success' => false,
                'conflict' => true,
                'message' => 'Another technician modified this request since you opened it. Please reload or confirm overwrite.',
                'server_updated_at' => $currentUpdatedAt,
            ], 409);
        }

        $request->validate([
            'results' => 'nullable|array',
            'results.*.value' => 'nullable|string|max:100',
            'results.*.custom_value' => 'nullable|string|max:100',
            'results.*.comment' => 'nullable|string|max:255',
            'results.*.result_format_mode' => 'nullable|string|in:auto,force_bold,force_regular',
            'results.*.flag_override' => 'nullable|string|in:normal,low,high,critical_low,critical_high',
            'results.*.flag_override_reason' => 'nullable|string|max:255',
            'test_comments' => 'nullable|array',
            'test_comments.*' => 'nullable|string|max:2000',
        ]);

        $submittedResults = $request->input('results', []);
        $allowedResultIds = $order->orderTests->pluck('results')->flatten()->pluck('id')->map(fn ($id) => (string) $id)->all();
        if (array_diff(array_map('strval', array_keys($submittedResults)), $allowedResultIds)) {
            return response()->json([
                'success' => false,
                'message' => 'One or more results do not belong to this test request.',
            ], 422);
        }

        $updatedFlags = [];

        DB::transaction(function () use ($request, $order, $submittedResults, &$updatedFlags) {
            $patient = $order->patient;
            $gender = $patient ? ($patient->gender ?: 'all') : 'all';
            $ageDetail = $patient ? $patient->getAgeDetailOn($order->created_at) : ['years' => 0];
            $age = $ageDetail['years'];

            $hasFormatModeCol = \Illuminate\Support\Facades\Schema::hasColumn('results', 'result_format_mode');

            foreach ($submittedResults as $resultId => $data) {
                $result = Result::with(['parameter.parameterTest.referenceRanges', 'parameter.referenceRanges', 'orderTest.test.referenceRanges'])->find($resultId);
                if (!$result || $result->orderTest?->result_status === 'cancelled') {
                    continue;
                }

                $rawVal = $data['value'] ?? null;
                if ($rawVal === '__CUSTOM__') {
                    $rawVal = $data['custom_value'] ?? null;
                }
                $newValue = ($rawVal !== null && trim((string) $rawVal) !== '') ? trim((string) $rawVal) : null;

                $predefinedOptions = $result->getPredefinedOptions();
                if ($result->result_type === 'text' && $predefinedOptions->isNotEmpty() && $newValue !== null && !$result->allowsCustomText()) {
                    $allowedValues = $predefinedOptions->pluck('option_value')->toArray();
                    if (!in_array($newValue, $allowedValues, true) && $newValue !== $result->value) {
                        continue;
                    }
                }

                $flagData = $this->evaluateReferenceRangeFlag($result, $newValue, $gender, $age);
                $payload = [
                    'value' => $newValue,
                    'flag' => $flagData['flag'],
                    'normal_range' => $flagData['normal_range'],
                    'interpretation' => $flagData['interpretation'],
                    'interpretation_conflict' => $flagData['interpretation_conflict'],
                    'entered_by' => Auth::id(),
                ];

                if ($hasFormatModeCol && isset($data['result_format_mode']) && in_array($data['result_format_mode'], ['auto', 'force_bold', 'force_regular'], true)) {
                    $payload['result_format_mode'] = $data['result_format_mode'];
                }
                if (array_key_exists('comment', $data)) {
                    $payload['comment'] = $data['comment'];
                }

                $result->update($payload);
                $updatedFlags[$result->id] = $flagData['flag'];
            }

            $submittedComments = $request->input('test_comments', []);
            foreach ($order->orderTests as $ot) {
                if ($ot->result_status === 'cancelled' || ($ot->test && $ot->test->test_type === 'manual_external')) {
                    continue;
                }
                if (array_key_exists($ot->id, $submittedComments)) {
                    $ot->update(['comments' => $submittedComments[$ot->id]]);
                }
            }

            $order->touch();
        });

        $freshOrder = $order->fresh();
        $tz = \App\Services\PaymentService::getTimezone();

        return response()->json([
            'success' => true,
            'saved_at' => now($tz)->format('h:i:s A'),
            'updated_at' => $freshOrder->updated_at ? $freshOrder->updated_at->toIso8601String() : null,
            'flags' => $updatedFlags,
        ]);
    }

    /**
     * Retrieve previous authorized patient results for comparison (on demand).
     */
    public function getPreviousResultsAjax(Request $request, $orderId)
    {
        $this->authorize('results.enter');

        $order = LabOrder::with(['patient', 'orderTests.results.parameter'])->findOrFail($orderId);
        if (!$order->patient_id) {
            return response()->json(['success' => true, 'history' => []]);
        }

        $testId = $request->input('test_id');
        $paramId = $request->input('test_parameter_id');
        $currentUnit = trim((string) $request->input('unit', ''));

        $previousResults = Result::with(['orderTest.labOrder', 'orderTest.test', 'parameter'])
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->whereHas('orderTest', function ($q) use ($order, $testId) {
                $q->where('result_status', '!=', 'cancelled');
                if ($testId) {
                    $q->where('test_id', (int) $testId);
                }
                $q->whereHas('labOrder', function ($oq) use ($order) {
                    $oq->where('patient_id', $order->patient_id)
                       ->where('id', '!=', $order->id)
                       ->where('created_at', '<=', $order->created_at)
                       ->whereNotIn('status', ['cancelled']);
                });
            });

        if ($paramId) {
            $previousResults->where('test_parameter_id', (int) $paramId);
        }

        $matches = $previousResults->latest('id')->limit(10)->get();
        $tz = \App\Services\PaymentService::getTimezone();

        $formatted = $matches->filter(function ($res) use ($currentUnit) {
            $prevUnit = trim((string) ($res->display_unit ?? ''));
            if ($currentUnit !== '' && $prevUnit !== '' && strcasecmp($currentUnit, $prevUnit) !== 0) {
                return false;
            }
            return true;
        })->take(3)->map(function ($res) use ($tz) {
            $prevOrder = $res->orderTest?->labOrder;
            return [
                'order_number' => $prevOrder?->order_number ?? '—',
                'date' => $prevOrder?->created_at ? $prevOrder->created_at->copy()->timezone($tz)->format('d M Y, h:i A') : '—',
                'value' => $res->value,
                'unit' => $res->display_unit,
                'normal_range' => $res->normal_range,
                'flag' => $res->flag,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'history' => $formatted,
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

        if ($order->status === 'cancelled') {
            return redirect()->route('orders.show', $order->id)->with('error', 'Results cannot be entered for a cancelled request.');
        }

        $request->validate([
            'results' => 'required|array',
            'results.*.value' => 'nullable|string|max:100',
            'results.*.custom_value' => 'nullable|string|max:100',
            'results.*.comment' => 'nullable|string|max:255',
            'results.*.result_format_mode' => 'nullable|string|in:auto,force_bold,force_regular',
            'results.*.flag_override' => 'nullable|string|in:normal,low,high,critical_low,critical_high',
            'results.*.flag_override_reason' => 'nullable|string|max:255',
            'test_comments' => 'nullable|array',
            'test_comments.*' => 'nullable|string|max:2000',
        ]);

        // Never allow a result identifier from another request to be edited through
        // this order's entry form.
        $allowedResultIds = $order->orderTests->pluck('results')->flatten()->pluck('id')->map(fn ($id) => (string) $id)->all();
        if (array_diff(array_map('strval', array_keys($request->input('results', []))), $allowedResultIds)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'results' => 'One or more results do not belong to this test request.',
            ]);
        }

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
                $result = Result::with(['parameter.parameterTest', 'orderTest.test'])->findOrFail($resultId);
                $oldValue = $result->value;
                $rawVal = $data['value'] ?? null;
                if ($rawVal === '__CUSTOM__') {
                    $rawVal = $data['custom_value'] ?? null;
                }
                $newValue = ($rawVal !== null && trim($rawVal) !== '') ? trim($rawVal) : null;
                $isCalculated = false;
                $calcStatus = null;
                $calculatorId = null;

                // Server-side validation against predefined options when configured
                $predefinedOptions = $result->getPredefinedOptions();
                $hasPredefined = ($result->result_type === 'text') && $predefinedOptions->isNotEmpty();
                if ($hasPredefined && $newValue !== null) {
                    $allowsCustom = $result->allowsCustomText();
                    if (!$allowsCustom) {
                        $allowedValues = $predefinedOptions->pluck('option_value')->toArray();
                        $isHistorical = ($result->value !== null && $newValue === $result->value);
                        if (!$isHistorical && !in_array($newValue, $allowedValues, true)) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                "results.{$resultId}.value" => ["The selected value '{$newValue}' is not an authorized result option for {$result->display_name}."]
                            ]);
                        }
                    }
                }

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
                $oldFlag = $result->flag;
                $effectiveFlag = $flagData['flag'];
                $flagOverride = $data['flag_override'] ?? null;
                $flagOverrideReason = trim((string) ($data['flag_override_reason'] ?? ''));
                if ($flagOverride && in_array($flagOverride, ['normal', 'low', 'high', 'critical_low', 'critical_high'], true) && $flagOverride !== $flagData['flag']) {
                    if ($flagOverrideReason === '') {
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            "results.{$resultId}.flag_override_reason" => ["A reason is required when manually overriding the result flag for {$result->display_name}."],
                        ]);
                    }
                    $effectiveFlag = $flagOverride;
                }

                $formatMode = $data['result_format_mode'] ?? $result->result_format_mode ?? 'auto';
                if (!in_array($formatMode, ['auto', 'force_bold', 'force_regular'], true)) {
                    $formatMode = 'auto';
                }
                $oldFormatMode = $result->result_format_mode ?? 'auto';

                // Update result row
                $resultUpdateData = [
                    'value' => $newValue,
                    'flag' => $effectiveFlag,
                    'normal_range' => $flagData['normal_range'],
                    'interpretation' => $flagData['interpretation'],
                    'interpretation_conflict' => $flagData['interpretation_conflict'],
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

                if ($flagOverride && $effectiveFlag !== $flagData['flag'] && $oldFlag !== $effectiveFlag) {
                    ResultVersion::create([
                        'result_id' => $result->id,
                        'old_value' => 'flag:' . ($oldFlag ?? $flagData['flag']),
                        'new_value' => 'flag:' . $effectiveFlag,
                        'correction_reason' => 'Manual flag override: ' . $flagOverrideReason,
                        'corrected_by' => Auth::id(),
                    ]);
                }
            }

            // Update status & test-level comments of structured orderTests matching this order
            $submittedComments = $request->input('test_comments', []);
            foreach ($order->orderTests as $ot) {
                if ($ot->result_status === 'cancelled') {
                    continue;
                }
                // Exclude manual / external tests from transition to 'submitted'
                if ($ot->test && $ot->test->test_type === 'manual_external') {
                    continue;
                }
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

        if ($request->filled('date_from') || $request->filled('date_to') || $request->filled('date') || $request->filled('status')) {
            $redirectParams = [];
            if ($request->filled('date_from')) {
                $redirectParams['date_from'] = $request->input('date_from');
            }
            if ($request->filled('date_to')) {
                $redirectParams['date_to'] = $request->input('date_to');
            }
            if ($request->filled('date') && !isset($redirectParams['date_from'])) {
                $redirectParams['date'] = $request->input('date');
            }
            if ($request->filled('status')) {
                $redirectParams['status'] = $request->input('status');
            }
            return redirect()->route('results.entry', $redirectParams)
                ->with('success', 'Diagnostic results saved and submitted to Pathologist for verification.');
        }

        return redirect()->route('results.entry')
            ->with('success', 'Diagnostic results saved and submitted to Pathologist for verification.');
    }

    /**
     * Evaluate reference range flag and formatted range for a result value.
     */
    protected function evaluateReferenceRangeFlag($result, $value, string $gender, int $age): array
    {
        $flag = 'normal';
        $normalRange = $result->normal_range;
        $interpEval = InterpretationService::evaluateForResult($result, $value, $gender, $age);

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
                    if ($refType === 'interpretation') {
                        if ($interpEval['matched'] && !empty($interpEval['flag'])) {
                            $flag = $interpEval['flag'];
                        }
                    } elseif ($refType === 'less_than') {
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
        } elseif ($value !== null && $value !== '') {
            $range = $result->matchingRange($gender, $age);
            if ($range && $range->reference_type === 'text') {
                if (!empty($range->text_reference)) {
                    $flag = (strcasecmp(trim($value), trim($range->text_reference)) !== 0) ? 'abnormal' : 'normal';
                }
                $normalRange = $range->formatted_range;
            }
        }

        return [
            'flag' => $flag,
            'normal_range' => $normalRange,
            'interpretation' => $interpEval['label'] ?? null,
            'interpretation_conflict' => ($interpEval['status'] ?? '') === 'conflict',
        ];
    }
}
