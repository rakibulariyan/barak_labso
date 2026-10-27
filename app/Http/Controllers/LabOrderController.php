<?php

namespace App\Http\Controllers;

use App\Models\DocumentSequence;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\ReferralPartner;
use App\Models\Test;
use App\Models\Result;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class LabOrderController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('orders.view');

        if ($request->ajax()) {
            $orders = LabOrder::with(['patient', 'referralPartner', 'creator', 'invoice', 'orderTests.test']);
            
            return DataTables::of($orders)
                ->addColumn('action', function ($row) {
                    $user = auth()->user();
                    $isAdmin = $user->hasRole('admin');
                    $actions = '';

                    // 1. Details [Always available]
                    $actions .= '<a href="' . route('orders.show', $row->id) . '" class="btn btn-xs btn-info mr-1" title="View Details"><i class="fas fa-eye"></i> Details</a>';

                    // 2. Edit Request [Only if not released and not fully cancelled]
                    if (!in_array($row->status, ['released', 'cancelled']) && ($user->hasPermission('orders.edit') || $isAdmin)) {
                        $actions .= '<a href="' . route('orders.edit', $row->id) . '" class="btn btn-xs btn-outline-primary mr-1" title="Edit Request"><i class="fas fa-edit"></i> Edit</a>';
                    }
                    
                    // 3. Receipt / Statement [Available if invoice exists and user has billing permission]
                    if ($row->invoice && ($user->hasPermission('billing.view') || $isAdmin)) {
                        $isPaid = ($row->invoice->amount_paid > 0);
                        $title = $isPaid ? 'Print Money Receipt' : 'Print Statement';
                        $label = $isPaid ? 'Receipt' : 'Statement';
                        $icon = $isPaid ? 'fa-receipt' : 'fa-file-invoice';
                        $btnClass = $isPaid ? 'btn-success' : 'btn-outline-secondary';
                        $actions .= '<a href="' . route('invoices.patientcopy', $row->invoice->id) . '" class="btn btn-xs ' . $btnClass . ' mr-1" title="' . $title . '" target="_blank"><i class="fas ' . $icon . '"></i> ' . $label . '</a>';
                    }

                    // 4. Lab Copy [Only for non-cancelled orders with active tests]
                    if ($row->status !== 'cancelled' && $row->invoice && ($user->hasPermission('billing.view') || $isAdmin)) {
                        $hasActiveTests = $row->orderTests->where('result_status', '!=', 'cancelled')->isNotEmpty();
                        if ($hasActiveTests) {
                            $actions .= '<a href="' . route('invoices.labcopy', $row->invoice->id) . '" class="btn btn-xs btn-warning mr-1" title="Print Lab Copy" target="_blank"><i class="fas fa-vial"></i> Lab Copy</a>';
                        }
                    }

                    // 5. Results / Report [Status-aware intelligent routing]
                    if (in_array($row->status, ['released', 'verified'])) {
                        // Released or Verified: View diagnostic report PDF
                        if ($user->hasPermission('reports.view') || $isAdmin) {
                            $actions .= '<a href="' . route('reports.pdf', $row->id) . '" target="_blank" class="btn btn-xs btn-success mr-1" title="View Diagnostic Report"><i class="fas fa-file-medical"></i> Report</a>';
                        }
                    } elseif ($row->status !== 'cancelled') {
                        // Active / In-progress: Result Entry or Verification Review
                        $activeTests = $row->orderTests->where('result_status', '!=', 'cancelled');
                        if ($activeTests->isNotEmpty()) {
                            $hasSubmitted = $activeTests->where('result_status', 'submitted')->isNotEmpty();
                            if ($hasSubmitted && ($user->hasPermission('reports.verify') || $isAdmin)) {
                                $actions .= '<a href="' . route('reports.review', $row->id) . '" class="btn btn-xs btn-warning mr-1" title="Verification Review"><i class="fas fa-check-double"></i> Review</a>';
                            } elseif ($user->hasPermission('results.enter') || $isAdmin) {
                                $actions .= '<a href="' . route('results.edit', $row->id) . '" class="btn btn-xs btn-primary mr-1" title="Result Entry"><i class="fas fa-keyboard"></i> Results</a>';
                            }
                        }
                    }
                    // For cancelled requests: NEVER generate Results or Report URL

                    // 6. Cancel Test(s) [Only if not released and not fully cancelled, and has cancellable tests]
                    if (!in_array($row->status, ['released', 'cancelled']) && ($user->hasPermission('orders.cancel') || $isAdmin)) {
                        $hasCancellableTests = $row->orderTests->whereNotIn('result_status', ['cancelled', 'verified'])->isNotEmpty();
                        if ($hasCancellableTests) {
                            $actions .= '<button type="button" class="btn btn-xs btn-danger btn-cancel-order mr-1" data-id="' . $row->id . '" title="Cancel Test(s)"><i class="fas fa-times"></i> Cancel</button>';
                        }
                    }

                    // 7. Delete Test Request [Only if not released and user has orders.delete permission]
                    if ($row->status !== 'released' && ($user->hasPermission('orders.delete') || $isAdmin)) {
                        $actions .= '<button type="button" class="btn btn-xs btn-outline-danger btn-delete-single-order mr-1" data-id="' . $row->id . '" data-order-number="' . $row->order_number . '" title="Delete Test Request"><i class="fas fa-trash-alt"></i></button>';
                    }

                    return $actions;
                })
                ->make(true);
        }

        return view('orders.index');
    }

    public function create(Request $request)
    {
        $this->authorize('orders.create');

        $patientId = $request->query('patient_id');
        $patient = null;
        if ($patientId) {
            $patient = Patient::findOrFail($patientId);
        }

        $patients = Patient::where('is_active', true)->get();
        $tests = Test::where('is_active', true)->get();
        $partners = ReferralPartner::where('is_active', true)->get();
        $centres = \App\Models\CollectionCentre::where('is_active', true)->orderBy('name')->get();
        $partnerTypes = \App\Models\ReferralPartnerType::where('is_active', true)->get();

        return view('orders.create', compact('patients', 'tests', 'partners', 'centres', 'partnerTypes', 'patient'));
    }

    public function store(Request $request)
    {
        $this->authorize('orders.create');

        $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'referral_partner_id' => 'nullable|exists:referral_partners,id',
            'secondary_referral_partner_id' => 'nullable|exists:referral_partners,id',
            'collection_centre_id' => 'required|exists:collection_centres,id',
            'registered_date' => 'nullable|date',
            'registered_time' => 'nullable',
            'sample_collected_date' => 'nullable|date',
            'sample_collected_time' => 'nullable',
            'test_ids' => 'required|array|min:1',
            'test_ids.*' => 'exists:tests,id',
            'discount_amount' => 'required|numeric|min:0',
            'discount_type' => 'nullable|in:flat,percentage',
            'notes' => 'nullable|string',
            'amount_paid' => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,online',
            'reference_number' => 'nullable|string|max:100',
        ]);

        return DB::transaction(function () use ($request) {
            $patient = Patient::findOrFail($request->patient_id);
            $tests = Test::whereIn('id', $request->test_ids)->get();

            // 1. Calculate Billing Amounts
            $totalAmount = (float) $tests->sum('price');
            $discountCalc = \App\Services\DiscountService::calculate(
                $totalAmount,
                $request->discount_type,
                (float) $request->discount_amount
            );
            $discountAmount = $discountCalc['discount_amount'];
            $discountType = $discountCalc['discount_type'];
            $netAmount = $discountCalc['net_amount'];

            // 2. Generate Sequence Numbers
            $orderNumber = \App\Services\LabOrderService::generateNextOrderNumber();
            $invoiceNumber = DocumentSequence::generateNext('invoice', 'INV');

            $appTimezone = config('app.timezone', 'Asia/Kolkata');
            $registeredAt = $request->filled('registered_date')
                ? \Carbon\Carbon::parse($request->registered_date . ' ' . ($request->registered_time ?: '00:00'), $appTimezone)
                : now($appTimezone);

            $sampleCollectedAt = $request->filled('sample_collected_date')
                ? \Carbon\Carbon::parse($request->sample_collected_date . ' ' . ($request->sample_collected_time ?: '00:00'), $appTimezone)
                : null;

            // 3. Create Lab Order
            $order = LabOrder::create([
                'order_number' => $orderNumber,
                'patient_id' => $request->patient_id,
                'referral_partner_id' => $request->referral_partner_id ?: null,
                'secondary_referral_partner_id' => $request->secondary_referral_partner_id ?: null,
                'collection_centre_id' => $request->collection_centre_id,
                'registered_at' => $registeredAt,
                'sample_collected_at' => $sampleCollectedAt,
                'status' => 'pending',
                'total_amount' => $totalAmount,
                'discount_amount' => $discountAmount,
                'discount_type' => $discountType,
                'net_amount' => $netAmount,
                'notes' => $request->notes,
                'created_by' => auth()->id(),
            ]);

            // 4. Create Order Test line items & empty results placeholders (via centralized LabOrderService)
            \App\Services\LabOrderService::provisionOrderTestsAndResults($order, $tests);

            // 5. Create Invoice
            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'lab_order_id' => $order->id,
                'patient_id' => $request->patient_id,
                'subtotal' => $totalAmount,
                'discount_amount' => $discountAmount,
                'discount_type' => $discountType,
                'tax_amount' => 0,
                'total' => $netAmount,
                'payment_status' => 'pending',
                'amount_paid' => 0,
                'amount_due' => $netAmount,
                'created_by' => auth()->id(),
            ]);

            // 6. Create Invoice Items
            foreach ($tests as $test) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'test_id' => $test->id,
                    'description' => $test->test_name,
                    'amount' => $test->price,
                ]);
            }

            // 7. Record Payment transaction
            $amountPaid = (float) $request->amount_paid;
            if ($amountPaid > 0) {
                \App\Services\PaymentService::recordPayment(
                    $invoice,
                    $amountPaid,
                    $request->payment_method,
                    $request->reference_number,
                    'Test request initial payment',
                    auth()->id()
                );
            }

            // 8. Referral tracking (via centralized LabOrderService)
            \App\Services\LabOrderService::createReferralIncentives(
                $order,
                $tests,
                [$request->referral_partner_id, $request->secondary_referral_partner_id]
            );

            return redirect()->route('orders.show', $order->id)->with('success', 'Lab Order ' . $orderNumber . ' registered successfully with invoice.');
        });
    }

    public function show($id)
    {
        $this->authorize('orders.view');

        $order = LabOrder::with([
            'patient',
            'referralPartner',
            'secondaryReferralPartner',
            'collectionCentre',
            'creator',
            'orderTests.test.testDepartment',
            'orderTests.results.parameter',
            'invoice.payments',
            'reports'
        ])->findOrFail($id);

        return view('orders.show', compact('order'));
    }

    public function edit($id)
    {
        $this->authorize('orders.edit');

        $order = LabOrder::with([
            'patient',
            'referralPartner',
            'secondaryReferralPartner',
            'collectionCentre',
            'orderTests.test.testDepartment',
            'orderTests.results',
            'invoice.payments'
        ])->findOrFail($id);

        if (in_array($order->status, ['released', 'cancelled'])) {
            return redirect()->route('orders.show', $order->id)
                ->with('error', "Order {$order->order_number} is in '{$order->status}' status and cannot be edited.");
        }

        $tests = Test::where('is_active', true)->with('testDepartment')->orderBy('test_name')->get();
        $departments = \App\Models\TestDepartment::where('is_active', true)->orderBy('name')->get();
        $sampleTypes = Test::whereNotNull('sample_type')->where('sample_type', '!=', '')->distinct()->pluck('sample_type')->sort()->values();
        $partners = ReferralPartner::where('is_active', true)->with('type')->orderBy('name')->get();
        $centres = \App\Models\CollectionCentre::where('is_active', true)->orderBy('name')->get();
        $partnerTypes = \App\Models\ReferralPartnerType::where('is_active', true)->get();

        return view('orders.edit', compact('order', 'tests', 'departments', 'sampleTypes', 'partners', 'centres', 'partnerTypes'));
    }

    public function update(Request $request, $id)
    {
        $this->authorize('orders.edit');

        $order = LabOrder::with([
            'orderTests.test',
            'orderTests.results',
            'invoice.items',
            'invoice.payments',
            'referrals'
        ])->findOrFail($id);

        if (in_array($order->status, ['released', 'cancelled'])) {
            return redirect()->route('orders.show', $order->id)
                ->with('error', "Order {$order->order_number} is in '{$order->status}' status and cannot be edited.");
        }

        $request->validate([
            'registered_date' => 'required|date',
            'registered_time' => 'required',
            'sample_collected_date' => 'nullable|date',
            'sample_collected_time' => 'nullable',
            'referral_partner_id' => 'nullable|exists:referral_partners,id',
            'secondary_referral_partner_id' => 'nullable|exists:referral_partners,id',
            'collection_centre_id' => 'required|exists:collection_centres,id',
            'test_ids' => 'required|array|min:1',
            'test_ids.*' => 'exists:tests,id',
            'discount_amount' => 'required|numeric|min:0',
            'discount_type' => 'nullable|in:flat,percentage',
            'notes' => 'nullable|string',
        ]);

        return DB::transaction(function () use ($request, $order) {
            $appTimezone = config('app.timezone', 'Asia/Kolkata');
            $registeredAt = \Carbon\Carbon::parse($request->registered_date . ' ' . ($request->registered_time ?: '00:00'), $appTimezone);
            $sampleCollectedAt = $request->filled('sample_collected_date')
                ? \Carbon\Carbon::parse($request->sample_collected_date . ' ' . ($request->sample_collected_time ?: '00:00'), $appTimezone)
                : null;

            // Capture old values for audit logging
            $oldRegisteredAt = $order->registered_at ? $order->registered_at->format('d-M-Y h:i A') : $order->created_at->format('d-M-Y h:i A');
            $oldSampleCollectedAt = $order->sample_collected_at ? $order->sample_collected_at->format('d-M-Y h:i A') : null;
            $oldTestIds = $order->orderTests->pluck('test_id')->toArray();
            $oldTotalAmount = $order->total_amount;
            $oldNetAmount = $order->net_amount;

            $newTestIds = array_map('intval', $request->test_ids);
            $toAdd = array_diff($newTestIds, $oldTestIds);
            $toRemove = array_diff($oldTestIds, $newTestIds);

            // 1. Remove unselected tests with safeguard against deleting existing entered results
            if (!empty($toRemove)) {
                // Safeguard: Check if any of these order tests have non-empty results entered or verified
                $testsWithEnteredResults = $order->orderTests()
                    ->whereIn('test_id', $toRemove)
                    ->where(function ($q) {
                        $q->whereIn('result_status', ['entered', 'submitted', 'verified'])
                          ->orWhereHas('results', function ($rq) {
                              $rq->whereNotNull('value')->where('value', '!=', '');
                          });
                    })
                    ->with('test')
                    ->get();

                if ($testsWithEnteredResults->isNotEmpty()) {
                    $testNames = $testsWithEnteredResults->pluck('test.test_name')->filter()->implode(', ');
                    return redirect()->back()
                        ->with('error', "Test(s) [{$testNames}] already have diagnostic results entered and cannot be removed directly. Please use the clinical result correction/cancellation workflow.")
                        ->withInput();
                }

                OrderTest::where('lab_order_id', $order->id)->whereIn('test_id', $toRemove)->delete();
            }

            // 2. Add newly selected tests & provision empty result templates
            if (!empty($toAdd)) {
                $testsToAdd = Test::whereIn('id', $toAdd)->get();
                \App\Services\LabOrderService::provisionOrderTestsAndResults($order, $testsToAdd);
            }

            // 3. Recalculate totals
            $currentOrderTests = $order->orderTests()->with('test')->get();
            $totalAmount = (float) $currentOrderTests->sum(function ($ot) {
                return $ot->test ? (float) $ot->test->price : (float) $ot->price;
            });

            $oldSubtotal = (float) $order->total_amount;
            $oldDiscount = (float) $order->discount_amount;
            $oldDiscountType = (string) $order->discount_type;
            $oldTotal = (float) $order->net_amount;

            $discountCalc = \App\Services\DiscountService::calculate(
                $totalAmount,
                $request->discount_type,
                (float) $request->discount_amount
            );
            $discountAmount = $discountCalc['discount_amount'];
            $discountType = $discountCalc['discount_type'];
            $netAmount = $discountCalc['net_amount'];

            // 4. Update Lab Order
            $order->update([
                'referral_partner_id' => $request->referral_partner_id ?: null,
                'secondary_referral_partner_id' => $request->secondary_referral_partner_id ?: null,
                'collection_centre_id' => $request->collection_centre_id,
                'registered_at' => $registeredAt,
                'sample_collected_at' => $sampleCollectedAt,
                'total_amount' => $totalAmount,
                'discount_amount' => $discountAmount,
                'discount_type' => $discountType,
                'net_amount' => $netAmount,
                'notes' => $request->notes,
            ]);

            // 5. Synchronize Invoice & Invoice Items
            if ($order->invoice) {
                $invoice = $order->invoice;
                $oldAmountDue = (float) $invoice->amount_due;

                // Sync items
                if (!empty($toRemove)) {
                    $invoice->items()->whereIn('test_id', $toRemove)->delete();
                }

                if (!empty($toAdd)) {
                    $testsToAdd = Test::whereIn('id', $toAdd)->get();
                    foreach ($testsToAdd as $t) {
                        $invoice->items()->create([
                            'test_id' => $t->id,
                            'description' => $t->test_name,
                            'amount' => $t->price,
                        ]);
                    }
                }

                $invoice->update([
                    'subtotal' => $totalAmount,
                    'discount_amount' => $discountAmount,
                    'discount_type' => $discountType,
                    'total' => $netAmount,
                ]);

                \App\Services\PaymentService::reconcileInvoice($invoice);

                // Log discount change if modified
                if (abs($oldDiscount - $discountAmount) > 0.001 || $oldDiscountType !== $discountType) {
                    \App\Models\DiscountLog::create([
                        'invoice_id' => $invoice->id,
                        'lab_order_id' => $order->id,
                        'old_subtotal' => $oldSubtotal,
                        'new_subtotal' => $totalAmount,
                        'old_discount_amount' => $oldDiscount,
                        'new_discount_amount' => $discountAmount,
                        'old_discount_type' => $oldDiscountType,
                        'new_discount_type' => $discountType,
                        'discount_input_value' => (float) $request->discount_amount,
                        'old_total' => $oldTotal,
                        'new_total' => $netAmount,
                        'old_amount_due' => $oldAmountDue,
                        'new_amount_due' => $invoice->amount_due,
                        'reason' => 'Order details updated via edit form',
                        'changed_by' => auth()->id(),
                    ]);
                }
            }

            // 6. Synchronize Referral Incentives
            $order->referrals()->delete();
            \App\Services\LabOrderService::createReferralIncentives(
                $order,
                $currentOrderTests->pluck('test')->filter(),
                [$request->referral_partner_id, $request->secondary_referral_partner_id]
            );

            // 7. Audit Log
            $addedNames = !empty($toAdd) ? Test::whereIn('id', $toAdd)->pluck('test_name')->toArray() : [];
            $removedNames = !empty($toRemove) ? Test::whereIn('id', $toRemove)->pluck('test_name')->toArray() : [];

            activity('lab_orders')
                ->performedOn($order)
                ->causedBy(auth()->user())
                ->withProperties([
                    'old' => [
                        'registered_at' => $oldRegisteredAt,
                        'sample_collected_at' => $oldSampleCollectedAt,
                        'total_amount' => $oldTotalAmount,
                        'net_amount' => $oldNetAmount,
                    ],
                    'new' => [
                        'registered_at' => $registeredAt->format('d-M-Y h:i A'),
                        'sample_collected_at' => $sampleCollectedAt ? $sampleCollectedAt->format('d-M-Y h:i A') : null,
                        'total_amount' => $totalAmount,
                        'net_amount' => $netAmount,
                    ],
                    'tests_added' => $addedNames,
                    'tests_removed' => $removedNames,
                ])
                ->log("Lab Order {$order->order_number} details & test selection updated");

            return redirect()->route('orders.show', $order->id)
                ->with('success', "Lab Order {$order->order_number} updated successfully.");
        });
    }

    public function cancellationInfo($id)
    {
        $this->authorize('orders.cancel');
        $order = LabOrder::with(['patient', 'orderTests.test'])->findOrFail($id);

        return response()->json([
            'id' => $order->id,
            'order_number' => $order->order_number,
            'patient_name' => $order->patient->name,
            'patient_id' => $order->patient->patient_id,
            'status' => $order->status,
            'is_cancelled' => $order->status === 'cancelled',
            'is_released' => in_array($order->status, ['released', 'cancelled']),
            'tests' => $order->orderTests->map(function ($ot) {
                $isCancelled = $ot->result_status === 'cancelled';
                $isVerified = $ot->result_status === 'verified';
                return [
                    'id' => $ot->id,
                    'test_id' => $ot->test_id,
                    'test_code' => $ot->test->test_code,
                    'test_name' => $ot->test->test_name,
                    'price' => (float) $ot->price,
                    'result_status' => $ot->result_status,
                    'is_cancelled' => $isCancelled,
                    'is_verified' => $isVerified,
                    'can_cancel' => !$isCancelled && !$isVerified,
                ];
            }),
        ]);
    }

    public function cancel(Request $request, $id)
    {
        $this->authorize('orders.cancel');
        $order = LabOrder::with(['patient', 'orderTests.test', 'invoice'])->findOrFail($id);

        if ($order->status === 'cancelled') {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'This order is already cancelled.'], 422);
            }
            return redirect()->back()->with('error', 'This order is already cancelled.');
        }

        // If order_test_ids is not sent (e.g. legacy direct cancel), default to all active tests
        $rules = [
            'cancellation_reason' => 'required|string|max:191',
            'cancellation_details' => 'nullable|string|max:1000',
        ];
        if ($request->has('order_test_ids')) {
            $rules['order_test_ids'] = 'required|array|min:1';
            $rules['order_test_ids.*'] = 'integer|exists:order_tests,id';
        }

        $request->validate($rules);

        if ($request->cancellation_reason === 'Other' && empty(trim($request->cancellation_details ?? ''))) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please provide specific reason details when selecting "Other".',
                    'errors' => ['cancellation_details' => ['Reason details are required when "Other" is selected.']]
                ], 422);
            }
            return redirect()->back()->withErrors(['cancellation_details' => 'Reason details are required when "Other" is selected.'])->withInput();
        }

        return DB::transaction(function () use ($request, $order) {
            $now = now();
            $user = auth()->user();
            $reason = $request->cancellation_reason;
            $details = $request->cancellation_details;

            // Target test IDs (if array provided, otherwise all active order_tests)
            $targetTestIds = $request->input('order_test_ids');
            $query = $order->orderTests()->where('result_status', '!=', 'cancelled');
            if (!empty($targetTestIds)) {
                $query->whereIn('id', $targetTestIds);
            }
            $testsToCancel = $query->with('test')->get();

            if ($testsToCancel->isEmpty()) {
                if ($request->ajax()) {
                    return response()->json(['success' => false, 'message' => 'No active tests selected for cancellation.'], 422);
                }
                return redirect()->back()->with('error', 'No active tests selected for cancellation.');
            }

            // Safeguard: do not allow cancelling verified tests
            $verifiedTests = $testsToCancel->where('result_status', 'verified');
            if ($verifiedTests->isNotEmpty()) {
                $verifiedNames = $verifiedTests->pluck('test.test_name')->implode(', ');
                if ($request->ajax()) {
                    return response()->json(['success' => false, 'message' => "Test(s) [{$verifiedNames}] have already been verified and cannot be cancelled."], 422);
                }
                return redirect()->back()->with('error', "Test(s) [{$verifiedNames}] have already been verified and cannot be cancelled.");
            }

            // 1. Mark selected order_tests as cancelled
            foreach ($testsToCancel as $ot) {
                $ot->update([
                    'result_status' => 'cancelled',
                    'cancellation_reason' => $reason,
                    'cancellation_details' => $details,
                    'cancelled_at' => $now,
                    'cancelled_by' => $user ? $user->id : null,
                ]);
            }

            // 2. Determine active vs cancelled tests
            $allOrderTests = $order->orderTests()->with('test')->get();
            $activeOrderTests = $allOrderTests->where('result_status', '!=', 'cancelled');
            $isAllCancelled = $activeOrderTests->isEmpty();

            // 3. Recalculate billing totals
            $newTotalAmount = (float) $activeOrderTests->sum('price');
            $discountAmount = (float) $order->discount_amount;
            if ($order->discount_type === 'percentage') {
                $initialTotal = (float) $allOrderTests->sum('price');
                $percent = $initialTotal > 0 ? (($order->discount_amount / $initialTotal) * 100) : 0;
                $discountAmount = ($newTotalAmount * $percent) / 100;
            } else {
                $discountAmount = min($discountAmount, $newTotalAmount);
            }
            $newNetAmount = max(0, $newTotalAmount - $discountAmount);

            // 4. Update Lab Order
            $orderUpdatePayload = [
                'total_amount' => $newTotalAmount,
                'discount_amount' => $discountAmount,
                'net_amount' => $newNetAmount,
            ];

            if ($isAllCancelled) {
                $orderUpdatePayload['status'] = 'cancelled';
            } else {
                $activeStatuses = $activeOrderTests->pluck('result_status')->unique()->toArray();
                if (count($activeStatuses) === 1 && in_array('verified', $activeStatuses)) {
                    $orderUpdatePayload['status'] = 'verified';
                } elseif (in_array('submitted', $activeStatuses) || in_array('entered', $activeStatuses)) {
                    $orderUpdatePayload['status'] = 'resulted';
                }
            }

            $order->update($orderUpdatePayload);

            // 5. Update Invoice & reconcile balances
            if ($order->invoice) {
                $invoice = $order->invoice;
                $invoice->update([
                    'subtotal' => $newTotalAmount,
                    'discount_amount' => $discountAmount,
                    'total' => $newNetAmount,
                ]);

                \App\Services\PaymentService::reconcileInvoice($invoice);
            }

            // 6. Synchronize Referral Commission for active tests
            $order->referrals()->delete();
            if ($activeOrderTests->isNotEmpty()) {
                \App\Services\LabOrderService::createReferralIncentives(
                    $order,
                    $activeOrderTests->pluck('test')->filter(),
                    [$order->referral_partner_id, $order->secondary_referral_partner_id]
                );
            }

            // 7. Audit Log Entry
            $cancelledTestNames = $testsToCancel->pluck('test.test_name')->filter()->values()->toArray();
            $cancelledCodes = $testsToCancel->pluck('test.test_code')->filter()->values()->toArray();

            activity('lab_orders')
                ->performedOn($order)
                ->causedBy($user)
                ->withProperties([
                    'order_number' => $order->order_number,
                    'patient_id' => $order->patient ? $order->patient->patient_id : null,
                    'patient_name' => $order->patient ? $order->patient->name : null,
                    'cancelled_tests' => $cancelledTestNames,
                    'cancelled_test_codes' => $cancelledCodes,
                    'cancellation_reason' => $reason,
                    'cancellation_details' => $details,
                    'is_all_cancelled' => $isAllCancelled,
                    'cancelled_at' => $now->toDateTimeString(),
                    'cancelled_by' => $user ? $user->name : 'System',
                ])
                ->log("Cancelled test(s): " . implode(', ', $cancelledTestNames) . " for Lab Order {$order->order_number}. Reason: {$reason}");

            $successMsg = $isAllCancelled 
                ? "Lab Order {$order->order_number} and all tests have been cancelled." 
                : "Selected test(s) (" . implode(', ', $cancelledTestNames) . ") cancelled successfully. Remaining tests remain active.";

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $successMsg,
                    'is_all_cancelled' => $isAllCancelled,
                    'redirect' => route('orders.index'),
                ]);
            }

            return redirect()->back()->with('success', $successMsg);
        });
    }

    public function bulkDelete(Request $request)
    {
        $user = auth()->user();
        if (!$user || (!$user->hasRole('admin') && !$user->hasPermission('orders.delete'))) {
            abort(403, 'Unauthorized action. You do not have permission to delete test requests.');
        }

        $request->validate([
            'order_ids' => 'required|array|min:1',
            'order_ids.*' => 'required|integer|exists:lab_orders,id',
            'deletion_reason' => 'required|string|max:191',
            'deletion_remarks' => 'nullable|string|max:1000',
        ]);

        if ($request->deletion_reason === 'Other' && empty(trim($request->deletion_remarks ?? ''))) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide specific remarks when selecting "Other" as the deletion reason.',
                'errors' => ['deletion_remarks' => ['Remarks are mandatory when "Other" is selected.']],
            ], 422);
        }

        $result = \App\Services\LabOrderDeletionService::bulkDelete(
            $request->order_ids,
            $request->deletion_reason,
            $request->deletion_remarks,
            $user
        );

        if (!$result['success']) {
            return response()->json($result, 422);
        }

        return response()->json($result);
    }

    public function destroy(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user || (!$user->hasRole('admin') && !$user->hasPermission('orders.delete'))) {
            abort(403, 'Unauthorized action. You do not have permission to delete test requests.');
        }

        $reason = $request->input('deletion_reason', 'Administrative deletion');
        $remarks = $request->input('deletion_remarks');

        if ($reason === 'Other' && empty(trim($remarks ?? ''))) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please provide specific remarks when selecting "Other" as the deletion reason.',
                    'errors' => ['deletion_remarks' => ['Remarks are mandatory when "Other" is selected.']],
                ], 422);
            }
            return redirect()->back()->withErrors(['deletion_remarks' => 'Remarks are mandatory when "Other" is selected.']);
        }

        $result = \App\Services\LabOrderDeletionService::bulkDelete([$id], $reason, $remarks, $user);

        if (!$result['success']) {
            if ($request->ajax()) {
                return response()->json($result, 422);
            }
            return redirect()->back()->with('error', $result['message']);
        }

        if ($request->ajax()) {
            return response()->json($result);
        }

        return redirect()->route('orders.index')->with('success', $result['message']);
    }
}
