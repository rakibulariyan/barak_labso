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
        $centres = \App\Models\CollectionCentre::where('is_active', true)
            ->when(\App\Services\CollectionCentreAccess::isCcUser(), fn($q) => $q->whereKey(\App\Services\CollectionCentreAccess::id()))
            ->orderBy('name')->get();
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

        if (\App\Services\CollectionCentreAccess::isCcUser()) {
            // The server-owned assignment wins over any browser-submitted value.
            $request->merge(['collection_centre_id' => \App\Services\CollectionCentreAccess::id()]);
        }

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

        \App\Services\CollectionCentreAccess::assertCentre($request->integer('collection_centre_id'));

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
            $totalAmount = (float) $tests->sum('price');
            
            // Calculate discount authoritatively via DiscountService
            $discountCalc = \App\Services\DiscountService::calculate(
                $totalAmount,
                $request->discount_type,
                (float) $request->discount_amount
            );
            $discountAmount = $discountCalc['discount_amount'];
            $discountType = $discountCalc['discount_type'];
            $netAmount = $discountCalc['net_amount'];

            // 3. Generate Sequences
            $orderNumber = \App\Services\LabOrderService::generateNextOrderNumber();
            $invoiceNumber = DocumentSequence::generateNext('invoice', 'INV');

            $appTimezone = config('app.timezone', 'Asia/Kolkata');
            $registeredAt = $request->filled('registered_date')
                ? \Carbon\Carbon::parse($request->registered_date . ' ' . ($request->registered_time ?: '00:00'), $appTimezone)
                : now($appTimezone);

            $sampleCollectedAt = $request->filled('sample_collected_date')
                ? \Carbon\Carbon::parse($request->sample_collected_date . ' ' . ($request->sample_collected_time ?: '00:00'), $appTimezone)
                : null;

            // 4. Create Lab Order
            $order = LabOrder::create([
                'order_number' => $orderNumber,
                'patient_id' => $patient->id,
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

            // 5. Create Order Tests & Result entries (via centralized LabOrderService)
            \App\Services\LabOrderService::provisionOrderTestsAndResults($order, $tests);

            // 6. Create Invoice
            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'lab_order_id' => $order->id,
                'patient_id' => $patient->id,
                'subtotal' => $totalAmount,
                'discount_amount' => $discountAmount,
                'discount_type' => $discountType,
                'tax_amount' => 0,
                'total' => $netAmount,
                'payment_status' => $netAmount <= 0 ? 'paid' : 'pending',
                'amount_paid' => 0,
                'amount_due' => $netAmount,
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

            // 8. Record Initial Payment (Atomically updates and reconciles Invoice balances)
            $amountPaid = round((float) $request->amount_paid, 2);
            if ($amountPaid > $netAmount) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount_paid' => ['Amount paid (₹' . number_format($amountPaid, 2) . ') cannot exceed net payable amount (₹' . number_format($netAmount, 2) . ').'],
                ]);
            }
            if ($amountPaid > 0) {
                \App\Services\PaymentService::recordPayment(
                    $invoice,
                    $amountPaid,
                    $request->payment_method,
                    $request->reference_number,
                    'Initial registration payment',
                    auth()->id()
                );
            }

            // 9. Referral Commission Tracking (via centralized LabOrderService)
            \App\Services\LabOrderService::createReferralIncentives(
                $order,
                $tests,
                [$request->referral_partner_id, $request->secondary_referral_partner_id]
            );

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

        abort_unless(!\App\Services\CollectionCentreAccess::isCcUser(), 403);
        $centre = \App\Models\CollectionCentre::firstOrCreate(['name' => $request->name], ['is_active' => true]);

        return response()->json([
            'success' => true,
            'centre' => $centre,
        ]);
    }
}
