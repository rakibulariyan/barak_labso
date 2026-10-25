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
        } else {
            $test = Test::findOrFail($effectiveTestId);
        }

        $rawResultOption = trim((string)$request->input('result_option', ''));
        $rawOptionLabel = trim((string)$request->input('option_label', ''));
        $rawOptionValue = trim((string)$request->input('option_value', ''));

        $resultOption = $rawResultOption !== '' ? $rawResultOption : ($rawOptionLabel !== '' ? $rawOptionLabel : $rawOptionValue);

        if ($resultOption === '') {
            $errorMsg = 'The result option field is required.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                    'errors' => ['result_option' => [$errorMsg]],
                ], 422);
            }
            return back()->withErrors(['result_option' => $errorMsg])->withInput();
        }

        if (mb_strlen($resultOption) > 255) {
            $errorMsg = 'The result option must not be greater than 255 characters.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                    'errors' => ['result_option' => [$errorMsg]],
                ], 422);
            }
            return back()->withErrors(['result_option' => $errorMsg])->withInput();
        }

        $candidates = array_unique(array_filter([
            $resultOption,
            $rawOptionLabel,
            $rawOptionValue,
        ]));

        // Case-insensitive duplicate check within test or parameter
        $duplicateExists = TestResultOption::where(function ($q) use ($isParameter, $paramId, $effectiveTestId) {
            if ($isParameter) {
                $q->where('test_parameter_id', $paramId);
            } else {
                $q->where('test_id', $effectiveTestId);
            }
        })->where(function ($q) use ($candidates) {
            foreach ($candidates as $candidate) {
                $q->orWhereRaw('LOWER(option_value) = ?', [mb_strtolower($candidate)])
                  ->orWhereRaw('LOWER(option_label) = ?', [mb_strtolower($candidate)]);
            }
        })->exists();

        if ($duplicateExists) {
            $errorMsg = "The result option '{$resultOption}' already exists for this test/parameter.";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                    'errors' => [
                        'result_option' => [$errorMsg],
                        'option_value' => [$errorMsg],
                        'option_label' => [$errorMsg],
                    ],
                ], 422);
            }
            return back()->withErrors([
                'result_option' => $errorMsg,
                'option_value' => $errorMsg,
                'option_label' => $errorMsg,
            ])->withInput();
        }

        $nextSort = $request->input('sort_order');
        if ($nextSort === null || $nextSort === '') {
            $maxSort = $isParameter
                ? TestResultOption::where('test_parameter_id', $paramId)->max('sort_order')
                : TestResultOption::where('test_id', $effectiveTestId)->max('sort_order');
            $nextSort = ($maxSort ?? 0) + 1;
        }

        $option = TestResultOption::create([
            'test_id' => $isParameter ? null : $effectiveTestId,
            'test_parameter_id' => $isParameter ? $paramId : null,
            'option_label' => $resultOption,
            'option_value' => $resultOption,
            'sort_order' => (int)$nextSort,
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
        $redirectTestId = $option->test_parameter_id
            ? ($option->testParameter ? $option->testParameter->test_id : null)
            : $option->test_id;

        $rawResultOption = trim((string)$request->input('result_option', ''));
        $rawOptionLabel = trim((string)$request->input('option_label', ''));
        $rawOptionValue = trim((string)$request->input('option_value', ''));

        $resultOption = $rawResultOption !== '' ? $rawResultOption : ($rawOptionLabel !== '' ? $rawOptionLabel : $rawOptionValue);

        if ($resultOption === '') {
            $errorMsg = 'The result option field is required.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                    'errors' => ['result_option' => [$errorMsg]],
                ], 422);
            }
            return back()->withErrors(['result_option' => $errorMsg])->withInput();
        }

        if (mb_strlen($resultOption) > 255) {
            $errorMsg = 'The result option must not be greater than 255 characters.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                    'errors' => ['result_option' => [$errorMsg]],
                ], 422);
            }
            return back()->withErrors(['result_option' => $errorMsg])->withInput();
        }

        $candidates = array_unique(array_filter([
            $resultOption,
            $rawOptionLabel,
            $rawOptionValue,
        ]));

        // Case-insensitive duplicate check excluding self
        $duplicateExists = TestResultOption::where('id', '!=', $option->id)
            ->where(function ($q) use ($option) {
                if ($option->test_parameter_id) {
                    $q->where('test_parameter_id', $option->test_parameter_id);
                } else {
                    $q->where('test_id', $option->test_id);
                }
            })
            ->where(function ($q) use ($candidates) {
                foreach ($candidates as $candidate) {
                    $q->orWhereRaw('LOWER(option_value) = ?', [mb_strtolower($candidate)])
                      ->orWhereRaw('LOWER(option_label) = ?', [mb_strtolower($candidate)]);
                }
            })->exists();

        if ($duplicateExists) {
            $errorMsg = "The result option '{$resultOption}' already exists for this test/parameter.";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                    'errors' => [
                        'result_option' => [$errorMsg],
                        'option_value' => [$errorMsg],
                        'option_label' => [$errorMsg],
                    ],
                ], 422);
            }
            return back()->withErrors([
                'result_option' => $errorMsg,
                'option_value' => $errorMsg,
                'option_label' => $errorMsg,
            ])->withInput();
        }

        $option->update([
            'option_label' => $resultOption,
            'option_value' => $resultOption,
            'sort_order' => $request->filled('sort_order') ? (int)$request->input('sort_order') : $option->sort_order,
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
