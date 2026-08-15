<?php

namespace App\Http\Controllers;

use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Result;
use App\Models\ResultVersion;
use App\Models\ReferenceRange;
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

        $orders = $query->latest()->get();

        return view('laboratory.result_queue', compact('orders', 'search', 'filter'));
    }

    // Displays parameter fields for result inputs
    public function editResult($orderId)
    {
        $this->authorize('results.enter');

        $order = LabOrder::with(['patient', 'orderTests.test.parameters', 'orderTests.results.parameter'])
            ->whereIn('status', ['pending', 'sample_collected', 'processing', 'resulted'])
            ->findOrFail($orderId);

        return view('laboratory.result_entry', compact('order'));
    }

    // Saves entered parameter results & triggers auto-flag comparative analysis
    public function storeResult(Request $request, $orderId)
    {
        $this->authorize('results.enter');

        $request->validate([
            'results' => 'required|array',
            'results.*.value' => 'nullable|string|max:100',
            'results.*.comment' => 'nullable|string|max:255',
        ]);

        $order = LabOrder::findOrFail($orderId);

        DB::transaction(function () use ($request, $order) {
            $patient = $order->patient;
            $gender = $patient->gender ?: 'all';
            $age = $patient->age;

            foreach ($request->results as $resultId => $data) {
                $result = Result::with('parameter')->findOrFail($resultId);
                $oldValue = $result->value;
                $newValue = $data['value'];

                // Comparative reference ranges evaluation
                $flag = 'normal';
                
                if (is_numeric($newValue)) {
                    $val = floatval($newValue);
                    
                    // Fetch matching range configuration
                    $range = ReferenceRange::where('test_parameter_id', $result->test_parameter_id)
                        ->where(function($q) use ($gender) {
                            $q->where('gender', $gender)->orWhere('gender', 'all');
                        })
                        ->where(function($q) use ($age) {
                            $q->where(function($sq) use ($age) {
                                $sq->where('age_min', '<=', $age)->where('age_max', '>=', $age);
                            })->orWhere(function($sq) {
                                $sq->whereNull('age_min')->whereNull('age_max');
                            });
                        })
                        ->first();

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
                $result->update([
                    'value' => $newValue,
                    'flag' => $flag,
                    'comment' => $data['comment'],
                    'entered_by' => Auth::id(),
                    'entered_at' => now()
                ]);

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

            // Update status of all orderTests matching this order to 'submitted' for verifications
            foreach ($order->orderTests as $ot) {
                $ot->update(['result_status' => 'submitted']);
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
