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
            $orders = LabOrder::with(['patient', 'referralPartner', 'creator', 'invoice']);
            
            return DataTables::of($orders)
                ->addColumn('action', function ($row) {
                    $actions = '<a href="' . route('orders.show', $row->id) . '" class="btn btn-xs btn-info mr-1" title="View"><i class="fas fa-eye"></i> Details</a>';
                    
                    if ($row->invoice) {
                        $actions .= '<a href="' . route('invoices.patientcopy', $row->invoice->id) . '" class="btn btn-xs btn-success mr-1" title="Print Invoice" target="_blank"><i class="fas fa-file-invoice"></i> Invoice</a>';
                        $actions .= '<a href="' . route('invoices.labcopy', $row->invoice->id) . '" class="btn btn-xs btn-warning mr-1" title="Print Lab Copy" target="_blank"><i class="fas fa-vial"></i> Lab Copy</a>';
                    }

                    if (auth()->user()->hasPermission('results.enter') || auth()->user()->hasRole('admin')) {
                        $actions .= '<a href="' . route('results.edit', $row->id) . '" class="btn btn-xs btn-primary mr-1" title="Result Entry"><i class="fas fa-keyboard"></i> Results</a>';
                    }

                    if (!in_array($row->status, ['released', 'cancelled']) && auth()->user()->hasPermission('orders.cancel')) {
                        $actions .= '<form action="' . route('orders.cancel', $row->id) . '" method="POST" class="d-inline-block" onsubmit="return confirm(\'Are you sure you want to cancel this order?\')">' 
                                 . csrf_field() 
                                 . '<button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-times"></i> Cancel</button>'
                                 . '</form>';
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
            $totalAmount = $tests->sum('price');
            $discountAmount = $request->discount_amount;
            if ($request->discount_type === 'percentage') {
                $discountAmount = ($totalAmount * $request->discount_amount) / 100;
            }
            $netAmount = max(0, $totalAmount - $discountAmount);

            // 2. Generate Sequence Numbers
            $orderNumber = DocumentSequence::generateNext('order', 'ORD');
            $invoiceNumber = DocumentSequence::generateNext('invoice', 'INV');

            // 3. Create Lab Order
            $order = LabOrder::create([
                'order_number' => $orderNumber,
                'patient_id' => $request->patient_id,
                'referral_partner_id' => $request->referral_partner_id ?: null,
                'secondary_referral_partner_id' => $request->secondary_referral_partner_id ?: null,
                'collection_centre_id' => $request->collection_centre_id,
                'status' => 'pending',
                'total_amount' => $totalAmount,
                'discount_amount' => $discountAmount,
                'discount_type' => $request->discount_type,
                'net_amount' => $netAmount,
                'notes' => $request->notes,
                'created_by' => auth()->id(),
            ]);

            // 4. Create Order Test line items & empty results placeholders
            foreach ($tests as $test) {
                $orderTest = OrderTest::create([
                    'lab_order_id' => $order->id,
                    'test_id' => $test->id,
                    'price' => $test->price,
                    'result_status' => 'pending',
                ]);

                // Create empty results row for each test parameter
                foreach ($test->parameters as $param) {
                    Result::create([
                        'order_test_id' => $orderTest->id,
                        'test_parameter_id' => $param->id,
                        'value' => null,
                        'unit' => $param->unit,
                        'flag' => 'normal',
                    ]);
                }
            }

            // 5. Create Invoice
            $paymentStatus = 'pending';
            $amountPaid = $request->amount_paid;
            if ($amountPaid >= $netAmount) {
                $paymentStatus = 'paid';
                $amountPaid = $netAmount; // cap
            } elseif ($amountPaid > 0) {
                $paymentStatus = 'partial';
            }
            $amountDue = max(0, $netAmount - $amountPaid);

            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'lab_order_id' => $order->id,
                'patient_id' => $request->patient_id,
                'subtotal' => $totalAmount,
                'discount_amount' => $discountAmount,
                'tax_amount' => 0,
                'total' => $netAmount,
                'payment_status' => $paymentStatus,
                'amount_paid' => $amountPaid,
                'amount_due' => $amountDue,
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
            if ($amountPaid > 0) {
                Payment::create([
                    'invoice_id' => $invoice->id,
                    'amount' => $amountPaid,
                    'payment_method' => $request->payment_method,
                    'reference_number' => $request->reference_number,
                    'payment_date' => date('Y-m-d'),
                    'received_by' => auth()->id(),
                ]);
            }

            // 8. Referral tracking
            $referralPartnerIds = array_filter([
                $request->referral_partner_id,
                $request->secondary_referral_partner_id
            ]);

            foreach ($referralPartnerIds as $pId) {
                $partner = ReferralPartner::find($pId);
                if (!$partner) continue;

                $commission = 0;
                foreach ($tests as $test) {
                    $rule = $partner->incentiveRules()
                        ->where(function($q) use ($test) {
                            $q->where('test_id', $test->id)->orWhereNull('test_id');
                        })
                        ->where('is_active', true)
                        ->first();

                    if ($rule) {
                        if ($rule->incentive_type === 'flat') {
                            $commission += $rule->incentive_value;
                        } else {
                            $commission += ($test->price * $rule->incentive_value) / 100;
                        }
                    }
                }

                if ($commission > 0) {
                    \App\Models\Referral::create([
                        'lab_order_id' => $order->id,
                        'partner_id' => $partner->id,
                        'commission_amount' => $commission,
                        'settlement_status' => 'pending',
                    ]);
                }
            }

            return redirect()->route('orders.show', $order->id)->with('success', 'Lab Order ' . $orderNumber . ' registered successfully with invoice.');
        });
    }

    public function show($id)
    {
        $this->authorize('orders.view');

        $order = LabOrder::with([
            'patient',
            'referralPartner',
            'creator',
            'orderTests.test.category',
            'orderTests.results.parameter',
            'invoice.payments',
            'reports'
        ])->findOrFail($id);

        return view('orders.show', compact('order'));
    }

    public function cancel($id)
    {
        $this->authorize('orders.cancel');
        $order = LabOrder::findOrFail($id);

        if (in_array($order->status, ['released', 'cancelled'])) {
            return redirect()->back()->with('error', 'Order cannot be cancelled in its current status.');
        }

        DB::transaction(function () use ($order) {
            $order->update(['status' => 'cancelled']);
        });

        return redirect()->back()->with('success', 'Order cancelled successfully.');
    }
}
