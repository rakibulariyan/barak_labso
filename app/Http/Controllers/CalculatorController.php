<?php

namespace App\Http\Controllers;

use App\Models\LabCalculator;
use App\Models\LabCalculatorVersion;
use App\Models\LabCalculatorSource;
use App\Models\Test;
use App\Models\TestParameter;
use App\Services\CalculatorEngineService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CalculatorController extends Controller
{
    protected CalculatorEngineService $calculatorEngine;

    public function __construct(CalculatorEngineService $calculatorEngine)
    {
        $this->calculatorEngine = $calculatorEngine;
    }

    /**
     * Store a newly created calculator.
     */
    public function store(Request $request, $testId)
    {
        $this->authorizeCalculatorAction('calculators.create');

        $test = Test::findOrFail($testId);

        $request->validate([
            'name' => 'required|string|max:150',
            'target_parameter_id' => 'required|integer|exists:test_parameters,id',
            'formula_expression' => 'required|string',
            'decimal_precision' => 'nullable|integer|min:0|max:6',
            'rounding_mode' => 'nullable|string|in:half_up,half_even,floor,ceil',
            'calculation_priority' => 'nullable|integer|min:1|max:1000',
            'is_active' => 'nullable|boolean',
            'description' => 'nullable|string|max:500',
        ]);

        $targetParamId = (int) $request->input('target_parameter_id');

        // Verify target parameter belongs to this test
        $targetParam = TestParameter::where('test_id', $test->id)->findOrFail($targetParamId);

        // Prevent duplicate calculator for the same target parameter on this test
        $existingCalc = LabCalculator::where('test_id', $test->id)
            ->where('target_parameter_id', $targetParamId)
            ->first();

        if ($existingCalc) {
            $msg = "A calculator is already configured for parameter '{$targetParam->parameter_name}'. Please edit the existing calculator instead.";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->withErrors(['target_parameter_id' => $msg]);
        }

        $formula = $this->calculatorEngine->canonicalizeExpression($request->input('formula_expression'));

        // Validate formula syntax, references, and circular dependencies
        $validation = $this->calculatorEngine->validateFormula($test->id, $targetParamId, $formula);

        if (!$validation['valid']) {
            $errorMsg = implode(' ', $validation['errors']);
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errorMsg, 'errors' => $validation['errors']], 422);
            }
            return redirect()->back()->withErrors(['formula_expression' => $errorMsg])->withInput();
        }

        $displayExpression = $this->calculatorEngine->formatDisplayExpression($formula, $test->id);
        $precision = (int) ($request->input('decimal_precision', 2));
        $roundingMode = $request->input('rounding_mode', 'half_up');
        $priority = (int) ($request->input('calculation_priority', 1));
        $isActive = $request->boolean('is_active', true);

        $calculator = DB::transaction(function () use (
            $test, $targetParamId, $request, $formula, $displayExpression,
            $precision, $roundingMode, $priority, $isActive, $validation
        ) {
            $calc = LabCalculator::create([
                'test_id' => $test->id,
                'target_parameter_id' => $targetParamId,
                'name' => $request->input('name'),
                'description' => $request->input('description'),
                'formula_expression' => $formula,
                'display_expression' => $displayExpression,
                'decimal_precision' => $precision,
                'rounding_mode' => $roundingMode,
                'calculation_priority' => $priority,
                'is_active' => $isActive,
                'version' => 1,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            // Save version 1
            LabCalculatorVersion::create([
                'calculator_id' => $calc->id,
                'version' => 1,
                'formula_expression' => $formula,
                'display_expression' => $displayExpression,
                'decimal_precision' => $precision,
                'rounding_mode' => $roundingMode,
                'calculation_priority' => $priority,
                'change_summary' => 'Initial configuration',
                'created_by' => Auth::id(),
            ]);

            // Save source parameters
            foreach ($validation['parameter_ids'] as $sourceId) {
                LabCalculatorSource::create([
                    'calculator_id' => $calc->id,
                    'source_parameter_id' => $sourceId,
                    'parameter_token' => "PARAM:{$sourceId}",
                ]);
            }

            return $calc;
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Calculator '{$calculator->name}' created successfully.",
                'calculator' => $calculator->load(['targetParameter', 'sources.sourceParameter']),
            ]);
        }

        return redirect()->route('tests.show', ['test' => $test->id, 'tab' => 'parameters'])
            ->with('success', "Calculator '{$calculator->name}' configured successfully.");
    }

    /**
     * Update an existing calculator.
     */
    public function update(Request $request, $testId, $calculatorId)
    {
        $this->authorizeCalculatorAction('calculators.edit');

        $test = Test::findOrFail($testId);
        $calculator = LabCalculator::where('test_id', $test->id)->findOrFail($calculatorId);

        $request->validate([
            'name' => 'required|string|max:150',
            'target_parameter_id' => 'required|integer|exists:test_parameters,id',
            'formula_expression' => 'required|string',
            'decimal_precision' => 'nullable|integer|min:0|max:6',
            'rounding_mode' => 'nullable|string|in:half_up,half_even,floor,ceil',
            'calculation_priority' => 'nullable|integer|min:1|max:1000',
            'is_active' => 'nullable|boolean',
            'description' => 'nullable|string|max:500',
            'change_summary' => 'nullable|string|max:255',
        ]);

        $targetParamId = (int) $request->input('target_parameter_id');

        // Prevent target collision with another calculator on the same test
        $existingOther = LabCalculator::where('test_id', $test->id)
            ->where('target_parameter_id', $targetParamId)
            ->where('id', '!=', $calculator->id)
            ->first();

        if ($existingOther) {
            $msg = 'Another calculator is already targeting the selected parameter.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->withErrors(['target_parameter_id' => $msg]);
        }

        $formula = $this->calculatorEngine->canonicalizeExpression($request->input('formula_expression'));

        // Validate formula with current calculator excluded from cycle check
        $validation = $this->calculatorEngine->validateFormula($test->id, $targetParamId, $formula, $calculator->id);

        if (!$validation['valid']) {
            $errorMsg = implode(' ', $validation['errors']);
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $errorMsg, 'errors' => $validation['errors']], 422);
            }
            return redirect()->back()->withErrors(['formula_expression' => $errorMsg])->withInput();
        }

        $displayExpression = $this->calculatorEngine->formatDisplayExpression($formula, $test->id);
        $precision = (int) ($request->input('decimal_precision', 2));
        $roundingMode = $request->input('rounding_mode', 'half_up');
        $priority = (int) ($request->input('calculation_priority', 1));
        $isActive = $request->boolean('is_active', true);
        $changeSummary = $request->input('change_summary', 'Formula and settings updated');

        DB::transaction(function () use (
            $calculator, $targetParamId, $request, $formula, $displayExpression,
            $precision, $roundingMode, $priority, $isActive, $changeSummary, $validation
        ) {
            $newVersion = $calculator->version + 1;

            $calculator->update([
                'target_parameter_id' => $targetParamId,
                'name' => $request->input('name'),
                'description' => $request->input('description'),
                'formula_expression' => $formula,
                'display_expression' => $displayExpression,
                'decimal_precision' => $precision,
                'rounding_mode' => $roundingMode,
                'calculation_priority' => $priority,
                'is_active' => $isActive,
                'version' => $newVersion,
                'updated_by' => Auth::id(),
            ]);

            // Save version record
            LabCalculatorVersion::create([
                'calculator_id' => $calculator->id,
                'version' => $newVersion,
                'formula_expression' => $formula,
                'display_expression' => $displayExpression,
                'decimal_precision' => $precision,
                'rounding_mode' => $roundingMode,
                'calculation_priority' => $priority,
                'change_summary' => $changeSummary,
                'created_by' => Auth::id(),
            ]);

            // Sync source dependencies
            LabCalculatorSource::where('calculator_id', $calculator->id)->delete();
            foreach ($validation['parameter_ids'] as $sourceId) {
                LabCalculatorSource::create([
                    'calculator_id' => $calculator->id,
                    'source_parameter_id' => $sourceId,
                    'parameter_token' => "PARAM:{$sourceId}",
                ]);
            }
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Calculator '{$calculator->name}' updated to version {$calculator->version}.",
                'calculator' => $calculator->fresh(['targetParameter', 'sources.sourceParameter']),
            ]);
        }

        return redirect()->route('tests.show', ['test' => $test->id, 'tab' => 'parameters'])
            ->with('success', "Calculator '{$calculator->name}' updated to version {$calculator->version}.");
    }

    /**
     * Toggle active/inactive status.
     */
    public function toggle(Request $request, $testId, $calculatorId)
    {
        $this->authorizeCalculatorAction('calculators.activate');

        $calculator = LabCalculator::where('test_id', $testId)->findOrFail($calculatorId);
        $calculator->is_active = !$calculator->is_active;
        $calculator->updated_by = Auth::id();
        $calculator->save();

        $statusStr = $calculator->is_active ? 'activated' : 'deactivated';

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_active' => $calculator->is_active,
                'message' => "Calculator '{$calculator->name}' {$statusStr}.",
            ]);
        }

        return redirect()->back()->with('success', "Calculator '{$calculator->name}' {$statusStr}.");
    }

    /**
     * Delete calculator.
     */
    public function destroy(Request $request, $testId, $calculatorId)
    {
        $this->authorizeCalculatorAction('calculators.edit');

        $calculator = LabCalculator::where('test_id', $testId)->findOrFail($calculatorId);
        $name = $calculator->name;

        DB::transaction(function () use ($calculator) {
            $calculator->sources()->delete();
            $calculator->versions()->delete();
            $calculator->delete();
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Calculator '{$name}' deleted successfully.",
            ]);
        }

        return redirect()->back()->with('success', "Calculator '{$name}' deleted successfully.");
    }

    /**
     * Test Formula with simulation values (no database side effects).
     */
    public function testFormula(Request $request, $testId)
    {
        $this->authorizeCalculatorAction('calculators.test');

        $test = Test::findOrFail($testId);

        $request->validate([
            'formula_expression' => 'required|string',
            'target_parameter_id' => 'nullable|integer',
            'decimal_precision' => 'nullable|integer|min:0|max:6',
            'rounding_mode' => 'nullable|string|in:half_up,half_even,floor,ceil',
            'sample_values' => 'nullable|array',
        ]);

        $rawFormula = $request->input('formula_expression');
        $canonical = $this->calculatorEngine->canonicalizeExpression($rawFormula);
        $targetParamId = $request->input('target_parameter_id') ? (int) $request->input('target_parameter_id') : 0;

        // Syntax & cycle validation
        $validation = $this->calculatorEngine->validateFormula($test->id, $targetParamId, $canonical);
        $displayFormula = $this->calculatorEngine->formatDisplayExpression($canonical, $test->id);

        $sourceIds = $this->calculatorEngine->extractParameterIds($canonical);
        $parameters = TestParameter::whereIn('id', $sourceIds)->get()->keyBy('id');

        $sourceList = [];
        foreach ($sourceIds as $id) {
            $p = $parameters[$id] ?? null;
            $sourceList[] = [
                'id' => $id,
                'name' => $p ? $p->parameter_name : "Param #{$id}",
                'unit' => $p ? $p->unit : '',
            ];
        }

        if (!$validation['valid']) {
            return response()->json([
                'success' => false,
                'status' => 'syntax_error',
                'display_formula' => $displayFormula,
                'sources' => $sourceList,
                'errors' => $validation['errors'],
                'message' => implode(' ', $validation['errors']),
            ], 422);
        }

        $sampleValues = $request->input('sample_values', []);
        $precision = (int) $request->input('decimal_precision', 2);
        $roundingMode = $request->input('rounding_mode', 'half_up');

        // Evaluate with provided sample values
        $evalResult = $this->calculatorEngine->evaluateFormula($canonical, $sampleValues, $precision, $roundingMode);

        return response()->json([
            'success' => true,
            'status' => $evalResult['status'],
            'display_formula' => $displayFormula,
            'canonical_formula' => $canonical,
            'sources' => $sourceList,
            'computed_value' => $evalResult['value'],
            'formatted_value' => $evalResult['formatted_value'],
            'precision' => $precision,
            'rounding_mode' => $roundingMode,
            'missing_parameters' => $evalResult['missing_parameters'],
            'inputs_used' => $evalResult['inputs_used'],
            'error_message' => $evalResult['error_message'],
        ]);
    }

    /**
     * View dependency graph for a calculator.
     */
    public function dependencies(Request $request, $testId, $calculatorId)
    {
        $this->authorizeCalculatorAction('calculators.view');

        $calculator = LabCalculator::where('test_id', $testId)
            ->with(['targetParameter', 'sources.sourceParameter'])
            ->findOrFail($calculatorId);

        // Downstream calculators: other calculators on the same test that use this calculator's target parameter as a source
        $downstream = LabCalculator::where('test_id', $testId)
            ->whereHas('sources', function ($q) use ($calculator) {
                $q->where('source_parameter_id', $calculator->target_parameter_id);
            })
            ->with('targetParameter')
            ->get();

        // Upstream calculators: calculators on the same test that calculate any of this calculator's source parameters
        $sourceParamIds = $calculator->sources->pluck('source_parameter_id')->toArray();
        $upstream = LabCalculator::where('test_id', $testId)
            ->whereIn('target_parameter_id', $sourceParamIds)
            ->with('targetParameter')
            ->get();

        return response()->json([
            'success' => true,
            'calculator' => [
                'id' => $calculator->id,
                'name' => $calculator->name,
                'target' => $calculator->targetParameter->parameter_name ?? '—',
                'formula' => $calculator->display_expression,
                'priority' => $calculator->calculation_priority,
            ],
            'sources' => $calculator->sources->map(function ($s) {
                return [
                    'id' => $s->source_parameter_id,
                    'name' => $s->sourceParameter->parameter_name ?? "Param #{$s->source_parameter_id}",
                    'unit' => $s->sourceParameter->unit ?? '',
                ];
            }),
            'upstream_calculators' => $upstream->map(fn($c) => ['id' => $c->id, 'name' => $c->name, 'target' => $c->targetParameter->parameter_name ?? '']),
            'downstream_calculators' => $downstream->map(fn($c) => ['id' => $c->id, 'name' => $c->name, 'target' => $c->targetParameter->parameter_name ?? '']),
        ]);
    }

    /**
     * View formula version history.
     */
    public function history(Request $request, $testId, $calculatorId)
    {
        $this->authorizeCalculatorAction('calculators.history');

        $calculator = LabCalculator::where('test_id', $testId)
            ->with('targetParameter')
            ->findOrFail($calculatorId);

        $versions = LabCalculatorVersion::where('calculator_id', $calculator->id)
            ->with('creator')
            ->orderByDesc('version')
            ->get()
            ->map(function ($v) {
                return [
                    'version' => $v->version,
                    'display_expression' => $v->display_expression,
                    'decimal_precision' => $v->decimal_precision,
                    'rounding_mode' => $v->rounding_mode,
                    'calculation_priority' => $v->calculation_priority,
                    'change_summary' => $v->change_summary,
                    'created_by' => $v->creator->name ?? 'System',
                    'created_at' => $v->created_at ? $v->created_at->format('d M Y, h:i A') : '—',
                ];
            });

        return response()->json([
            'success' => true,
            'calculator_name' => $calculator->name,
            'target_parameter' => $calculator->targetParameter->parameter_name ?? '—',
            'current_version' => $calculator->version,
            'versions' => $versions,
        ]);
    }

    /**
     * Helper to authorize calculator action with fallback to settings permissions.
     */
    protected function authorizeCalculatorAction(string $ability): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        // Active admin always authorized
        if ($user->status === 'active' && $user->hasRole('admin')) {
            return;
        }

        // Check specific calculator permission or fallback
        if ($user->hasPermission($ability)) {
            return;
        }

        // Fallbacks for administrators/settings managers
        $fallback = match ($ability) {
            'calculators.view', 'calculators.history' => 'settings.view',
            'calculators.create', 'calculators.edit', 'calculators.activate' => 'settings.edit',
            'calculators.test' => 'settings.view',
            default => 'settings.edit',
        };

        if ($user->hasPermission($fallback)) {
            return;
        }

        abort(403, "Unauthorized: missing '{$ability}' permission.");
    }
}
