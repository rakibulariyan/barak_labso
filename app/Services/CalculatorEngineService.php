<?php

namespace App\Services;

use App\Models\LabCalculator;
use App\Models\Test;
use App\Models\TestParameter;
use App\Models\Result;
use App\Models\CalculationProvenance;
use Illuminate\Support\Facades\DB;
use Exception;

class CalculatorEngineService
{
    /**
     * Supported mathematical functions.
     */
    protected const SUPPORTED_FUNCTIONS = [
        'ROUND', 'ABS', 'MIN', 'MAX', 'SQRT', 'POW', 'FLOOR', 'CEIL', 'LOG', 'LN', 'EXP'
    ];

    /**
     * Supported mathematical constants.
     */
    protected const SUPPORTED_CONSTANTS = [
        'PI' => M_PI,
        'E' => M_E,
    ];

    /**
     * Extract parameter IDs referenced in an expression.
     * Supported token formats: [PARAM:123], [P:123], {123}
     *
     * @param string $expression
     * @return array<int>
     */
    public function extractParameterIds(string $expression): array
    {
        $canonical = $this->canonicalizeExpression($expression);
        $parameterIds = [];

        // Match [PARAM:123]
        if (preg_match_all('/\[PARAM:(\d+)\]/i', $canonical, $matches)) {
            foreach ($matches[1] as $id) {
                $parameterIds[] = (int) $id;
            }
        }

        return array_values(array_unique($parameterIds));
    }

    /**
     * Standardize formula tokens to canonical [PARAM:id] format.
     */
    public function canonicalizeExpression(string $expression): string
    {
        // Replace {123} or [P:123] with [PARAM:123]
        $expression = preg_replace('/\{(?:PARAM|P)?:?(\d+)\}/i', '[PARAM:$1]', $expression);
        $expression = preg_replace('/\[P:(\d+)\]/i', '[PARAM:$1]', $expression);
        return trim($expression);
    }

    /**
     * Convert canonical expression to human-readable display string using parameter names.
     */
    public function formatDisplayExpression(string $expression, int $testId): string
    {
        $canonical = $this->canonicalizeExpression($expression);
        $paramIds = $this->extractParameterIds($canonical);

        if (empty($paramIds)) {
            return $canonical;
        }

        $parameters = TestParameter::whereIn('id', $paramIds)
            ->with('parameterTest')
            ->get()
            ->keyBy('id');

        return preg_replace_callback('/\[PARAM:(\d+)\]/i', function ($matches) use ($parameters) {
            $id = (int) $matches[1];
            if (isset($parameters[$id])) {
                return '[' . $parameters[$id]->parameter_name . ']';
            }
            return '[Param #' . $id . ']';
        }, $canonical);
    }

    /**
     * Validate an expression for syntax, parameter validity, and cycle freedom.
     *
     * @param int $testId
     * @param int $targetParameterId
     * @param string $expression
     * @param int|null $currentCalculatorId
     * @return array{valid: bool, errors: array<string>, parameter_ids: array<int>}
     */
    public function validateFormula(int $testId, int $targetParameterId, string $expression, ?int $currentCalculatorId = null): array
    {
        $errors = [];
        $canonical = $this->canonicalizeExpression($expression);

        if (trim($canonical) === '') {
            return [
                'valid' => false,
                'errors' => ['Formula expression cannot be empty.'],
                'parameter_ids' => [],
            ];
        }

        // 1. Extract and validate source parameters
        $sourceIds = $this->extractParameterIds($canonical);

        if (empty($sourceIds)) {
            $errors[] = 'Formula must reference at least one source parameter.';
        }

        if (in_array($targetParameterId, $sourceIds, true)) {
            $errors[] = 'Direct self-reference detected: Target parameter cannot reference itself in its own formula.';
        }

        // Verify all source parameters belong to the target test and exist
        $validTestParams = TestParameter::where('test_id', $testId)
            ->whereIn('id', $sourceIds)
            ->pluck('id')
            ->toArray();

        $invalidParams = array_diff($sourceIds, $validTestParams);
        if (!empty($invalidParams)) {
            $errors[] = 'The formula references parameter(s) that do not belong to this test: #' . implode(', #', $invalidParams);
        }

        // 2. Syntax validation via safe tokenizer & RPN builder
        try {
            $tokens = $this->tokenize($canonical);
            $rpn = $this->shuntingYard($tokens);

            // Test dry-run with dummy values of 1.0 to ensure structure is evaluable
            $dummyInputs = [];
            foreach ($sourceIds as $id) {
                $dummyInputs[$id] = 1.0;
            }
            $this->evaluateRpn($rpn, $dummyInputs);
        } catch (Exception $e) {
            $errors[] = 'Formula syntax error: ' . $e->getMessage();
        }

        // 3. Circular dependency detection against existing active calculators
        $cycle = $this->detectCycles($testId, $targetParameterId, $sourceIds, $currentCalculatorId);
        if ($cycle !== null) {
            $errors[] = 'Circular dependency detected: ' . implode(' → ', $cycle);
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'parameter_ids' => $sourceIds,
        ];
    }

    /**
     * Check for circular dependencies in the test's dependency graph.
     *
     * @param int $testId
     * @param int $newTargetId
     * @param array<int> $newSourceIds
     * @param int|null $currentCalculatorId
     * @return array<string>|null Cycle path of parameter names if cycle exists, null otherwise
     */
    public function detectCycles(int $testId, int $newTargetId, array $newSourceIds, ?int $currentCalculatorId = null): ?array
    {
        // Build adjacency graph: target -> [sources]
        // Target depends on sources, meaning an edge exists from Target to each Source (or vice-versa).
        // Let's use edges: Source -> Target (data flow direction)
        $graph = []; // sourceId => [targetIds that depend on it]

        $calculators = LabCalculator::where('test_id', $testId)
            ->where('is_active', true)
            ->when($currentCalculatorId, fn($q) => $q->where('id', '!=', $currentCalculatorId))
            ->with('sources')
            ->get();

        foreach ($calculators as $calc) {
            $t = $calc->target_parameter_id;
            foreach ($calc->sources as $src) {
                $s = $src->source_parameter_id;
                $graph[$s][] = $t;
            }
        }

        // Add the proposed calculator's edges
        foreach ($newSourceIds as $s) {
            $graph[$s][] = $newTargetId;
        }

        // Run cycle detection (DFS with visited states: 0 = unvisited, 1 = visiting, 2 = visited)
        $allNodes = array_unique(array_merge(array_keys($graph), ...array_values($graph)));
        $state = [];
        $path = [];

        foreach ($allNodes as $node) {
            $state[$node] = 0;
        }

        $cyclePath = [];
        foreach ($allNodes as $node) {
            if ($state[$node] === 0) {
                if ($this->dfsDetectCycle($node, $graph, $state, $path, $cyclePath)) {
                    // Map IDs to parameter names for friendly display
                    $params = TestParameter::whereIn('id', $cyclePath)->get()->keyBy('id');
                    $readablePath = array_map(function ($id) use ($params) {
                        return $params[$id]->parameter_name ?? "Param #{$id}";
                    }, $cyclePath);

                    return $readablePath;
                }
            }
        }

        return null;
    }

    protected function dfsDetectCycle($node, array &$graph, array &$state, array &$path, array &$cyclePath): bool
    {
        $state[$node] = 1; // visiting
        $path[] = $node;

        if (isset($graph[$node])) {
            foreach ($graph[$node] as $neighbor) {
                if ($state[$neighbor] === 1) {
                    // Cycle found! Extract cycle path
                    $startIdx = array_search($neighbor, $path, true);
                    $cyclePath = array_slice($path, $startIdx);
                    $cyclePath[] = $neighbor; // close loop
                    return true;
                }
                if ($state[$neighbor] === 0) {
                    if ($this->dfsDetectCycle($neighbor, $graph, $state, $path, $cyclePath)) {
                        return true;
                    }
                }
            }
        }

        array_pop($path);
        $state[$node] = 2; // visited
        return false;
    }

    /**
     * Evaluate a formula with provided input values.
     *
     * @param string $expression
     * @param array<int|string, float|int|string|null> $inputs Map of parameter_id => numeric value
     * @param int $precision
     * @param string $roundingMode
     * @return array{
     *     status: 'calculated'|'pending'|'error',
     *     value: float|null,
     *     formatted_value: string|null,
     *     error_message: string|null,
     *     missing_parameters: array<int>,
     *     inputs_used: array<int, mixed>
     * }
     */
    public function evaluateFormula(string $expression, array $inputs, int $precision = 2, string $roundingMode = 'half_up'): array
    {
        $canonical = $this->canonicalizeExpression($expression);
        $sourceIds = $this->extractParameterIds($canonical);

        $missing = [];
        $numericInputs = [];
        $inputsUsed = [];

        foreach ($sourceIds as $id) {
            $val = $inputs[$id] ?? $inputs[(string) $id] ?? null;

            if ($val === null || trim((string) $val) === '') {
                $missing[] = $id;
                continue;
            }

            if (!is_numeric($val)) {
                return [
                    'status' => 'error',
                    'value' => null,
                    'formatted_value' => null,
                    'error_message' => "Non-numeric input for parameter #{$id}.",
                    'missing_parameters' => [],
                    'inputs_used' => $inputsUsed,
                ];
            }

            $numericInputs[$id] = (float) $val;
            $inputsUsed[$id] = $val;
        }

        if (!empty($missing)) {
            return [
                'status' => 'pending',
                'value' => null,
                'formatted_value' => null,
                'error_message' => 'Waiting for required inputs.',
                'missing_parameters' => $missing,
                'inputs_used' => $inputsUsed,
            ];
        }

        try {
            $tokens = $this->tokenize($canonical);
            $rpn = $this->shuntingYard($tokens);
            $rawResult = $this->evaluateRpn($rpn, $numericInputs);

            if (!is_finite($rawResult)) {
                return [
                    'status' => 'error',
                    'value' => null,
                    'formatted_value' => null,
                    'error_message' => 'Calculation produced a non-finite or infinite number.',
                    'missing_parameters' => [],
                    'inputs_used' => $inputsUsed,
                ];
            }

            // Apply precision and rounding
            $roundedValue = $this->applyRounding($rawResult, $precision, $roundingMode);
            $formattedValue = number_format($roundedValue, $precision, '.', '');

            return [
                'status' => 'calculated',
                'value' => $roundedValue,
                'formatted_value' => $formattedValue,
                'error_message' => null,
                'missing_parameters' => [],
                'inputs_used' => $inputsUsed,
            ];
        } catch (Exception $e) {
            return [
                'status' => 'error',
                'value' => null,
                'formatted_value' => null,
                'error_message' => $e->getMessage(),
                'missing_parameters' => [],
                'inputs_used' => $inputsUsed,
            ];
        }
    }

    /**
     * Recalculate all active calculators for a test or set of tests, in topological order.
     *
     * @param int $testId
     * @param array<int, float|string|null> $parameterValues Map of [param_id => value]
     * @return array<int, array{
     *     calculator_id: int,
     *     target_parameter_id: int,
     *     status: 'calculated'|'pending'|'error',
     *     value: float|null,
     *     formatted_value: string|null,
     *     error_message: string|null,
     *     inputs_used: array
     * }>
     */
    public function recalculateTestCalculators(int $testId, array $parameterValues): array
    {
        $calculators = LabCalculator::where('test_id', $testId)
            ->where('is_active', true)
            ->with(['sources', 'targetParameter'])
            ->orderBy('calculation_priority')
            ->get();

        if ($calculators->isEmpty()) {
            return [];
        }

        // Topologically sort calculators so dependencies evaluate in correct sequence
        $sortedCalculators = $this->topologicallySortCalculators($calculators);

        $results = [];
        $workingValues = $parameterValues;

        foreach ($sortedCalculators as $calculator) {
            $eval = $this->evaluateFormula(
                $calculator->formula_expression,
                $workingValues,
                $calculator->decimal_precision,
                $calculator->rounding_mode
            );

            $targetParamId = $calculator->target_parameter_id;

            $results[$targetParamId] = [
                'calculator_id' => $calculator->id,
                'target_parameter_id' => $targetParamId,
                'status' => $eval['status'],
                'value' => $eval['value'],
                'computed_value' => $eval['value'],
                'formatted_value' => $eval['formatted_value'],
                'error_message' => $eval['error_message'],
                'missing_parameters' => $eval['missing_parameters'] ?? [],
                'inputs_used' => $eval['inputs_used'] ?? [],
            ];

            // Propagate newly calculated value into working values for downstream calculators!
            if ($eval['status'] === 'calculated' && $eval['formatted_value'] !== null) {
                $workingValues[$targetParamId] = $eval['formatted_value'];
            } else {
                // Invalidate downstream parameters if an upstream dependency is pending or error
                unset($workingValues[$targetParamId]);
            }
        }

        return $results;
    }

    /**
     * Topologically sort a collection of LabCalculator models.
     */
    protected function topologicallySortCalculators($calculators): array
    {
        $calcMap = [];
        $inDegree = [];
        $adjacency = []; // paramId => [targetParamIds]

        foreach ($calculators as $calc) {
            $targetId = $calc->target_parameter_id;
            $calcMap[$targetId] = $calc;
            $inDegree[$targetId] = 0;
            $adjacency[$targetId] = [];
        }

        foreach ($calculators as $calc) {
            $targetId = $calc->target_parameter_id;
            foreach ($calc->sources as $source) {
                $srcId = $source->source_parameter_id;
                if (isset($calcMap[$srcId])) {
                    // Downstream dependency
                    $adjacency[$srcId][] = $targetId;
                    $inDegree[$targetId]++;
                }
            }
        }

        // Kahn's algorithm
        $queue = [];
        foreach ($inDegree as $id => $deg) {
            if ($deg === 0) {
                $queue[] = $id;
            }
        }

        $sorted = [];
        while (!empty($queue)) {
            $u = array_shift($queue);
            $sorted[] = $calcMap[$u];

            foreach ($adjacency[$u] as $v) {
                $inDegree[$v]--;
                if ($inDegree[$v] === 0) {
                    $queue[] = $v;
                }
            }
        }

        // If cycle or unvisited, append remaining in priority order
        if (count($sorted) < $calculators->count()) {
            foreach ($calculators as $calc) {
                if (!in_array($calc, $sorted, true)) {
                    $sorted[] = $calc;
                }
            }
        }

        return $sorted;
    }

    /**
     * Apply configured rounding mode to numeric value.
     */
    public function applyRounding(float $value, int $precision, string $mode): float
    {
        $precision = max(0, min(6, $precision));
        $mode = strtolower($mode ?: 'half_up');

        switch ($mode) {
            case 'half_even':
                return round($value, $precision, PHP_ROUND_HALF_EVEN);
            case 'floor':
                $factor = pow(10, $precision);
                return floor($value * $factor) / $factor;
            case 'ceil':
                $factor = pow(10, $precision);
                return ceil($value * $factor) / $factor;
            case 'half_up':
            default:
                return round($value, $precision, PHP_ROUND_HALF_UP);
        }
    }

    // ==========================================
    // SAFE EXPRESSION PARSER & EVALUATOR (AST/RPN)
    // ==========================================

    /**
     * Tokenize expression string safely.
     */
    protected function tokenize(string $expression): array
    {
        $tokens = [];
        $len = strlen($expression);
        $i = 0;

        while ($i < $len) {
            $ch = $expression[$i];

            // 1. Skip whitespace
            if (ctype_space($ch)) {
                $i++;
                continue;
            }

            // 2. Parameter token: [PARAM:123]
            if ($ch === '[') {
                $closePos = strpos($expression, ']', $i);
                if ($closePos === false) {
                    throw new Exception('Unclosed bracket in expression at position ' . $i);
                }
                $paramToken = substr($expression, $i, $closePos - $i + 1);
                if (!preg_match('/^\[(?:PARAM|P):(\d+)\]$/i', $paramToken, $m)) {
                    throw new Exception('Invalid parameter token format: ' . $paramToken);
                }
                $tokens[] = ['type' => 'param', 'value' => (int) $m[1]];
                $i = $closePos + 1;
                continue;
            }

            // 3. Numbers: float or integer
            if (ctype_digit($ch) || ($ch === '.' && $i + 1 < $len && ctype_digit($expression[$i + 1]))) {
                $numStr = '';
                while ($i < $len && (ctype_digit($expression[$i]) || $expression[$i] === '.')) {
                    $numStr .= $expression[$i];
                    $i++;
                }
                if (substr_count($numStr, '.') > 1) {
                    throw new Exception('Invalid numeric literal with multiple decimal points: ' . $numStr);
                }
                $tokens[] = ['type' => 'number', 'value' => (float) $numStr];
                continue;
            }

            // 4. Function or Constant identifier
            if (ctype_alpha($ch)) {
                $ident = '';
                while ($i < $len && (ctype_alnum($expression[$i]) || $expression[$i] === '_')) {
                    $ident .= $expression[$i];
                    $i++;
                }
                $upperIdent = strtoupper($ident);
                if (in_array($upperIdent, self::SUPPORTED_FUNCTIONS, true)) {
                    $tokens[] = ['type' => 'function', 'value' => $upperIdent];
                } elseif (array_key_exists($upperIdent, self::SUPPORTED_CONSTANTS)) {
                    $tokens[] = ['type' => 'number', 'value' => (float) self::SUPPORTED_CONSTANTS[$upperIdent]];
                } else {
                    throw new Exception('Unsupported function or constant: ' . $ident);
                }
                continue;
            }

            // 5. Operators and Punctuation
            if (in_array($ch, ['+', '-', '*', '/', '%', '^', '(', ')', ','], true)) {
                // Check if '-' or '+' is unary operator
                if ($ch === '-' || $ch === '+') {
                    $lastToken = end($tokens);
                    $isUnary = false;
                    if ($lastToken === false) {
                        $isUnary = true;
                    } elseif ($lastToken['type'] === 'operator' || ($lastToken['type'] === 'punct' && $lastToken['value'] === '(') || ($lastToken['type'] === 'punct' && $lastToken['value'] === ',')) {
                        $isUnary = true;
                    }

                    if ($isUnary) {
                        if ($ch === '-') {
                            $tokens[] = ['type' => 'operator', 'value' => 'u-', 'precedence' => 4, 'assoc' => 'right'];
                        }
                        // unary '+' can simply be ignored
                        $i++;
                        continue;
                    }
                }

                if ($ch === '(' || $ch === ')' || $ch === ',') {
                    $tokens[] = ['type' => 'punct', 'value' => $ch];
                } else {
                    $assoc = ($ch === '^') ? 'right' : 'left';
                    $prec = match ($ch) {
                        '^' => 4,
                        '*', '/', '%' => 2,
                        '+', '-' => 1,
                        default => 0,
                    };
                    $tokens[] = ['type' => 'operator', 'value' => $ch, 'precedence' => $prec, 'assoc' => $assoc];
                }
                $i++;
                continue;
            }

            throw new Exception("Unexpected character in expression: '{$ch}' at index {$i}");
        }

        return $tokens;
    }

    /**
     * Dijkstra's Shunting-Yard algorithm: converts infix tokens to RPN.
     */
    protected function shuntingYard(array $tokens): array
    {
        $outputQueue = [];
        $operatorStack = [];

        foreach ($tokens as $token) {
            if ($token['type'] === 'number' || $token['type'] === 'param') {
                $outputQueue[] = $token;
            } elseif ($token['type'] === 'function') {
                $operatorStack[] = $token;
            } elseif ($token['type'] === 'punct' && $token['value'] === ',') {
                while (!empty($operatorStack) && end($operatorStack)['value'] !== '(') {
                    $outputQueue[] = array_pop($operatorStack);
                }
                if (empty($operatorStack)) {
                    throw new Exception('Comma outside of function parentheses or mismatched parentheses.');
                }
            } elseif ($token['type'] === 'operator') {
                while (!empty($operatorStack)) {
                    $top = end($operatorStack);
                    if ($top['type'] === 'operator') {
                        $cond1 = ($token['assoc'] === 'left' && $token['precedence'] <= $top['precedence']);
                        $cond2 = ($token['assoc'] === 'right' && $token['precedence'] < $top['precedence']);
                        if ($cond1 || $cond2) {
                            $outputQueue[] = array_pop($operatorStack);
                            continue;
                        }
                    } elseif ($top['type'] === 'function') {
                        $outputQueue[] = array_pop($operatorStack);
                        continue;
                    }
                    break;
                }
                $operatorStack[] = $token;
            } elseif ($token['type'] === 'punct' && $token['value'] === '(') {
                $operatorStack[] = $token;
            } elseif ($token['type'] === 'punct' && $token['value'] === ')') {
                $foundLeftParen = false;
                while (!empty($operatorStack)) {
                    $top = array_pop($operatorStack);
                    if ($top['type'] === 'punct' && $top['value'] === '(') {
                        $foundLeftParen = true;
                        break;
                    }
                    $outputQueue[] = $top;
                }
                if (!$foundLeftParen) {
                    throw new Exception('Mismatched parentheses: closing bracket without matching opening bracket.');
                }
                if (!empty($operatorStack) && end($operatorStack)['type'] === 'function') {
                    $outputQueue[] = array_pop($operatorStack);
                }
            }
        }

        while (!empty($operatorStack)) {
            $top = array_pop($operatorStack);
            if ($top['type'] === 'punct') {
                throw new Exception('Mismatched parentheses: unclosed parenthesis.');
            }
            $outputQueue[] = $top;
        }

        return $outputQueue;
    }

    /**
     * Evaluates Reverse Polish Notation token stream.
     */
    protected function evaluateRpn(array $rpn, array $inputs): float
    {
        $stack = [];

        foreach ($rpn as $token) {
            if ($token['type'] === 'number') {
                $stack[] = (float) $token['value'];
            } elseif ($token['type'] === 'param') {
                $paramId = $token['value'];
                if (!isset($inputs[$paramId])) {
                    throw new Exception("Missing input for parameter #{$paramId}");
                }
                $stack[] = (float) $inputs[$paramId];
            } elseif ($token['type'] === 'operator') {
                $op = $token['value'];

                if ($op === 'u-') {
                    if (empty($stack)) {
                        throw new Exception('Syntax error: missing operand for unary negation.');
                    }
                    $val = array_pop($stack);
                    $stack[] = -$val;
                    continue;
                }

                if (count($stack) < 2) {
                    throw new Exception("Syntax error: insufficient operands for operator '{$op}'.");
                }

                $b = array_pop($stack);
                $a = array_pop($stack);

                $res = match ($op) {
                    '+' => $a + $b,
                    '-' => $a - $b,
                    '*' => $a * $b,
                    '/' => $this->safeDivide($a, $b),
                    '%' => $this->safeModulo($a, $b),
                    '^' => pow($a, $b),
                    default => throw new Exception("Unknown operator: {$op}"),
                };

                $stack[] = (float) $res;
            } elseif ($token['type'] === 'function') {
                $fn = $token['value'];

                if ($fn === 'ROUND') {
                    if (count($stack) >= 2) {
                        $prec = (int) array_pop($stack);
                        $val = array_pop($stack);
                        $stack[] = round($val, $prec);
                    } elseif (count($stack) >= 1) {
                        $val = array_pop($stack);
                        $stack[] = round($val, 2);
                    } else {
                        throw new Exception('ROUND function requires at least 1 argument.');
                    }
                } elseif ($fn === 'POW') {
                    if (count($stack) < 2) {
                        throw new Exception('POW function requires 2 arguments.');
                    }
                    $exp = array_pop($stack);
                    $base = array_pop($stack);
                    $stack[] = pow($base, $exp);
                } elseif ($fn === 'MIN') {
                    if (count($stack) < 2) {
                        throw new Exception('MIN function requires at least 2 arguments.');
                    }
                    $b = array_pop($stack);
                    $a = array_pop($stack);
                    $stack[] = min($a, $b);
                } elseif ($fn === 'MAX') {
                    if (count($stack) < 2) {
                        throw new Exception('MAX function requires at least 2 arguments.');
                    }
                    $b = array_pop($stack);
                    $a = array_pop($stack);
                    $stack[] = max($a, $b);
                } elseif (in_array($fn, ['ABS', 'SQRT', 'FLOOR', 'CEIL', 'LOG', 'LN', 'EXP'], true)) {
                    if (empty($stack)) {
                        throw new Exception("Function {$fn} requires 1 argument.");
                    }
                    $val = array_pop($stack);
                    $stack[] = match ($fn) {
                        'ABS' => abs($val),
                        'SQRT' => ($val < 0) ? throw new Exception('SQRT operand cannot be negative.') : sqrt($val),
                        'FLOOR' => floor($val),
                        'CEIL' => ceil($val),
                        'LOG', 'LN' => ($val <= 0) ? throw new Exception('LOG operand must be positive.') : log($val),
                        'EXP' => exp($val),
                    };
                }
            }
        }

        if (count($stack) !== 1) {
            throw new Exception('Malformed expression: multiple unconnected values on evaluation stack.');
        }

        return (float) array_pop($stack);
    }

    protected function safeDivide(float $a, float $b): float
    {
        if (abs($b) < 1e-12) {
            throw new Exception('Division by zero.');
        }
        return $a / $b;
    }

    protected function safeModulo(float $a, float $b): float
    {
        if (abs($b) < 1e-12) {
            throw new Exception('Modulo by zero.');
        }
        return fmod($a, $b);
    }
}
