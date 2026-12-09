<?php

namespace App\Http\Controllers;

use App\Exports\PatientsExport;
use App\Models\DocumentSequence;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\Setting;
use App\Services\PaymentService;
use App\Support\DateRangeFilter;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class PatientController extends Controller
{
    protected function buildFilteredPatientQuery(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));
        $dateRangeInput = $request->input('date_range', DateRangeFilter::DEFAULT_PRESET);
        $dateFromInput = $request->input('date_from');
        $dateToInput = $request->input('date_to');
        $gender = $request->input('gender', 'all');
        $ageGroup = $request->input('age_group', 'all');
        $city = trim((string) $request->input('city', 'all'));

        $sortBy = $request->input('sort_by', 'created_at');
        if (!in_array($sortBy, ['patient_id', 'name', 'age', 'city', 'last_visit_at', 'created_at'], true)) {
            $sortBy = 'created_at';
        }
        $sortDir = strtolower((string) $request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $baseQuery = Patient::query();

        if ($search !== '') {
            $baseQuery->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('patient_id', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%");
            });
        }

        if ($gender && $gender !== 'all' && in_array($gender, ['male', 'female', 'other'], true)) {
            $baseQuery->where('gender', $gender);
        } else {
            $gender = 'all';
        }

        if ($ageGroup && $ageGroup !== 'all' && in_array($ageGroup, ['child', 'teen', 'adult', 'senior'], true)) {
            match ($ageGroup) {
                'child' => $baseQuery->where('age', '<=', 12),
                'teen' => $baseQuery->whereBetween('age', [13, 19]),
                'adult' => $baseQuery->whereBetween('age', [20, 59]),
                'senior' => $baseQuery->where('age', '>=', 60),
            };
        } else {
            $ageGroup = 'all';
        }

        if ($city !== '' && $city !== 'all') {
            $baseQuery->where('city', $city);
        } else {
            $city = 'all';
        }

        $resolvedDate = DateRangeFilter::resolve($dateRangeInput, $dateFromInput, $dateToInput);
        $dateFilteredQuery = (clone $baseQuery)
            ->filterDateRange($resolvedDate['preset'], $dateFromInput, $dateToInput);

        $tableQuery = (clone $dateFilteredQuery)
            ->withCount([
                'labOrders',
                'invoices',
                'labOrders as valid_visits_count' => fn(Builder $q) => $q->where('status', '!=', 'cancelled'),
            ])
            ->withMax(
                ['labOrders as last_visit_at' => fn(Builder $q) => $q->where('status', '!=', 'cancelled')],
                'created_at'
            );

        $filters = [
            'search' => $search,
            'date_range' => $resolvedDate['preset'],
            'date_from' => $resolvedDate['date_from'],
            'date_to' => $resolvedDate['date_to'],
            'resolved_date' => $resolvedDate,
            'gender' => $gender,
            'age_group' => $ageGroup,
            'city' => $city,
        ];

        return [$baseQuery, $dateFilteredQuery, $tableQuery, $filters, $sortBy, $sortDir];
    }

    protected function applyPatientSorting(Builder $query, string $sortBy, string $sortDir): Builder
    {
        if ($sortBy === 'last_visit_at') {
            return $query->orderByRaw('last_visit_at IS NULL ASC')->orderBy('last_visit_at', $sortDir);
        }

        return $query->orderBy('patients.' . $sortBy, $sortDir);
    }

    protected function computePatientKpis(Builder $baseQuery, Builder $dateFilteredQuery, array $resolvedDate): array
    {
        $totalPatients = (clone $dateFilteredQuery)->count();
        $newPatients = $totalPatients;

        $utcStart = $resolvedDate['utc_start'] ?? null;
        $utcEnd = $resolvedDate['utc_end'] ?? null;

        // Returning patients: matching patients with >= 2 valid visits, and (when date-bounded) at least 1 valid visit in range
        $returningQuery = (clone $baseQuery)
            ->whereHas('labOrders', fn(Builder $q) => $q->where('status', '!=', 'cancelled'), '>=', 2);

        if ($utcStart || $utcEnd) {
            $returningQuery->whereHas('labOrders', function (Builder $q) use ($utcStart, $utcEnd) {
                $q->where('status', '!=', 'cancelled');
                if ($utcStart && $utcEnd) {
                    $q->whereBetween('created_at', [$utcStart, $utcEnd]);
                } elseif ($utcStart) {
                    $q->where('created_at', '>=', $utcStart);
                } elseif ($utcEnd) {
                    $q->where('created_at', '<=', $utcEnd);
                }
            });
        }
        $returningPatients = $returningQuery->count();

        // Total Visits: valid (non-cancelled) lab orders for matching patients within selected period
        $visitsQuery = LabOrder::where('status', '!=', 'cancelled')
            ->whereIn('patient_id', (clone $baseQuery)->select('patients.id'));

        if ($utcStart && $utcEnd) {
            $visitsQuery->whereBetween('created_at', [$utcStart, $utcEnd]);
        } elseif ($utcStart) {
            $visitsQuery->where('created_at', '>=', $utcStart);
        } elseif ($utcEnd) {
            $visitsQuery->where('created_at', '<=', $utcEnd);
        }
        $totalVisits = $visitsQuery->count();

        return [
            'totalPatients' => $totalPatients,
            'newPatients' => $newPatients,
            'returningPatients' => $returningPatients,
            'totalVisits' => $totalVisits,
        ];
    }

    protected function buildPatientFilterSummary(array $filters): ?string
    {
        $parts = [];
        if (!empty($filters['resolved_date'])) {
            $parts[] = DateRangeFilter::summaryLabel($filters['resolved_date']);
        }
        if (($filters['gender'] ?? 'all') !== 'all') {
            $parts[] = 'Gender: ' . ucfirst($filters['gender']);
        }
        if (($filters['age_group'] ?? 'all') !== 'all') {
            $parts[] = 'Age: ' . ucfirst($filters['age_group']);
        }
        if (($filters['city'] ?? 'all') !== 'all') {
            $parts[] = 'City: ' . $filters['city'];
        }
        if (!empty($filters['search'])) {
            $parts[] = 'Search: "' . $filters['search'] . '"';
        }

        return empty($parts) ? null : implode(' | ', $parts);
    }

    public function index(Request $request)
    {
        $this->authorize('patients.view');

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        [$baseQuery, $dateFilteredQuery, $tableQuery, $filters, $sortBy, $sortDir] = $this->buildFilteredPatientQuery($request);
        $kpis = $this->computePatientKpis($baseQuery, $dateFilteredQuery, $filters['resolved_date']);

        $patients = $this->applyPatientSorting($tableQuery, $sortBy, $sortDir)
            ->paginate($perPage)
            ->withQueryString();

        if ($request->ajax() || $request->input('ajax') == 1) {
            $html = view('patients.partials.patients_table', compact('patients', 'sortBy', 'sortDir'))->render();
            return response()->json([
                'html' => $html,
                'kpis' => $kpis,
                'totalCount' => $patients->total(),
            ]);
        }

        $cities = Patient::whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        return view('patients.index', compact(
            'patients',
            'kpis',
            'filters',
            'perPage',
            'sortBy',
            'sortDir',
            'cities'
        ));
    }

    public function exportPdf(Request $request)
    {
        $this->authorize('patients.view');

        [$baseQuery, $dateFilteredQuery, $tableQuery, $filters, $sortBy, $sortDir] = $this->buildFilteredPatientQuery($request);
        $kpis = $this->computePatientKpis($baseQuery, $dateFilteredQuery, $filters['resolved_date']);
        $patients = $this->applyPatientSorting($tableQuery, $sortBy, $sortDir)->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildPatientFilterSummary($filters);

        $pdf = Pdf::loadView('patients.exports.patients_pdf', compact(
            'patients',
            'kpis',
            'labName',
            'exportDate',
            'filterSummary'
        ))->setPaper('a4', 'landscape');

        $filename = 'Patients_Directory_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.pdf';
        return $pdf->download($filename);
    }

    public function exportExcel(Request $request)
    {
        $this->authorize('patients.view');

        [$baseQuery, $dateFilteredQuery, $tableQuery, $filters, $sortBy, $sortDir] = $this->buildFilteredPatientQuery($request);
        $patients = $this->applyPatientSorting($tableQuery, $sortBy, $sortDir)->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildPatientFilterSummary($filters);

        $filename = 'Patients_Directory_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.xlsx';
        return Excel::download(
            new PatientsExport($patients, $labName, $exportDate, $filterSummary),
            $filename
        );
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
