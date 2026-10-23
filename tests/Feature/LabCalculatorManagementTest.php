<?php

namespace Tests\Feature;

use App\Models\LabCalculator;
use App\Models\LabCalculatorVersion;
use App\Models\Role;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\TestParameter;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LabCalculatorManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $unauthorizedUser;
    protected TestDepartment $dept;
    protected Test $test;
    protected TestParameter $paramA;
    protected TestParameter $paramB;
    protected TestParameter $paramC;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator', 'is_active' => true]);
        $this->adminUser = User::where('status', 'active')->whereHas('roles', fn($q) => $q->where('slug', 'admin'))->first();

        if (!$this->adminUser) {
            $this->adminUser = User::factory()->create(['status' => 'active']);
            $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);
        }

        $this->unauthorizedUser = User::factory()->create(['status' => 'active']);

        $this->dept = TestDepartment::firstOrCreate(
            ['code' => 'BIO_CALC_TEST'],
            ['name' => 'Biochemistry Calc Test', 'is_active' => true]
        );

        $this->test = Test::create([
            'test_code' => 'TEST_CALC_' . uniqid(),
            'test_name' => 'Automated Calculation Test Profile',
            'test_type' => 'parameterized',
            'test_department_id' => $this->dept->id,
            'price' => 450.00,
            'is_active' => true,
        ]);

        $this->paramA = TestParameter::create([
            'test_id' => $this->test->id,
            'parameter_name' => 'Parameter Alpha',
            'unit' => 'g/dL',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->paramB = TestParameter::create([
            'test_id' => $this->test->id,
            'parameter_name' => 'Parameter Beta',
            'unit' => 'g/dL',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $this->paramC = TestParameter::create([
            'test_id' => $this->test->id,
            'parameter_name' => 'Parameter Gamma Derived',
            'unit' => 'g/dL',
            'sort_order' => 3,
            'is_active' => true,
        ]);
    }

    public function test_unauthorized_user_cannot_create_calculator(): void
    {
        $payload = [
            'name' => 'Gamma Calculator',
            'target_parameter_id' => $this->paramC->id,
            'formula_expression' => "[PARAM:{$this->paramA->id}] - [PARAM:{$this->paramB->id}]",
            'decimal_precision' => 2,
            'rounding_mode' => 'half_up',
        ];

        $response = $this->actingAs($this->unauthorizedUser)
            ->postJson(route('calculators.store', ['id' => $this->test->id]), $payload);

        $response->assertStatus(403);
    }

    public function test_admin_can_create_valid_calculator(): void
    {
        $payload = [
            'name' => 'Gamma Difference Calculator',
            'target_parameter_id' => $this->paramC->id,
            'formula_expression' => "[PARAM:{$this->paramA->id}] - [PARAM:{$this->paramB->id}]",
            'decimal_precision' => 2,
            'rounding_mode' => 'half_up',
            'calculation_priority' => 1,
            'is_active' => 1,
            'description' => 'Calculates Gamma from Alpha minus Beta',
        ];

        $response = $this->actingAs($this->adminUser)
            ->postJson(route('calculators.store', ['id' => $this->test->id]), $payload);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('lab_calculators', [
            'test_id' => $this->test->id,
            'target_parameter_id' => $this->paramC->id,
            'name' => 'Gamma Difference Calculator',
            'version' => 1,
            'is_active' => 1,
        ]);

        $calc = LabCalculator::where('test_id', $this->test->id)
            ->where('target_parameter_id', $this->paramC->id)
            ->first();

        $this->assertNotNull($calc);
        $this->assertDatabaseHas('lab_calculator_versions', [
            'calculator_id' => $calc->id,
            'version' => 1,
        ]);

        $this->assertDatabaseHas('lab_calculator_sources', [
            'calculator_id' => $calc->id,
            'source_parameter_id' => $this->paramA->id,
        ]);

        $this->assertDatabaseHas('lab_calculator_sources', [
            'calculator_id' => $calc->id,
            'source_parameter_id' => $this->paramB->id,
        ]);
    }

    public function test_cannot_create_calculator_with_syntax_error(): void
    {
        $payload = [
            'name' => 'Broken Calculator',
            'target_parameter_id' => $this->paramC->id,
            'formula_expression' => "[PARAM:{$this->paramA->id}] + * [PARAM:{$this->paramB->id}]",
        ];

        $response = $this->actingAs($this->adminUser)
            ->postJson(route('calculators.store', ['id' => $this->test->id]), $payload);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    public function test_cannot_create_calculator_with_unknown_parameter(): void
    {
        $nonExistentId = 99999999;
        $payload = [
            'name' => 'Unknown Parameter Calculator',
            'target_parameter_id' => $this->paramC->id,
            'formula_expression' => "[PARAM:{$this->paramA->id}] + [PARAM:{$nonExistentId}]",
        ];

        $response = $this->actingAs($this->adminUser)
            ->postJson(route('calculators.store', ['id' => $this->test->id]), $payload);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    public function test_cannot_create_calculator_with_self_reference(): void
    {
        $payload = [
            'name' => 'Self Referencing Calculator',
            'target_parameter_id' => $this->paramC->id,
            'formula_expression' => "[PARAM:{$this->paramC->id}] * 2",
        ];

        $response = $this->actingAs($this->adminUser)
            ->postJson(route('calculators.store', ['id' => $this->test->id]), $payload);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    public function test_cannot_create_calculator_with_circular_dependency(): void
    {
        // 1. Create calculator where Beta depends on Gamma: Beta = Gamma + 1
        $this->actingAs($this->adminUser)
            ->postJson(route('calculators.store', ['id' => $this->test->id]), [
                'name' => 'Beta from Gamma',
                'target_parameter_id' => $this->paramB->id,
                'formula_expression' => "[PARAM:{$this->paramC->id}] + 1",
            ])->assertStatus(200);

        // 2. Try to create calculator where Gamma depends on Beta: Gamma = Beta * 2
        // This forms a direct cycle Beta <-> Gamma
        $response = $this->actingAs($this->adminUser)
            ->postJson(route('calculators.store', ['id' => $this->test->id]), [
                'name' => 'Gamma from Beta (Cycle)',
                'target_parameter_id' => $this->paramC->id,
                'formula_expression' => "[PARAM:{$this->paramB->id}] * 2",
            ]);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
        $this->assertStringContainsString('Circular dependency detected', $response->json('message'));
    }

    public function test_updating_calculator_creates_new_version_record(): void
    {
        // Create initial calculator (v1)
        $this->actingAs($this->adminUser)
            ->postJson(route('calculators.store', ['id' => $this->test->id]), [
                'name' => 'Initial Version',
                'target_parameter_id' => $this->paramC->id,
                'formula_expression' => "[PARAM:{$this->paramA->id}] - [PARAM:{$this->paramB->id}]",
                'decimal_precision' => 2,
            ])->assertStatus(200);

        $calc = LabCalculator::where('test_id', $this->test->id)
            ->where('target_parameter_id', $this->paramC->id)
            ->firstOrFail();

        $this->assertEquals(1, $calc->version);

        // Update calculator (should bump to v2)
        $updatePayload = [
            'name' => 'Updated Version 2',
            'target_parameter_id' => $this->paramC->id,
            'formula_expression' => "ROUND([PARAM:{$this->paramA->id}] - [PARAM:{$this->paramB->id}], 3)",
            'decimal_precision' => 3,
            'rounding_mode' => 'half_even',
            'calculation_priority' => 5,
            'is_active' => 1,
            'change_summary' => 'Increased precision and applied ROUND helper function',
        ];

        $updateResponse = $this->actingAs($this->adminUser)
            ->putJson(route('calculators.update', ['id' => $this->test->id, 'calculatorId' => $calc->id]), $updatePayload);

        $updateResponse->assertStatus(200);
        $updateResponse->assertJson(['success' => true]);

        $calc->refresh();
        $this->assertEquals(2, $calc->version);
        $this->assertEquals(3, $calc->decimal_precision);
        $this->assertEquals('half_even', $calc->rounding_mode);

        // Verify both version 1 and version 2 exist in version history
        $this->assertDatabaseHas('lab_calculator_versions', [
            'calculator_id' => $calc->id,
            'version' => 1,
        ]);

        $this->assertDatabaseHas('lab_calculator_versions', [
            'calculator_id' => $calc->id,
            'version' => 2,
            'change_summary' => 'Increased precision and applied ROUND helper function',
        ]);
    }

    public function test_toggle_calculator_activation(): void
    {
        $this->actingAs($this->adminUser)
            ->postJson(route('calculators.store', ['id' => $this->test->id]), [
                'name' => 'Toggle Test Calc',
                'target_parameter_id' => $this->paramC->id,
                'formula_expression' => "[PARAM:{$this->paramA->id}] + [PARAM:{$this->paramB->id}]",
                'is_active' => 1,
            ])->assertStatus(200);

        $calc = LabCalculator::where('test_id', $this->test->id)
            ->where('target_parameter_id', $this->paramC->id)
            ->firstOrFail();

        $this->assertTrue((bool)$calc->is_active);

        // Toggle to inactive
        $response = $this->actingAs($this->adminUser)
            ->postJson(route('calculators.toggle', ['id' => $this->test->id, 'calculatorId' => $calc->id]));

        $response->assertStatus(200);
        $calc->refresh();
        $this->assertFalse((bool)$calc->is_active);

        // Toggle back to active
        $this->actingAs($this->adminUser)
            ->postJson(route('calculators.toggle', ['id' => $this->test->id, 'calculatorId' => $calc->id]))->assertStatus(200);

        $calc->refresh();
        $this->assertTrue((bool)$calc->is_active);
    }

    public function test_test_formula_endpoint_simulates_without_db_side_effects(): void
    {
        $payload = [
            'formula_expression' => "([PARAM:{$this->paramA->id}] + [PARAM:{$this->paramB->id}]) * 1.5",
            'decimal_precision' => 2,
            'rounding_mode' => 'half_up',
            'sample_values' => [
                $this->paramA->id => 10.0,
                $this->paramB->id => 20.0,
            ],
        ];

        // (10 + 20) * 1.5 = 45.00
        $response = $this->actingAs($this->adminUser)
            ->postJson(route('calculators.test-formula', ['id' => $this->test->id]), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'status' => 'calculated',
            'computed_value' => 45,
            'formatted_value' => '45.00',
        ]);
    }

    public function test_test_formula_endpoint_detects_division_by_zero(): void
    {
        $payload = [
            'formula_expression' => "[PARAM:{$this->paramA->id}] / [PARAM:{$this->paramB->id}]",
            'decimal_precision' => 2,
            'sample_values' => [
                $this->paramA->id => 10.0,
                $this->paramB->id => 0, // Division by zero
            ],
        ];

        $response = $this->actingAs($this->adminUser)
            ->postJson(route('calculators.test-formula', ['id' => $this->test->id]), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'status' => 'error',
            'error_message' => 'Division by zero.',
        ]);
    }

    public function test_dependencies_and_history_endpoints(): void
    {
        $this->actingAs($this->adminUser)
            ->postJson(route('calculators.store', ['id' => $this->test->id]), [
                'name' => 'History Test Calc',
                'target_parameter_id' => $this->paramC->id,
                'formula_expression' => "[PARAM:{$this->paramA->id}] - [PARAM:{$this->paramB->id}]",
            ])->assertStatus(200);

        $calc = LabCalculator::where('test_id', $this->test->id)
            ->where('target_parameter_id', $this->paramC->id)
            ->firstOrFail();

        // Dependencies endpoint
        $depResponse = $this->actingAs($this->adminUser)
            ->getJson(route('calculators.dependencies', ['id' => $this->test->id, 'calculatorId' => $calc->id]));

        $depResponse->assertStatus(200);
        $depResponse->assertJson(['success' => true]);
        $depResponse->assertJsonStructure([
            'success',
            'calculator',
            'sources',
            'upstream_calculators',
            'downstream_calculators',
        ]);

        // History endpoint
        $histResponse = $this->actingAs($this->adminUser)
            ->getJson(route('calculators.history', ['id' => $this->test->id, 'calculatorId' => $calc->id]));

        $histResponse->assertStatus(200);
        $histResponse->assertJson(['success' => true]);
        $histResponse->assertJsonStructure([
            'success',
            'calculator_name',
            'target_parameter',
            'current_version',
            'versions' => [
                '*' => [
                    'version',
                    'display_expression',
                    'decimal_precision',
                    'rounding_mode',
                    'created_at',
                ],
            ],
        ]);
    }
}
