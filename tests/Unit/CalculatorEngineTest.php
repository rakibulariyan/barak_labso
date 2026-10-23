<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\CalculatorEngineService;

class CalculatorEngineTest extends TestCase
{
    protected CalculatorEngineService $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->engine = new CalculatorEngineService();
    }

    public function test_basic_arithmetic()
    {
        // 10 + 5
        $res = $this->engine->evaluateFormula('[PARAM:1] + [PARAM:2]', [1 => 10, 2 => 5]);
        $this->assertEquals('calculated', $res['status']);
        $this->assertEquals(15.0, $res['value']);
        $this->assertEquals('15.00', $res['formatted_value']);

        // 20 - 7
        $res = $this->engine->evaluateFormula('[PARAM:1] - [PARAM:2]', [1 => 20, 2 => 7]);
        $this->assertEquals(13.0, $res['value']);

        // 4 * 6
        $res = $this->engine->evaluateFormula('[PARAM:1] * [PARAM:2]', [1 => 4, 2 => 6]);
        $this->assertEquals(24.0, $res['value']);

        // 10 / 4
        $res = $this->engine->evaluateFormula('[PARAM:1] / [PARAM:2]', [1 => 10, 2 => 4]);
        $this->assertEquals(2.5, $res['value']);
    }

    public function test_nested_expressions_and_operator_precedence()
    {
        // 2 + 3 * 4 = 14
        $res = $this->engine->evaluateFormula('[PARAM:1] + [PARAM:2] * [PARAM:3]', [1 => 2, 2 => 3, 3 => 4]);
        $this->assertEquals(14.0, $res['value']);

        // (2 + 3) * 4 = 20
        $res = $this->engine->evaluateFormula('([PARAM:1] + [PARAM:2]) * [PARAM:3]', [1 => 2, 2 => 3, 3 => 4]);
        $this->assertEquals(20.0, $res['value']);

        // Functions: ROUND((10 / 3), 2)
        $res = $this->engine->evaluateFormula('ROUND([PARAM:1] / [PARAM:2], 2)', [1 => 10, 2 => 3]);
        $this->assertEquals(3.33, $res['value']);

        // SQRT and POW: SQRT(POW(3, 2) + POW(4, 2)) = 5
        $res = $this->engine->evaluateFormula('SQRT(POW([PARAM:1], 2) + POW([PARAM:2], 2))', [1 => 3, 2 => 4]);
        $this->assertEquals(5.0, $res['value']);
    }

    public function test_division_by_zero_handling()
    {
        $res = $this->engine->evaluateFormula('[PARAM:1] / [PARAM:2]', [1 => 10, 2 => 0]);
        $this->assertEquals('error', $res['status']);
        $this->assertStringContainsString('Division by zero', $res['error_message']);
    }

    public function test_missing_source_values()
    {
        $res = $this->engine->evaluateFormula('[PARAM:1] - [PARAM:2]', [1 => 10]);
        $this->assertEquals('pending', $res['status']);
        $this->assertContains(2, $res['missing_parameters']);

        $resEmpty = $this->engine->evaluateFormula('[PARAM:1] - [PARAM:2]', [1 => 10, 2 => '']);
        $this->assertEquals('pending', $resEmpty['status']);
        $this->assertContains(2, $resEmpty['missing_parameters']);
    }

    public function test_decimal_precision_and_rounding_modes()
    {
        // 10 / 3 = 3.333333...
        // 3 decimal places
        $res = $this->engine->evaluateFormula('[PARAM:1] / [PARAM:2]', [1 => 10, 2 => 3], 3, 'half_up');
        $this->assertEquals(3.333, $res['value']);
        $this->assertEquals('3.333', $res['formatted_value']);

        // 2.555 -> half_up vs floor
        $resHalfUp = $this->engine->evaluateFormula('[PARAM:1]', [1 => 2.555], 2, 'half_up');
        $this->assertEquals(2.56, $resHalfUp['value']);

        $resFloor = $this->engine->evaluateFormula('[PARAM:1]', [1 => 2.559], 2, 'floor');
        $this->assertEquals(2.55, $resFloor['value']);

        $resCeil = $this->engine->evaluateFormula('[PARAM:1]', [1 => 2.551], 2, 'ceil');
        $this->assertEquals(2.56, $resCeil['value']);
    }

    public function test_token_canonicalization_and_extraction()
    {
        $formula = '{10} - [P:20] + [PARAM:30]';
        $canonical = $this->engine->canonicalizeExpression($formula);
        $this->assertEquals('[PARAM:10] - [PARAM:20] + [PARAM:30]', $canonical);

        $ids = $this->engine->extractParameterIds($formula);
        $this->assertEquals([10, 20, 30], $ids);
    }
}
