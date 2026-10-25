<?php

namespace App\Http\Controllers;

use App\Models\Test;
use App\Models\TestParameter;
use App\Models\TestResultOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TestResultOptionController extends Controller
{
    /**
     * Store a new result option for a Test or TestParameter.
     */
    public function store(Request $request, $testId = null)
    {
        $this->authorize('settings.edit');

        $isParameter = $request->filled('test_parameter_id');
        $paramId = $request->input('test_parameter_id');
        $effectiveTestId = $testId ?: $request->input('test_id');

        if ($isParameter) {
            $param = TestParameter::findOrFail($paramId);
            $targetType = 'parameter';
            $uniqueRule = Rule::unique('test_result_options', 'option_value')
                ->where(fn ($q) => $q->where('test_parameter_id', $param->id));
        } else {
            $test = Test::findOrFail($effectiveTestId);
            $targetType = 'test';
            $uniqueRule = Rule::unique('test_result_options', 'option_value')
                ->where(fn ($q) => $q->where('test_id', $test->id));
        }

        $validated = $request->validate([
            'option_label' => 'required|string|max:255',
            'option_value' => ['required', 'string', 'max:255', $uniqueRule],
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ], [
            'option_value.unique' => 'An option with this stored value already exists for this test/parameter.',
        ]);

        $nextSort = $validated['sort_order'] ?? null;
        if ($nextSort === null) {
            $maxSort = $isParameter
                ? TestResultOption::where('test_parameter_id', $paramId)->max('sort_order')
                : TestResultOption::where('test_id', $effectiveTestId)->max('sort_order');
            $nextSort = ($maxSort ?? 0) + 1;
        }

        $option = TestResultOption::create([
            'test_id' => $isParameter ? null : $effectiveTestId,
            'test_parameter_id' => $isParameter ? $paramId : null,
            'option_label' => $validated['option_label'],
            'option_value' => $validated['option_value'],
            'sort_order' => $nextSort,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Result option '{$option->option_label}' created successfully.",
                'option' => $option,
            ]);
        }

        $redirectId = $isParameter ? $param->test_id : $effectiveTestId;
        return redirect()->route('tests.show', $redirectId)->with('success', "Result option '{$option->option_label}' added successfully.");
    }

    /**
     * Update an existing result option.
     */
    public function update(Request $request, $id)
    {
        $this->authorize('settings.edit');

        $option = TestResultOption::findOrFail($id);

        if ($option->test_parameter_id) {
            $uniqueRule = Rule::unique('test_result_options', 'option_value')
                ->where(fn ($q) => $q->where('test_parameter_id', $option->test_parameter_id))
                ->ignore($option->id);
            $redirectTestId = $option->testParameter ? $option->testParameter->test_id : null;
        } else {
            $uniqueRule = Rule::unique('test_result_options', 'option_value')
                ->where(fn ($q) => $q->where('test_id', $option->test_id))
                ->ignore($option->id);
            $redirectTestId = $option->test_id;
        }

        $validated = $request->validate([
            'option_label' => 'required|string|max:255',
            'option_value' => ['required', 'string', 'max:255', $uniqueRule],
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ], [
            'option_value.unique' => 'An option with this stored value already exists.',
        ]);

        $option->update([
            'option_label' => $validated['option_label'],
            'option_value' => $validated['option_value'],
            'sort_order' => $validated['sort_order'] ?? $option->sort_order,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $option->is_active,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Result option '{$option->option_label}' updated successfully.",
                'option' => $option,
            ]);
        }

        return redirect()->route('tests.show', $redirectTestId)->with('success', "Result option '{$option->option_label}' updated successfully.");
    }

    /**
     * Toggle active status of an option.
     */
    public function toggle(Request $request, $id)
    {
        $this->authorize('settings.edit');

        $option = TestResultOption::findOrFail($id);
        $option->is_active = !$option->is_active;
        $option->save();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Option status changed to " . ($option->is_active ? 'Active' : 'Inactive') . ".",
                'is_active' => $option->is_active,
            ]);
        }

        $redirectTestId = $option->test_parameter_id ? ($option->testParameter->test_id ?? null) : $option->test_id;
        return redirect()->route('tests.show', $redirectTestId)->with('success', 'Option status updated.');
    }

    /**
     * Delete an option.
     */
    public function destroy(Request $request, $id)
    {
        $this->authorize('settings.edit');

        $option = TestResultOption::findOrFail($id);
        $redirectTestId = $option->test_parameter_id ? ($option->testParameter->test_id ?? null) : $option->test_id;
        $label = $option->option_label;
        $option->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Result option '{$label}' removed successfully.",
            ]);
        }

        return redirect()->route('tests.show', $redirectTestId)->with('success', "Result option '{$label}' removed successfully.");
    }

    /**
     * Reorder options.
     */
    public function reorder(Request $request)
    {
        $this->authorize('settings.edit');

        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:test_result_options,id',
        ]);

        $ids = $request->input('ids');

        DB::transaction(function () use ($ids) {
            foreach ($ids as $index => $id) {
                TestResultOption::where('id', $id)->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Result options order updated successfully.',
        ]);
    }

    /**
     * Update predefined options configuration for a Test.
     */
    public function updateTestConfig(Request $request, $id)
    {
        $this->authorize('settings.edit');

        $test = Test::findOrFail($id);

        $test->update([
            'has_predefined_options' => $request->boolean('has_predefined_options'),
            'allow_custom_text' => $request->boolean('allow_custom_text'),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Predefined result options configuration updated.',
                'has_predefined_options' => $test->has_predefined_options,
                'allow_custom_text' => $test->allow_custom_text,
            ]);
        }

        return redirect()->route('tests.show', $test->id)->with('success', 'Predefined result options configuration updated.');
    }

    /**
     * Update predefined options configuration for a Parameter.
     */
    public function updateParameterConfig(Request $request, $paramId)
    {
        $this->authorize('settings.edit');

        $param = TestParameter::findOrFail($paramId);

        $param->update([
            'has_predefined_options' => $request->boolean('has_predefined_options'),
            'allow_custom_text' => $request->boolean('allow_custom_text'),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Parameter predefined result options configuration updated.',
                'has_predefined_options' => $param->has_predefined_options,
                'allow_custom_text' => $param->allow_custom_text,
            ]);
        }

        return redirect()->route('tests.show', $param->test_id)->with('success', 'Parameter predefined options updated.');
    }
}
