<?php

namespace Tests\Feature;

use App\Models\TestDepartment;
use App\Models\Test;
use App\Models\TestParameter;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TestMasterParameterBatchTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Gate::before(fn ($user, $ability) => true);
    }

    public function test_can_add_multiple_reusable_tests_in_a_single_request(): void
    {
        $this->withoutMiddleware();
        $user = User::factory()->create();

        $dept = TestDepartment::firstOrCreate(['code' => 'BIO_BATCH'], ['name' => 'Biochemistry Batch', 'is_active' => true]);

        $profileTest = Test::create([
            'test_code' => 'THYROID_BATCH',
            'test_name' => 'Thyroid Profile Batch',
            'test_type' => 'parameterized',
            'test_department_id' => $dept->id,
            'price' => 500,
            'is_active' => true,
        ]);

        $t1 = Test::create([
            'test_code' => 'T3_BATCH',
            'test_name' => 'Triiodothyronine (T3)',
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'ng/dL',
            'test_department_id' => $dept->id,
            'price' => 200,
            'is_active' => true,
        ]);

        $t2 = Test::create([
            'test_code' => 'T4_BATCH',
            'test_name' => 'Thyroxine (T4)',
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'ug/dL',
            'test_department_id' => $dept->id,
            'price' => 200,
            'is_active' => true,
        ]);

        $t3 = Test::create([
            'test_code' => 'TSH_BATCH',
            'test_name' => 'Thyroid Stimulating Hormone (TSH)',
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'uIU/mL',
            'test_department_id' => $dept->id,
            'price' => 250,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->postJson(route('tests.add-parameter', $profileTest->id), [
            'parameter_test_ids' => [$t1->id, $t2->id, $t3->id],
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertCount(3, TestParameter::where('test_id', $profileTest->id)->get());
        $this->assertDatabaseHas('test_parameters', [
            'test_id' => $profileTest->id,
            'parameter_test_id' => $t1->id,
            'parameter_name' => 'Triiodothyronine (T3)',
            'sort_order' => 1,
        ]);
        $this->assertDatabaseHas('test_parameters', [
            'test_id' => $profileTest->id,
            'parameter_test_id' => $t2->id,
            'parameter_name' => 'Thyroxine (T4)',
            'sort_order' => 2,
        ]);
        $this->assertDatabaseHas('test_parameters', [
            'test_id' => $profileTest->id,
            'parameter_test_id' => $t3->id,
            'parameter_name' => 'Thyroid Stimulating Hormone (TSH)',
            'sort_order' => 3,
        ]);
    }
}
