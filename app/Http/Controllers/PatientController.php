<?php

namespace App\Http\Controllers;

use App\Models\DocumentSequence;
use App\Models\Patient;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('patients.view');

        if ($request->ajax()) {
            $patients = Patient::query();
            
            return DataTables::of($patients)
                ->editColumn('age', function ($row) {
                    return $row->age_display;
                })
                ->addColumn('action', function ($row) {
                    $user = auth()->user();
                    $isAdmin = $user && $user->hasRole('admin');
                    $actions = '<a href="' . route('patients.show', $row->id) . '" class="btn btn-xs btn-info" title="View Patient History"><i class="fas fa-eye"></i> History</a>';

                    if ($user && ($user->hasPermission('patients.edit') || $isAdmin)) {
                        $actions .= ' <a href="' . route('patients.edit', $row->id) . '" class="btn btn-xs btn-primary ml-1" title="Edit Patient Info"><i class="fas fa-edit"></i> Edit</a>';
                    }

                    if ($user && ($user->hasPermission('patients.delete') || $isAdmin)) {
                        $actions .= ' <button type="button" class="btn btn-xs btn-outline-danger btn-delete-single-patient ml-1" data-id="' . $row->id . '" data-patient-id="' . $row->patient_id . '" data-name="' . e($row->name) . '" title="Delete Patient"><i class="fas fa-trash-alt"></i></button>';
                    }

                    return $actions;
                })
                ->make(true);
        }

        return view('patients.index');
    }

    public function create()
    {
        $this->authorize('patients.create');
        return redirect()->route('registration.create');
    }

    public function store(Request $request)
    {
        $this->authorize('patients.create');

        $request->validate([
            'name' => 'required|string|max:255',
            'gender' => 'required|in:male,female,other',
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
        ]);

        if (!$request->dob) {
            if (is_null($request->age_years) && is_null($request->age_months) && is_null($request->age_days)) {
                return redirect()->back()->withErrors(['age' => 'Either Date of Birth or some Age component (Years, Months, or Days) is required.'])->withInput();
            }
        }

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

        $patientId = Patient::generateUniquePatientId();

        Patient::create([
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
            'blood_group' => $request->blood_group,
            'emergency_contact' => $request->emergency_contact,
            'address' => $request->address,
            'city' => $request->city,
            'state' => $request->state,
            'pincode' => $request->pincode,
            'registered_by' => auth()->id(),
        ]);

        return redirect()->route('patients.index')->with('success', 'Patient registered successfully with ID: ' . $patientId);
    }

    public function show($id)
    {
        $this->authorize('patients.view');
        
        $patient = Patient::with([
            'registrar',
            'labOrders.creator',
            'labOrders.orderTests.test',
            'invoices'
        ])->findOrFail($id);

        return view('patients.show', compact('patient'));
    }

    public function edit($id)
    {
        $this->authorize('patients.edit');
        $patient = Patient::findOrFail($id);
        return view('patients.edit', compact('patient'));
    }

    public function update(Request $request, $id)
    {
        $this->authorize('patients.edit');

        $patient = Patient::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'gender' => 'required|in:male,female,other',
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
        ]);

        if (!$request->dob) {
            if (is_null($request->age_years) && is_null($request->age_months) && is_null($request->age_days)) {
                return redirect()->back()->withErrors(['age' => 'Either Date of Birth or some Age component (Years, Months, or Days) is required.'])->withInput();
            }
        }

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

        $patient->update([
            'name' => $request->name,
            'gender' => $request->gender,
            'dob' => $request->dob,
            'age' => $age,
            'age_years' => $ageYears,
            'age_months' => $ageMonths,
            'age_days' => $ageDays,
            'mobile' => $request->mobile,
            'email' => $request->email,
            'blood_group' => $request->blood_group,
            'emergency_contact' => $request->emergency_contact,
            'address' => $request->address,
            'city' => $request->city,
            'state' => $request->state,
            'pincode' => $request->pincode,
        ]);

        return redirect()->route('patients.show', $patient->id)->with('success', 'Patient information updated successfully.');
    }

    public function searchAjax(Request $request)
    {
        $this->authorize('patients.view');
        $rawQuery = trim((string)$request->query('q', ''));

        if (empty($rawQuery)) {
            return response()->json(['found' => false, 'patients' => []]);
        }

        // Clean leading +91 / 91 / 0 prefixes if user entered formatted phone
        $cleanPhone = preg_replace('/^\+?91|^0/', '', preg_replace('/\D/', '', $rawQuery));

        $query = Patient::query();

        $query->where(function ($q) use ($rawQuery, $cleanPhone) {
            $q->where('patient_id', $rawQuery)
              ->orWhere('patient_id', 'like', "%{$rawQuery}%")
              ->orWhere('mobile', $rawQuery);

            if (!empty($cleanPhone)) {
                $q->orWhere('mobile', $cleanPhone)
                  ->orWhere('mobile', 'like', "%{$cleanPhone}%");
            }

            if (strlen($rawQuery) >= 3) {
                $q->orWhere('name', 'like', "%{$rawQuery}%");
            }
        });

        $matches = $query->latest('id')->limit(10)->get();

        if ($matches->isNotEmpty()) {
            $patientsList = $matches->map(function ($patient) {
                return [
                    'id' => $patient->id,
                    'patient_id' => $patient->patient_id,
                    'name' => $patient->name,
                    'gender' => $patient->gender,
                    'dob' => $patient->dob ? $patient->dob->format('Y-m-d') : null,
                    'age' => $patient->age,
                    'age_display' => $patient->age_display,
                    'age_years' => $patient->age_years,
                    'age_months' => $patient->age_months,
                    'age_days' => $patient->age_days,
                    'mobile' => $patient->mobile,
                    'email' => $patient->email,
                    'blood_group' => $patient->blood_group,
                    'emergency_contact' => $patient->emergency_contact,
                    'address' => $patient->address,
                    'city' => $patient->city,
                    'state' => $patient->state,
                    'pincode' => $patient->pincode,
                ];
            })->values()->toArray();

            return response()->json([
                'found' => true,
                'patient' => $patientsList[0], // Backward compatibility with single patient response
                'patients' => $patientsList,
            ]);
        }

        return response()->json(['found' => false, 'patients' => []]);
    }

    public function bulkDelete(Request $request)
    {
        $user = auth()->user();
        if (!$user || (!$user->hasRole('admin') && !$user->hasPermission('patients.delete'))) {
            abort(403, 'Unauthorized action. You do not have permission to delete patient records.');
        }

        $request->validate([
            'patient_ids' => 'required|array|min:1',
            'patient_ids.*' => 'required|integer|exists:patients,id',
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

        $result = \App\Services\PatientDeletionService::bulkDelete(
            $request->patient_ids,
            $request->deletion_reason,
            $request->deletion_remarks,
            $user
        );

        if (!$result['success'] && $result['deleted_count'] === 0) {
            return response()->json($result, 422);
        }

        return response()->json($result);
    }

    public function destroy(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user || (!$user->hasRole('admin') && !$user->hasPermission('patients.delete'))) {
            abort(403, 'Unauthorized action. You do not have permission to delete patient records.');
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

        $result = \App\Services\PatientDeletionService::bulkDelete([$id], $reason, $remarks, $user);

        if (!$result['success'] && $result['deleted_count'] === 0) {
            $errorMsg = !empty($result['blocked_details']) ? $result['blocked_details'][0]['error'] : $result['message'];
            if ($request->ajax()) {
                return response()->json($result, 422);
            }
            return redirect()->route('patients.index')->with('error', $errorMsg);
        }

        if ($request->ajax()) {
            return response()->json($result);
        }

        return redirect()->route('patients.index')->with('success', $result['message']);
    }
}
