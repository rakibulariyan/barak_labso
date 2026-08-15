<?php

namespace App\Http\Controllers;

use App\Models\Test;
use App\Models\TestParameter;
use App\Models\ReferenceRange;
use App\Models\TestPrice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TestController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('settings.view');

        $search = $request->input('search');
        $status = $request->input('status');

        $query = Test::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('test_code', 'like', "%{$search}%")
                  ->orWhere('test_name', 'like', "%{$search}%");
            });
        }

        if ($status !== null && $status !== '') {
            $query->where('is_active', $status === 'active');
        }

        $tests = $query->withCount('parameters')->latest()->paginate(15);

        if ($request->ajax() || $request->input('ajax') == 1) {
            return view('tests.partials.table', compact('tests'))->render();
        }

        // Calculate summary cards
        $totalTests = Test::count();
        $activeTests = Test::where('is_active', true)->count();
        $inactiveTests = Test::where('is_active', false)->count();

        return view('tests.index', compact('tests', 'search', 'status', 'totalTests', 'activeTests', 'inactiveTests'));
    }

    public function create()
    {
        $this->authorize('settings.edit');
        return view('tests.create');
    }

    public function store(Request $request)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'test_code' => 'required|string|unique:tests,test_code|max:20',
            'test_name' => 'required|string|max:255',
            'sample_type' => 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'effective_from' => 'required|date',
        ]);

        $test = DB::transaction(function () use ($request) {
            $test = Test::create([
                'test_code' => strtoupper($request->input('test_code')),
                'test_name' => $request->input('test_name'),
                'sample_type' => $request->input('sample_type'),
                'price' => $request->input('price'),
                'is_active' => true,
            ]);

            TestPrice::create([
                'test_id' => $test->id,
                'price' => $request->input('price'),
                'effective_from' => $request->input('effective_from'),
                'is_current' => true,
            ]);

            return $test;
        });

        return redirect()->route('tests.show', $test->id)->with('success', 'Test created successfully. Now configure parameters.');
    }

    public function show($id)
    {
        $this->authorize('settings.view');

        $test = Test::with([
            'parameters' => function ($q) {
                $q->orderBy('sort_order');
            },
            'parameters.referenceRanges',
            'prices' => function ($q) {
                $q->orderBy('effective_from', 'desc');
            }
        ])->findOrFail($id);

        // Check if test is used in transactions to lock its test code
        $isUsedInOrders = DB::table('order_tests')->where('test_id', $test->id)->exists();

        return view('tests.show', compact('test', 'isUsedInOrders'));
    }

    public function update(Request $request, $id)
    {
        $this->authorize('settings.edit');

        $test = Test::findOrFail($id);
        $isUsedInOrders = DB::table('order_tests')->where('test_id', $test->id)->exists();

        $rules = [
            'test_name' => 'required|string|max:255',
            'sample_type' => 'required|string|max:100',
            'is_active' => 'required|boolean',
        ];

        if (!$isUsedInOrders) {
            $rules['test_code'] = 'required|string|max:20|unique:tests,test_code,' . $id;
        }

        $request->validate($rules);

        $test->test_name = $request->input('test_name');
        $test->sample_type = $request->input('sample_type');
        $test->is_active = $request->input('is_active');

        if (!$isUsedInOrders) {
            $test->test_code = strtoupper($request->input('test_code'));
        }

        $test->save();

        return redirect()->route('tests.show', $test->id)->with('success', 'Test details updated successfully.');
    }

    public function changePrice(Request $request, $id)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'price' => 'required|numeric|min:0',
            'effective_from' => 'required|date',
        ]);

        $test = Test::findOrFail($id);
        $newPrice = $request->input('price');
        $effectiveFrom = $request->input('effective_from');

        DB::transaction(function () use ($test, $newPrice, $effectiveFrom) {
            // End date current price
            TestPrice::where('test_id', $test->id)
                ->where('is_current', true)
                ->update([
                    'is_current' => false,
                    'effective_to' => date('Y-m-d', strtotime($effectiveFrom . ' -1 day')),
                ]);

            // Add new price
            TestPrice::create([
                'test_id' => $test->id,
                'price' => $newPrice,
                'effective_from' => $effectiveFrom,
                'is_current' => true,
            ]);

            // Update local test current price field
            $test->update(['price' => $newPrice]);
        });

        return redirect()->route('tests.show', $test->id)->with('success', 'Price updated successfully.');
    }

    public function addParameter(Request $request, $id)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'parameter_name' => 'required|string|max:255',
            'result_type' => 'required|string|max:50',
            'unit' => 'nullable|string|max:20',
        ]);

        $test = Test::findOrFail($id);

        $nextSort = TestParameter::where('test_id', $test->id)->max('sort_order') + 1;

        $param = TestParameter::create([
            'test_id' => $test->id,
            'parameter_name' => $request->input('parameter_name'),
            'result_type' => $request->input('result_type'),
            'unit' => $request->input('unit'),
            'sort_order' => $nextSort,
            'is_active' => true,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            $test->load('parameters');
            $html = view('tests.partials.parameters_rows', compact('test'))->render();
            return response()->json([
                'success' => true,
                'message' => 'Parameter added successfully.',
                'html' => $html
            ]);
        }

        return redirect()->route('tests.show', $test->id)->with('success', 'Parameter added to test successfully.');
    }

    public function updateParameter(Request $request, $paramId)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'parameter_name' => 'required|string|max:255',
            'result_type' => 'required|string|max:50',
            'unit' => 'nullable|string|max:20',
        ]);

        $param = TestParameter::findOrFail($paramId);
        $param->update([
            'parameter_name' => $request->input('parameter_name'),
            'result_type' => $request->input('result_type'),
            'unit' => $request->input('unit'),
        ]);

        return redirect()->route('tests.show', $param->test_id)->with('success', 'Parameter updated successfully.');
    }

    public function toggleParameterStatus(Request $request, $paramId)
    {
        $this->authorize('settings.edit');

        $param = TestParameter::findOrFail($paramId);
        $param->is_active = !$param->is_active;
        $param->save();

        return redirect()->route('tests.show', $param->test_id)->with('success', 'Parameter status toggled successfully.');
    }

    public function reorderParameters(Request $request)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:test_parameters,id',
        ]);

        $ids = $request->input('ids');
        
        DB::transaction(function () use ($ids) {
            foreach ($ids as $index => $id) {
                TestParameter::where('id', $id)->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json(['success' => true, 'message' => 'Parameters order updated.']);
    }

    public function saveReferenceRange(Request $request, $paramId)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'gender' => 'required|in:male,female,all',
            'age_min' => 'nullable|integer|min:0',
            'age_max' => 'nullable|integer|min:0',
            'reference_type' => 'required|in:between,less_than,less_than_equal,greater_than,greater_than_equal,text',
            'normal_min' => 'required_if:reference_type,between,greater_than,greater_than_equal|nullable|numeric',
            'normal_max' => 'required_if:reference_type,between,less_than,less_than_equal|nullable|numeric',
            'critical_low' => 'nullable|numeric|min:0',
            'critical_high' => 'nullable|numeric|min:0',
            'text_reference' => 'required_if:reference_type,text|nullable|string|max:255',
        ]);

        $referenceType = $request->input('reference_type');
        $normalMin = $request->input('normal_min');
        $normalMax = $request->input('normal_max');
        $textReference = $request->input('text_reference');

        if ($referenceType === 'between') {
            if ($normalMin !== null && $normalMax !== null && $normalMin > $normalMax) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'normal_min' => 'Minimum value must not be greater than maximum value.'
                ]);
            }
        } elseif ($referenceType === 'less_than' || $referenceType === 'less_than_equal') {
            $normalMin = null;
            $textReference = null;
        } elseif ($referenceType === 'greater_than' || $referenceType === 'greater_than_equal') {
            $normalMax = null;
            $textReference = null;
        } elseif ($referenceType === 'text') {
            $normalMin = null;
            $normalMax = null;
        }

        $param = TestParameter::findOrFail($paramId);

        ReferenceRange::updateOrCreate(
            [
                'test_parameter_id' => $paramId,
                'gender' => $request->input('gender'),
                'age_min' => $request->input('age_min'),
                'age_max' => $request->input('age_max'),
            ],
            [
                'reference_type' => $referenceType,
                'normal_min' => $normalMin,
                'normal_max' => $normalMax,
                'critical_low' => $request->input('critical_low'),
                'critical_high' => $request->input('critical_high'),
                'text_reference' => $textReference,
            ]
        );

        return redirect()->route('tests.show', $param->test_id)->with('success', 'Reference range configured successfully.');
    }

    // Generate and download laboratory test price list as PDF
    public function downloadPriceList()
    {
        $this->authorize('settings.view');

        $categories = \App\Models\TestCategory::with(['tests' => function ($q) {
            $q->where('is_active', true)->orderBy('test_name');
        }])->orderBy('name')->get();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.price_list', compact('categories'))->setPaper('a4', 'portrait');

        return $pdf->download('Getwell_Diagnostic_Centre_Price_List.pdf');
    }
}
