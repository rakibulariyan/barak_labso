<?php

namespace App\Http\Controllers;

use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Report;
use App\Models\ReportShare;
use App\Models\Result;
use App\Models\CalculationProvenance;
use App\Models\LabCalculator;
use App\Services\CalculatorEngineService;
use App\Services\ReportRenderingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class VerificationController extends Controller
{
    protected CalculatorEngineService $calculatorEngine;

    public function __construct(CalculatorEngineService $calculatorEngine)
    {
        $this->calculatorEngine = $calculatorEngine;
    }

    // Pathologist queue of orders awaiting verification
    public function verificationQueue(Request $request)
    {
        $this->authorize('reports.verify');

        $search = $request->input('search');

        $query = LabOrder::with(['patient', 'orderTests.test'])
            ->whereHas('orderTests', function($q) {
                $q->where('result_status', 'submitted');
            });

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

        $perPage = (int)$request->input('per_page', 15);
        if (!in_array($perPage, [15, 25, 50, 100])) {
            $perPage = 15;
        }

        $orders = $query->latest()->paginate($perPage)->withQueryString();

        return view('laboratory.verification_queue', compact('orders', 'search'));
    }

    // Load results review page
    public function review($orderId)
    {
        $this->authorize('reports.verify');

        $order = LabOrder::with([
            'patient',
            'orderTests.test.parameters',
            'orderTests.test.matrixColumns',
            'orderTests.test.reportSections',
            'orderTests.results.parameter.reportSection',
            'orderTests.results.matrixColumn',
        ])
        ->find($orderId);

        if (!$order) {
            return redirect()->route('reports.verification')->with('error', 'Test Request not found.');
        }

        if ($order->status === 'cancelled') {
            return redirect()->route('orders.show', $order->id)->with('error', 'This Test Request has been cancelled.');
        }

        if ($order->status === 'released') {
            if (auth()->user()->hasPermission('reports.view') || auth()->user()->hasRole('admin')) {
                return redirect()->route('reports.pdf', $order->id);
            }
            return redirect()->route('orders.show', $order->id)->with('info', 'This Test Request has already been verified and released.');
        }

        $activeStructuredTests = $order->orderTests
            ->where('result_status', '!=', 'cancelled')
            ->filter(fn($ot) => $ot->test && $ot->test->test_type !== 'manual_external');

        if ($activeStructuredTests->isEmpty()) {
            return redirect()->route('orders.show', $order->id)->with('info', 'This test request contains only manual/external diagnostic tests which are not verified via this queue.');
        }

        return view('laboratory.verification_review', compact('order'));
    }

    // Approve results and release report version PDF
    public function approve(Request $request, $orderId)
    {
        $this->authorize('reports.verify');

        $order = LabOrder::findOrFail($orderId);

        DB::transaction(function () use ($request, $order) {
            // Revalidate all calculated parameters authoritatively before report release
            $order->load(['orderTests.test.calculators.sources', 'orderTests.results.parameter']);
            foreach ($order->orderTests as $ot) {
                if ($ot->test && $ot->test->calculators->where('is_active', true)->isNotEmpty()) {
                    $paramValues = [];
                    $paramToResult = [];
                    foreach ($ot->results as $res) {
                        if ($res->test_parameter_id) {
                            $paramToResult[$res->test_parameter_id] = $res;
                            $paramValues[$res->test_parameter_id] = $res->value;
                        }
                    }

                    $calcOutputs = $this->calculatorEngine->recalculateTestCalculators($ot->test_id, $paramValues);
                    foreach ($calcOutputs as $targetParamId => $output) {
                        if (isset($paramToResult[$targetParamId])) {
                            $targetResult = $paramToResult[$targetParamId];
                            if ($output['status'] === 'calculated' && $output['formatted_value'] !== null) {
                                $targetResult->update([
                                    'value' => $output['formatted_value'],
                                    'is_calculated' => true,
                                    'calculation_status' => 'calculated',
                                    'calculator_id' => $output['calculator_id'],
                                ]);
                            }
                        }
                    }
                }
            }

            // Update orderTests status to verified for submitted structured pathology tests
            foreach ($order->orderTests as $ot) {
                if ($ot->result_status === 'submitted' && (!$ot->test || $ot->test->test_type !== 'manual_external')) {
                    $ot->update(['result_status' => 'verified']);
                }
            }

            // If there are still pending manual/external tests, keep order status as processing or set to verified if all active are verified
            $hasUnfinishedTests = $order->orderTests()
                ->where('result_status', '!=', 'cancelled')
                ->where('result_status', '!=', 'verified')
                ->exists();

            $order->update(['status' => $hasUnfinishedTests ? 'processing' : 'verified']);

            // Determine report version
            $existingReportsCount = Report::where('lab_order_id', $order->id)->count();
            $version = $existingReportsCount + 1;

            if ($existingReportsCount > 0) {
                // Set all older reports to superseded
                Report::where('lab_order_id', $order->id)->update(['status' => 'superseded']);
            }

            // Pathologist signature notes
            $comment = $request->input('pathologist_comment');

            // Storage filename
            $filename = 'reports/' . str_replace('/', '_', $order->order_number) . '_V' . $version . '.pdf';
            
            $tempReport = new Report([
                'version' => $version,
                'pathologist_comment' => $comment,
            ]);
            $tempReport->setRelation('verifier', Auth::user());

            $eligibleOrderTests = ReportRenderingService::getEligibleOrderTests($order);
            $pdf = ReportRenderingService::renderPdf($order, $tempReport, $eligibleOrderTests);

            // Save PDF to storage disk
            Storage::disk('public')->put($filename, $pdf->output());

            // Record report in database
            Report::create([
                'lab_order_id' => $order->id,
                'version' => $version,
                'status' => 'released',
                'file_path' => $filename,
                'verified_by' => Auth::id(),
                'verified_at' => now(),
                'released_by' => Auth::id(),
                'released_at' => now(),
                'pathologist_comment' => $comment,
            ]);

            // Release order status
            $order->update(['status' => 'released']);

            // Create notification for receptionist
            $receptionists = \App\Models\User::whereHas('roles', function($q) {
                $q->where('slug', 'receptionist');
            })->get();

            foreach ($receptionists as $recep) {
                \App\Models\InAppNotification::create([
                    'user_id' => $recep->id,
                    'title' => 'Report Released',
                    'message' => 'Pathology report version ' . $version . ' for order ' . $order->order_number . ' is ready for printing.',
                    'action_url' => route('reports.index'),
                ]);
            }
        });

        return redirect()->route('reports.verification')->with('success', 'LIS Results verified and Pathology Report released successfully.');
    }

    // Reject results and request correction
    public function requestCorrection(Request $request, $orderId)
    {
        $this->authorize('reports.verify');

        $request->validate([
            'rejection_notes' => 'required|string|max:500',
        ]);

        $order = LabOrder::findOrFail($orderId);

        DB::transaction(function () use ($request, $order) {
            // Update structured orderTests status back to correction_required
            foreach ($order->orderTests as $ot) {
                if ($ot->result_status === 'submitted' && (!$ot->test || $ot->test->test_type !== 'manual_external')) {
                    $ot->update(['result_status' => 'correction_required']);
                }
            }

            // Transition main order state back to processing/sample collected
            $order->update(['status' => 'sample_collected']);

            // Alert the lab technicians
            $technicians = \App\Models\User::whereHas('roles', function($q) {
                $q->where('slug', 'technician');
            })->get();

            foreach ($technicians as $tech) {
                \App\Models\InAppNotification::create([
                    'user_id' => $tech->id,
                    'title' => 'Correction Requested',
                    'message' => 'Pathologist requested correction for ' . $order->order_number . '. Note: ' . $request->rejection_notes,
                    'action_url' => route('results.entry') . '?filter=corrections',
                ]);
            }
        });

        return redirect()->route('reports.verification')->with('success', 'Rejection submitted. Technician has been notified to correct results.');
    }

    // List of final released reports
    public function reportsQueue(Request $request)
    {
        $this->authorize('reports.view');

        $search = trim((string) $request->input('search', ''));
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $versionFilter = $request->input('version');

        $query = LabOrder::with(['patient', 'currentReport'])
            ->withCount('shares')
            ->where('status', 'released')
            ->whereHas('currentReport');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('patient', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhere('patient_id', 'like', "%{$search}%")
                            ->orWhere('mobile', 'like', "%{$search}%");
                    });
            });
        }

        if ($dateFrom) {
            $query->whereHas('currentReport', function ($rq) use ($dateFrom) {
                $rq->whereDate('released_at', '>=', $dateFrom);
            });
        }

        if ($dateTo) {
            $query->whereHas('currentReport', function ($rq) use ($dateTo) {
                $rq->whereDate('released_at', '<=', $dateTo);
            });
        }

        if ($versionFilter !== null && $versionFilter !== '') {
            if ($versionFilter === 'amended') {
                $query->whereHas('currentReport', function ($rq) {
                    $rq->where('version', '>=', 2);
                });
            } elseif (is_numeric($versionFilter)) {
                $query->whereHas('currentReport', function ($rq) use ($versionFilter) {
                    $rq->where('version', (int) $versionFilter);
                });
            }
        }

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [15, 25, 50, 100])) {
            $perPage = 15;
        }

        $orders = $query->latest()->paginate($perPage)->withQueryString();

        $releasedTodayCount = LabOrder::where('status', 'released')
            ->whereHas('currentReport', fn ($q) => $q->whereDate('released_at', today()))
            ->count();

        $totalReleasedCount = LabOrder::where('status', 'released')
            ->whereHas('currentReport')
            ->count();

        $sharedTodayCount = ReportShare::whereDate('created_at', today())->count();

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'rows_html' => view('laboratory.partials.reports_table_rows', compact('orders'))->render(),
                'pagination_html' => view('components.pagination', ['paginator' => $orders, 'itemName' => 'reports'])->render(),
                'stats' => [
                    'released_today' => $releasedTodayCount,
                    'total_released' => $totalReleasedCount,
                    'shared_today' => $sharedTodayCount,
                    'filtered_total' => $orders->total(),
                ],
            ]);
        }

        return view('laboratory.reports_queue', compact(
            'orders',
            'search',
            'dateFrom',
            'dateTo',
            'versionFilter',
            'releasedTodayCount',
            'totalReleasedCount',
            'sharedTodayCount'
        ));
    }

    /**
     * Retrieve eligible released tests for Custom Print.
     */
    public function getEligibleTests(Request $request, $id)
    {
        $this->authorize('reports.view');

        $order = LabOrder::with(['patient', 'currentReport'])->findOrFail($id);

        if ($order->status === 'cancelled' || !in_array($order->status, ['released', 'verified'])) {
            return response()->json([
                'success' => false,
                'message' => 'Report is not eligible for printing because this test request is not released.',
            ], 422);
        }

        // Only show tests with completed/verified results that are eligible under released workflow
        $eligibleTests = ReportRenderingService::getEligibleOrderTests($order)
            ->map(function ($ot) {
                return [
                    'id' => $ot->id,
                    'test_id' => $ot->test_id,
                    'test_name' => $ot->test->test_name ?? 'Unnamed Test',
                    'test_code' => $ot->test->test_code ?: '—',
                    'department' => $ot->test->testDepartment->name ?? 'General Pathology',
                    'sample_type' => $ot->test->sample_type ?: '—',
                    'result_status' => $ot->result_status,
                    'results_count' => $ot->results()->count(),
                ];
            });

        return response()->json([
            'success' => true,
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'patient_name' => $order->patient ? $order->patient->name : 'Unknown Patient',
                'patient_id' => $order->patient ? $order->patient->patient_id : '—',
                'age_gender' => ($order->patient ? $order->patient->getAgeDisplayOn($order->created_at) : 'N/A') . ' / ' . ucfirst($order->patient->gender ?? '-'),
            ],
            'tests' => $eligibleTests,
        ]);
    }

    // Stream or download the immutable released PDF report
    public function printReport(Request $request, $id)
    {
        $this->authorize('reports.view');

        $order = LabOrder::findOrFail($id);

        // Fetch requested version or latest released report
        if ($request->has('version')) {
            $report = Report::where('lab_order_id', $order->id)
                ->where('version', $request->query('version'))
                ->first();
        } else {
            $report = Report::where('lab_order_id', $order->id)
                ->where('status', 'released')
                ->latest('version')
                ->first();
        }

        if (!$report) {
            abort(404, 'Report not released yet.');
        }

        $filename = 'Report_' . str_replace('/', '_', $order->order_number) . '_V' . $report->version . '.pdf';
        $disposition = ($request->query('action') === 'download') ? 'attachment' : 'inline';
        $headerStyleOverride = $request->query('header_style');

        // Check if custom subset of tests is requested
        $hasCustomParam = $request->has('test_ids') || $request->has('order_test_ids') || $request->exists('test_ids') || $request->exists('order_test_ids');
        $selectedTestIds = $request->input('test_ids', $request->input('order_test_ids'));
        $isCustomSubset = false;

        if ($hasCustomParam) {
            if (is_string($selectedTestIds)) {
                $selectedTestIds = array_filter(array_map('trim', explode(',', $selectedTestIds)));
            } elseif (is_array($selectedTestIds)) {
                $selectedTestIds = array_filter($selectedTestIds);
            } else {
                $selectedTestIds = [];
            }

            if (empty($selectedTestIds)) {
                abort(422, 'Please select at least one test to print.');
            }

            $eligibleOrderTests = ReportRenderingService::getEligibleOrderTests($order, $selectedTestIds);
            $isCustomSubset = true;
            $filename = 'Report_' . str_replace('/', '_', $order->order_number) . '_V' . $report->version . '_Custom.pdf';
        } else {
            $eligibleOrderTests = ReportRenderingService::getEligibleOrderTests($order);
        }

        // Shared report-rendering pipeline for both Print All and Custom Print
        $pdf = ReportRenderingService::renderPdf($order, $report, $eligibleOrderTests, $headerStyleOverride);
        $pdfOutput = $pdf->output();

        // Only persist master PDF to disk if this is the default full generation (no custom subset, no header_style override)
        if (!$isCustomSubset && !$headerStyleOverride) {
            $filePath = $report->file_path ?: ('reports/' . str_replace('/', '_', $order->order_number) . '_V' . $report->version . '.pdf');
            Storage::disk('public')->put($filePath, $pdfOutput);

            if ($report->file_path !== $filePath) {
                $report->update(['file_path' => $filePath]);
            }
        }

        return response($pdfOutput, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="' . $filename . '"',
            'Cache-Control' => 'private, no-transform, no-store, must-revalidate',
        ]);
    }
}
