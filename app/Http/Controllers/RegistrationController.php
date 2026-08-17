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
use Illuminate\Support\Facades\Auth;

class RegistrationController extends Controller
{
    public function create()
    {
        $this->authorize('orders.create');

        $partners = ReferralPartner::where('is_active', true)->with('type')->orderBy('name')->get();
        $centres = \App\Models\CollectionCentre::where('is_active', true)->orderBy('name')->get();
        $partnerTypes = \App\Models\ReferralPartnerType::where('is_active', true)->get();
        return view('registration.create', compact('partners', 'centres', 'partnerTypes'));
    }

    public function searchTests(Request $request)
    {
        $this->authorize('orders.create');
        $q = $request->query('q');

        if (empty($q)) {
            return response()->json([]);
        }

        $tests = Test::where('is_active', true)
            ->where(function($query) use ($q) {
                $query->where('test_name', 'like', "%{$q}%")
                      ->orWhere('test_code', 'like', "%{$q}%");
            })
            ->take(20)
            ->get();

        return response()->json($tests);
    }

    public function store(Request $request)
    {
        $this->authorize('orders.create');

        $request->validate([
            'existing_patient_id' => 'nullable|exists:patients,id',
            'name' => 'required_without:existing_patient_id|string|max:255',
            'gender' => 'required_without:existing_patient_id|in:male,female,other',
            'dob' => 'nullable|date|before_or_equal:today',
            'age_years' => 'nullable|integer|min:0|max:120',
            'age_months' => 'nullable|integer|min:0|max:11',
            'age_days' => 'nullable|integer|min:0|max:30',
            'mobile' => 'required|string|max:15',
            'email' => 'nullable|email|max:255',
            'blood_group' => 'nullable|string|max:10',
            'emergency_contact' => 'nullable|string|max:15',
            'address' => 'nullable|string',
            'city' => 'nullable|string',
            'state' => 'nullable|string',
            'pincode' => 'nullable|string|max:10',
            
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

        if (!$request->existing_patient_id && !$request->dob) {
            if (is_null($request->age_years) && is_null($request->age_months) && is_null($request->age_days)) {
                return redirect()->back()->withErrors(['age' => 'Either Date of Birth or some Age component (Years, Months, or Days) is required.'])->withInput();
            }
        }

        return DB::transaction(function () use ($request) {
            // 1. Create or Update Patient
            if ($request->existing_patient_id) {
                $patient = Patient::findOrFail($request->existing_patient_id);
                // Update fields if they were modified/provided in form
                $patient->update([
                    'mobile' => $request->mobile,
                    'email' => $request->email,
                    'address' => $request->address,
                    'city' => $request->city,
                    'state' => $request->state,
                    'pincode' => $request->pincode,
                    'blood_group' => $request->blood_group,
                    'emergency_contact' => $request->emergency_contact,
                ]);
            } else {
                $patientId = Patient::generateUniquePatientId();
                
                if ($request->filled('dob')) {
                    $dob = \Carbon\Carbon::parse($request->dob);
                    $diff = $dob->diff(\Carbon\Carbon::today());
                    $ageYears = $diff->y;
                    $ageMonths = $diff->m;
                    $ageDays = $diff->d;
                    $age = $diff->y;
                } else {
                    $ageYears = (int)($request->age_years ?? 0);
                    $ageMonths = (int)($request->age_months ?? 0);
                    $ageDays = (int)($request->age_days ?? 0);
                    $age = $ageYears;
                }

                $patient = Patient::create([
                    'patient_id' => $patientId,
                    'name' => $request->name,
                    'gender' => $request->gender,
                    'dob' => $request->dob,
                    'age' => $age,
                    'age_years' => $ageYears,
                    'age_months' => $ageMonths,
                    'age_days' => $ageDays,
                    'mobile' => $request->mobile,
                    'email' => $request->email,
                    'address' => $request->address,
                    'city' => $request->city,
                    'state' => $request->state,
                    'pincode' => $request->pincode,
                    'blood_group' => $request->blood_group,
                    'emergency_contact' => $request->emergency_contact,
                    'registered_by' => auth()->id(),
                ]);
            }

            // 2. Fetch Selected Tests
            $tests = Test::whereIn('id', $request->test_ids)->get();
            $totalAmount = $tests->sum('price');
            
            // Calculate discount
            $discountAmount = $request->discount_amount;
            if ($request->discount_type === 'percentage') {
                $discountAmount = ($totalAmount * $request->discount_amount) / 100;
            }
            $netAmount = max(0, $totalAmount - $discountAmount);

            // 3. Generate Sequences
            $orderNumber = \App\Models\TestRequestSequence::generateNext();
            $invoiceNumber = DocumentSequence::generateNext('invoice', 'INV');

            // 4. Create Lab Order
            $order = LabOrder::create([
                'order_number' => $orderNumber,
                'patient_id' => $patient->id,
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

            // 5. Create Order Tests & Result entries
            foreach ($tests as $test) {
                $orderTest = OrderTest::create([
                    'lab_order_id' => $order->id,
                    'test_id' => $test->id,
                    'price' => $test->price,
                    'result_status' => 'pending',
                ]);

                if ($test->test_type === 'single') {
                    Result::create([
                        'order_test_id' => $orderTest->id,
                        'test_parameter_id' => null,
                        'value' => null,
                        'unit' => $test->unit,
                        'flag' => 'normal',
                    ]);
                } else {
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
            }

            // 6. Create Invoice
            $amountPaid = $request->amount_paid;
            $paymentStatus = 'pending';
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
                'patient_id' => $patient->id,
                'subtotal' => $totalAmount,
                'discount_amount' => $discountAmount,
                'tax_amount' => 0,
                'total' => $netAmount,
                'payment_status' => $paymentStatus,
                'amount_paid' => $amountPaid,
                'amount_due' => $amountDue,
                'created_by' => auth()->id(),
            ]);

            // 7. Create Invoice Items
            foreach ($tests as $test) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'test_id' => $test->id,
                    'description' => $test->test_name,
                    'amount' => $test->price,
                ]);
            }

            // 8. Record Payment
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

            // 9. Referral Commission Tracking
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

            return redirect()->route('registration.confirmation', $order->id)
                ->with('success', 'Registration completed successfully.');
        });
    }

    public function showConfirmation($orderId)
    {
        $this->authorize('orders.create');

        $order = LabOrder::with(['patient', 'invoice'])->findOrFail($orderId);
        return view('registration.confirmation', compact('order'));
    }

    public function quickAddCollectionCentre(Request $request)
    {
        $this->authorize('orders.create');

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $centre = \App\Models\CollectionCentre::firstOrCreate(
            ['name' => $request->name],
            ['is_active' => true]
        );

        return response()->json([
            'success' => true,
            'centre' => $centre,
        ]);
    }
}
