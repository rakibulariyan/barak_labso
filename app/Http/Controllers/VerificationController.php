<?php

namespace App\Http\Controllers;

use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Report;
use App\Models\Result;
use App\Models\CalculationProvenance;
use App\Models\LabCalculator;
use App\Services\CalculatorEngineService;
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

            // Update order status to verified
            $order->update(['status' => 'verified']);

            // Update orderTests status to verified
            foreach ($order->orderTests as $ot) {
                $ot->update(['result_status' => 'verified']);
            }

            // Determine report version
            $existingReportsCount = Report::where('lab_order_id', $order->id)->count();
            $version = $existingReportsCount + 1;

            if ($existingReportsCount > 0) {
                // Set all older reports to superseded
                Report::where('lab_order_id', $order->id)->update(['status' => 'superseded']);
            }

            // Pathologist signature notes
            $comment = $request->input('pathologist_comment');

            // Generate report PDF using DomPDF
            $pdfReport = LabOrder::with([
                'patient',
                'referralPartner',
                'orderTests.test.testDepartment',
                'orderTests.test.reportSections',
                'orderTests.test.matrixColumns',
                'orderTests.results.parameter.reportSection',
                'orderTests.results.matrixColumn',
            ])->findOrFail($order->id);

            // Storage filename
            $filename = 'reports/' . str_replace('/', '_', $order->order_number) . '_V' . $version . '.pdf';
            
            $pdf = Pdf::loadView('pdf.report', [
                'order' => $pdfReport,
                'version' => $version,
                'pathologist' => Auth::user(),
                'comment' => $comment
            ])->setPaper('a4', 'portrait');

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
            // Update orderTests status back to correction_required
            foreach ($order->orderTests as $ot) {
                $ot->update(['result_status' => 'correction_required']);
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

        $search = $request->input('search');

        $query = LabOrder::with(['patient', 'currentReport'])
            ->where('status', 'released');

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

        return view('laboratory.reports_queue', compact('orders', 'search'));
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

        // 1. If stored immutable PDF exists on disk and no header_style override is requested, serve it directly
        if (!$headerStyleOverride && $report->file_path && Storage::disk('public')->exists($report->file_path)) {
            $pdfContent = Storage::disk('public')->get($report->file_path);

            return response($pdfContent, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => $disposition . '; filename="' . $filename . '"',
                'Cache-Control' => 'private, no-transform, no-store, must-revalidate',
            ]);
        }

        // 2. Generate PDF report dynamically with requested configuration
        $orderWithDetails = LabOrder::with([
            'patient',
            'referralPartner',
            'secondaryReferralPartner',
            'collectionCentre',
            'orderTests.test.testDepartment',
            'orderTests.test.reportSections',
            'orderTests.test.matrixColumns',
            'orderTests.results.parameter.reportSection',
            'orderTests.results.matrixColumn',
        ])->findOrFail($id);

        $pdf = Pdf::loadView('pdf.report', [
            'order' => $orderWithDetails,
            'version' => $report->version,
            'pathologist' => $report->verifier ?: Auth::user(),
            'comment' => $report->pathologist_comment,
            'headerStyle' => $headerStyleOverride,
        ])->setPaper('a4', 'portrait');

        $pdfOutput = $pdf->output();

        // Only persist to disk if this is the default generation (no temporary header_style override)
        if (!$headerStyleOverride) {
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
