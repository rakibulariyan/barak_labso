<?php

namespace App\Http\Controllers;

use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Result;
use App\Models\ResultVersion;
use App\Models\ReferenceRange;
use App\Models\MatrixColumn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ResultController extends Controller
{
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
            'orderTests.test.parameters.parameterTest.referenceRanges',
            'orderTests.results.parameter.parameterTest',
            'orderTests.results.parameter.reportSection',
            'orderTests.results.matrixColumn',
            'orderTests.results.orderTest.test'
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

    // Saves entered parameter results & triggers auto-flag comparative analysis
    public function storeResult(Request $request, $orderId)
    {
        $this->authorize('results.enter');

        $order = LabOrder::find($orderId);
        if (!$order) {
            return redirect()->route('results.entry')->with('error', 'Test Request not found.');
        }

        if (in_array($order->status, ['released', 'cancelled'])) {
            return redirect()->route('orders.show', $order->id)->with('error', 'Results cannot be entered for a ' . $order->status . ' request.');
        }

        $request->validate([
            'results' => 'required|array',
            'results.*.value' => 'nullable|string|max:100',
            'results.*.comment' => 'nullable|string|max:255',
            'test_comments' => 'nullable|array',
            'test_comments.*' => 'nullable|string|max:2000',
        ]);

        $order = LabOrder::findOrFail($orderId);

        DB::transaction(function () use ($request, $order) {
            $patient = $order->patient;
            $gender = $patient->gender ?: 'all';
            $ageDetail = $patient->getAgeDetailOn($order->created_at);
            $age = $ageDetail['years'];

            foreach ($request->results as $resultId => $data) {
                $result = Result::with('parameter')->findOrFail($resultId);
                $oldValue = $result->value;
                $newValue = $data['value'];

                // Comparative reference ranges evaluation
                $flag = 'normal';
                
                if (is_numeric($newValue)) {
                    $val = floatval($newValue);
                    
                    // Fetch matching range configuration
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

                        // Snapshot range limits on result row for the report template
                        $result->normal_range = $range->formatted_range;
                    }
                }

                // Update result row
                $resultUpdateData = [
                    'value' => $newValue,
                    'flag' => $flag,
                    'entered_by' => Auth::id(),
                    'entered_at' => now()
                ];
                if (isset($data['comment'])) {
                    $resultUpdateData['comment'] = $data['comment'];
                }
                $result->update($resultUpdateData);

                // Record correction audit version log if value is changed
                if ($oldValue !== null && $oldValue !== $newValue) {
                    ResultVersion::create([
                        'result_id' => $result->id,
                        'old_value' => $oldValue,
                        'new_value' => $newValue,
                        'correction_reason' => $request->correction_reason ?: 'Revised result entry',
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
}
