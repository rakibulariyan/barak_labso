<?php

namespace Database\Seeders;

use App\Models\LabCalculator;
use App\Models\LabCalculatorSource;
use App\Models\LabCalculatorVersion;
use App\Models\Test;
use App\Models\TestParameter;
use App\Services\CalculatorEngineService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LftCalculatorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $engine = app(CalculatorEngineService::class);

        // Find Liver Function Test
        $lft = Test::where('test_code', 'LFT')
            ->orWhere('test_name', 'like', '%Liver Function%')
            ->first();

        if (!$lft) {
            $this->command?->warn('Liver Function Test (LFT) not found. Skipping LFT calculators.');
            return;
        }

        // Map parameter names/codes to IDs
        $parameters = TestParameter::where('test_id', $lft->id)->with('parameterTest')->get();
        $paramMap = [];

        foreach ($parameters as $p) {
            $name = strtolower(trim($p->parameter_name));
            $code = strtolower(trim($p->parameterTest->test_code ?? ''));
            $paramMap[$name] = $p;
            if ($code) {
                $paramMap[$code] = $p;
            }
        }

        // Helper to find param
        $findParam = function (array $aliases) use ($paramMap, $parameters) {
            foreach ($aliases as $alias) {
                $alias = strtolower(trim($alias));
                if (isset($paramMap[$alias])) {
                    return $paramMap[$alias];
                }
                foreach ($parameters as $p) {
                    if (str_contains(strtolower($p->parameter_name), $alias)) {
                        return $p;
                    }
                }
            }
            return null;
        };

        $totalBilirubin = $findParam(['tbill', 'total bilirubin', 's. bilirubin (total)']);
        $directBilirubin = $findParam(['dbill', 'direct bilirubin', 's. bilirubin (direct)']);
        $indirectBilirubin = $findParam(['ibill', 'indirect bilirubin', 'bilirubin( indirect)', 'bilirubin (indirect)']);

        $totalProtein = $findParam(['tp', 'total protein']);
        $albumin = $findParam(['alb', 'albumin']);
        $globulin = $findParam(['glb', 'globulin']);
        $agRatio = $findParam(['agr', 'a/g ratio', 'ag ratio']);

        $configs = [];

        // 1. Indirect Bilirubin = Total Bilirubin - Direct Bilirubin
        if ($indirectBilirubin && $totalBilirubin && $directBilirubin) {
            $formula = "[PARAM:{$totalBilirubin->id}] - [PARAM:{$directBilirubin->id}]";
            $configs[] = [
                'name' => 'Indirect Bilirubin',
                'target' => $indirectBilirubin,
                'sources' => [$totalBilirubin, $directBilirubin],
                'formula' => $formula,
                'precision' => 2,
                'rounding' => 'half_up',
                'priority' => 1,
                'description' => 'Calculated as Total Bilirubin minus Direct Bilirubin. For laboratory review.',
            ];
        }

        // 2. Globulin = Total Protein - Albumin
        if ($globulin && $totalProtein && $albumin) {
            $formula = "[PARAM:{$totalProtein->id}] - [PARAM:{$albumin->id}]";
            $configs[] = [
                'name' => 'Globulin',
                'target' => $globulin,
                'sources' => [$totalProtein, $albumin],
                'formula' => $formula,
                'precision' => 2,
                'rounding' => 'half_up',
                'priority' => 1,
                'description' => 'Calculated as Total Protein minus Albumin. For laboratory review.',
            ];
        }

        // 3. A/G Ratio = Albumin / Globulin (Priority 2: depends on Globulin)
        if ($agRatio && $albumin && $globulin) {
            $formula = "[PARAM:{$albumin->id}] / [PARAM:{$globulin->id}]";
            $configs[] = [
                'name' => 'A/G Ratio',
                'target' => $agRatio,
                'sources' => [$albumin, $globulin],
                'formula' => $formula,
                'precision' => 2,
                'rounding' => 'half_up',
                'priority' => 2,
                'description' => 'Calculated as Albumin divided by Globulin. For laboratory review.',
            ];
        }

        foreach ($configs as $cfg) {
            $target = $cfg['target'];
            $formula = $cfg['formula'];
            $displayExpr = $engine->formatDisplayExpression($formula, $lft->id);

            DB::transaction(function () use ($lft, $target, $cfg, $formula, $displayExpr) {
                $calc = LabCalculator::updateOrCreate(
                    [
                        'test_id' => $lft->id,
                        'target_parameter_id' => $target->id,
                    ],
                    [
                        'name' => $cfg['name'],
                        'description' => $cfg['description'],
                        'formula_expression' => $formula,
                        'display_expression' => $displayExpr,
                        'decimal_precision' => $cfg['precision'],
                        'rounding_mode' => $cfg['rounding'],
                        'calculation_priority' => $cfg['priority'],
                        'is_active' => true,
                        'version' => 1,
                    ]
                );

                LabCalculatorVersion::updateOrCreate(
                    [
                        'calculator_id' => $calc->id,
                        'version' => 1,
                    ],
                    [
                        'formula_expression' => $formula,
                        'display_expression' => $displayExpr,
                        'decimal_precision' => $cfg['precision'],
                        'rounding_mode' => $cfg['rounding'],
                        'calculation_priority' => $cfg['priority'],
                        'change_summary' => 'Initial example configuration for laboratory review',
                    ]
                );

                LabCalculatorSource::where('calculator_id', $calc->id)->delete();
                foreach ($cfg['sources'] as $src) {
                    LabCalculatorSource::create([
                        'calculator_id' => $calc->id,
                        'source_parameter_id' => $src->id,
                        'parameter_token' => "PARAM:{$src->id}",
                    ]);
                }
            });
        }
    }
}
