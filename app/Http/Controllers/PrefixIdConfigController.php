<?php

namespace App\Http\Controllers;

use App\Models\PrefixIdConfig;
use App\Models\PrefixIdSequence;
use App\Services\AuditLogger;
use App\Services\PrefixIdService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PrefixIdConfigController extends Controller
{
    public function index()
    {
        $this->authorize('settings.view');

        $configs = PrefixIdConfig::orderBy('id')->get()->map(function ($config) {
            $currentNext = PrefixIdService::getCurrentAndNext($config);
            $config->period_key = $currentNext['period_key'];
            $config->current_number = $currentNext['current_number'];
            $config->next_number = $currentNext['next_number'];
            $config->current_id = $currentNext['current_id'];
            $config->next_id = $currentNext['next_id'];
            return $config;
        });

        return view('settings.prefix_config.index', compact('configs'));
    }

    public function edit($id)
    {
        $this->authorize('settings.edit');

        $config = PrefixIdConfig::findOrFail($id);
        $currentNext = PrefixIdService::getCurrentAndNext($config);

        return view('settings.prefix_config.edit', compact('config', 'currentNext'));
    }

    public function update(Request $request, $id)
    {
        $this->authorize('settings.edit');

        $config = PrefixIdConfig::findOrFail($id);

        $request->validate([
            'prefix' => 'required|string|max:30|regex:/^[A-Za-z0-9_\-\/]+$/',
            'format' => 'required|string|max:100',
            'padding' => 'required|integer|min:1|max:12',
            'reset_period' => ['required', Rule::in(['never', 'daily', 'monthly', 'yearly'])],
            'starting_number' => 'required|integer|min:1',
            'is_active' => 'required|boolean',
            'description' => 'nullable|string|max:500',
        ], [
            'prefix.regex' => 'The prefix may only contain letters, numbers, hyphens, slashes and underscores.',
        ]);

        [$isValid, $tokenError] = PrefixIdService::validateFormat($request->format);
        if (!$isValid) {
            return redirect()->back()->withInput()->withErrors(['format' => $tokenError]);
        }

        $oldAttributes = $config->only([
            'prefix', 'format', 'padding', 'reset_period', 'starting_number', 'is_active', 'description'
        ]);

        $config->update([
            'prefix' => strtoupper(trim($request->prefix)),
            'format' => trim($request->format),
            'padding' => (int)$request->padding,
            'reset_period' => $request->reset_period,
            'starting_number' => (int)$request->starting_number,
            'is_active' => (bool)$request->is_active,
            'description' => $request->description,
        ]);

        if (function_exists('activity')) {
            activity('settings')
                ->performedOn($config)
                ->causedBy(auth()->user())
                ->withProperties(['old' => $oldAttributes, 'new' => $config->only(array_keys($oldAttributes))])
                ->log("Updated Prefix ID Configuration for {$config->display_name} ({$config->entity_key})");
        }

        return redirect()->route('settings.prefix_config.index')
            ->with('success', "Prefix ID Configuration for '{$config->display_name}' updated successfully.");
    }

    public function resetSequence(Request $request, $id)
    {
        $this->authorize('settings.edit');

        $config = PrefixIdConfig::findOrFail($id);

        $request->validate([
            'new_starting_number' => 'required|integer|min:0',
        ]);

        $newVal = (int)$request->new_starting_number;
        $periodKey = PrefixIdService::resolvePeriodKey($config->reset_period, now());

        DB::transaction(function () use ($config, $periodKey, $newVal) {
            $seq = PrefixIdSequence::where('prefix_id_config_id', $config->id)
                ->where('period_key', $periodKey)
                ->lockForUpdate()
                ->first();

            $oldNum = $seq ? $seq->current_number : 0;

            if ($seq) {
                $seq->current_number = $newVal;
                $seq->save();
            } else {
                PrefixIdSequence::create([
                    'prefix_id_config_id' => $config->id,
                    'period_key' => $periodKey,
                    'current_number' => $newVal,
                ]);
            }

            if (function_exists('activity')) {
                activity('settings')
                    ->performedOn($config)
                    ->causedBy(auth()->user())
                    ->withProperties(['period_key' => $periodKey, 'old_sequence' => $oldNum, 'new_sequence' => $newVal])
                    ->log("Reset sequence for {$config->display_name} in period {$periodKey} from {$oldNum} to {$newVal}");
            }
        });

        return redirect()->route('settings.prefix_config.index')
            ->with('success', "Sequence for '{$config->display_name}' ({$periodKey}) reset successfully to {$newVal}.");
    }

    public function previewAjax(Request $request)
    {
        $this->authorize('settings.view');

        $format = $request->input('format', '{PREFIX}-{YYYY}-{SEQ}');
        $prefix = $request->input('prefix', 'BLS');
        $padding = (int)$request->input('padding', 5);
        $seq = (int)$request->input('sequence', 1);

        [$isValid, $tokenError] = PrefixIdService::validateFormat($format);
        if (!$isValid) {
            return response()->json([
                'success' => false,
                'error' => $tokenError,
            ], 422);
        }

        $formatted = PrefixIdService::preview([
            'format' => $format,
            'prefix' => $prefix,
            'padding' => $padding,
            'starting_number' => $seq,
        ], $seq);

        return response()->json([
            'success' => true,
            'preview' => $formatted,
        ]);
    }
}
