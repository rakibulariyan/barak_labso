<?php

namespace Tests\Feature;

use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\ReferenceRange;
use App\Models\Result;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\TestParameter;
use App\Models\TestPrice;
use App\Models\TestResultOption;
use App\Models\User;
use App\Services\LabOrderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PredefinedResultOptionsTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected Patient $patient;
    protected TestDepartment $deptPathology;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Gate::before(fn ($user, $ability) => true);

        $this->adminUser = User::first() ?: User::factory()->create();
        $this->deptPathology = TestDepartment::firstOrCreate(['code' => 'PATH_TEST'], ['name' => 'Pathology Test Dept']);

        $this->patient = Patient::firstOrCreate(
            ['patient_id' => 'PAT-PREDEF-01'],
            [
                'name' => 'Qualitative Test Patient',
                'gender' => 'male',
                'age' => 32,
                'registered_by' => $this->adminUser->id,
            ]
        );
    }

    protected function createQualitativeSingleTest(?string $code = null): Test
    {
        $code = $code ?: 'QL-' . substr(uniqid(), -6);
        $test = Test::create([
            'test_code' => $code,
            'test_name' => 'HIV 1 & 2 Rapid Screening',
            'test_type' => 'single',
            'report_type' => 'standard',
            'test_department_id' => $this->deptPathology->id,
            'result_type' => 'text',
            'sample_type' => 'Blood',
            'price' => 350.00,
            'is_active' => true,
            'has_predefined_options' => true,
            'allow_custom_text' => true,
        ]);

        TestPrice::create([
            'test_id' => $test->id,
            'price' => 350.00,
            'effective_from' => date('Y-m-d'),
            'is_current' => true,
        ]);

        return $test;
    }

    protected function createParameterizedTest(?string $code = null): Test
    {
        $code = $code ?: 'PRF-' . substr(uniqid(), -6);
        $profile = Test::create([
            'test_code' => $code,
            'test_name' => 'Infectious Diseases Profile',
            'test_type' => 'parameterized',
            'report_type' => 'standard',
            'test_department_id' => $this->deptPathology->id,
            'sample_type' => 'Blood',
            'price' => 1200.00,
            'is_active' => true,
        ]);

        TestPrice::create([
            'test_id' => $profile->id,
            'price' => 1200.00,
            'effective_from' => date('Y-m-d'),
            'is_current' => true,
        ]);

        TestParameter::create([
            'test_id' => $profile->id,
            'parameter_name' => 'HBsAg Screening',
            'result_type' => 'text',
            'sort_order' => 1,
            'is_active' => true,
            'has_predefined_options' => true,
            'allow_custom_text' => true,
        ]);

        return $profile->fresh(['parameters']);
    }

    protected function createOrderWithTest(Test $test): LabOrder
    {
        $order = LabOrder::create([
            'order_number' => 'ORD-T-' . substr(uniqid(), -8),
            'patient_id' => $this->patient->id,
            'status' => 'pending',
            'total_amount' => $test->price,
            'discount_amount' => 0,
            'net_amount' => $test->price,
            'created_by' => $this->adminUser->id,
        ]);

        LabOrderService::provisionOrderTestsAndResults($order, [$test]);
        return $order->fresh(['orderTests.results']);
    }

    public function test_admin_can_add_result_options_to_single_qualitative_test()
    {
        $test = $this->createQualitativeSingleTest();

        $response = $this->actingAs($this->adminUser)->post(route('tests.options.store', $test->id), [
            'option_label' => 'Non-Reactive',
            'option_value' => 'Non-Reactive',
            'sort_order' => 1,
            'is_active' => 1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('test_result_options', [
            'test_id' => $test->id,
            'option_label' => 'Non-Reactive',
            'option_value' => 'Non-Reactive',
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_update_result_option()
    {
        $test = $this->createQualitativeSingleTest();
        $option = TestResultOption::create([
            'test_id' => $test->id,
            'option_label' => 'Reactive',
            'option_value' => 'Reactive',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->put(route('tests.options.update', $option->id), [
            'option_label' => 'Strongly Reactive',
            'option_value' => 'Strongly Reactive',
            'sort_order' => 2,
            'is_active' => 1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('test_result_options', [
            'id' => $option->id,
            'option_label' => 'Strongly Reactive',
            'option_value' => 'Strongly Reactive',
            'sort_order' => 2,
        ]);
    }

    public function test_admin_can_toggle_and_delete_result_option()
    {
        $test = $this->createQualitativeSingleTest();
        $option = TestResultOption::create([
            'test_id' => $test->id,
            'option_label' => 'Borderline',
            'option_value' => 'Borderline',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // Toggle
        $response = $this->actingAs($this->adminUser)->post(route('tests.options.toggle', $option->id));
        $response->assertRedirect();
        $this->assertDatabaseHas('test_result_options', [
            'id' => $option->id,
            'is_active' => false,
        ]);

        // Delete
        $response = $this->actingAs($this->adminUser)->delete(route('tests.options.destroy', $option->id));
        $response->assertRedirect();
        $this->assertDatabaseMissing('test_result_options', [
            'id' => $option->id,
        ]);
    }

    public function test_duplicate_option_value_within_same_test_is_rejected()
    {
        $test = $this->createQualitativeSingleTest();
        TestResultOption::create([
            'test_id' => $test->id,
            'option_label' => 'Negative',
            'option_value' => 'Negative',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->post(route('tests.options.store', $test->id), [
            'option_label' => 'Negative Result',
            'option_value' => 'Negative', // Duplicate stored value
            'sort_order' => 2,
        ]);

        $response->assertSessionHasErrors('option_value');
    }

    public function test_admin_can_reorder_result_options()
    {
        $test = $this->createQualitativeSingleTest();
        $opt1 = TestResultOption::create([
            'test_id' => $test->id,
            'option_label' => 'Negative',
            'option_value' => 'Negative',
            'sort_order' => 1,
        ]);
        $opt2 = TestResultOption::create([
            'test_id' => $test->id,
            'option_label' => 'Positive',
            'option_value' => 'Positive',
            'sort_order' => 2,
        ]);

        $response = $this->actingAs($this->adminUser)->postJson(route('tests.options.reorder'), [
            'ids' => [$opt2->id, $opt1->id],
        ]);

        $response->assertJson(['success' => true]);
        $this->assertEquals(1, $opt2->fresh()->sort_order);
        $this->assertEquals(2, $opt1->fresh()->sort_order);
    }

    public function test_admin_can_configure_predefined_selection_and_allow_custom_text()
    {
        $test = $this->createQualitativeSingleTest();

        $response = $this->actingAs($this->adminUser)->post(route('tests.options.config', $test->id), [
            'has_predefined_options' => '1',
            'allow_custom_text' => '0', // Strict mode
        ]);

        $response->assertRedirect();
        $test->refresh();
        $this->assertTrue($test->has_predefined_options);
        $this->assertFalse($test->allow_custom_text);
    }

    public function test_result_entry_displays_dropdown_when_options_configured()
    {
        $test = $this->createQualitativeSingleTest();
        TestResultOption::create([
            'test_id' => $test->id,
            'option_label' => 'Non-Reactive',
            'option_value' => 'Non-Reactive',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        TestResultOption::create([
            'test_id' => $test->id,
            'option_label' => 'Reactive',
            'option_value' => 'Reactive',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        // Book order
        $order = $this->createOrderWithTest($test);

        $response = $this->actingAs($this->adminUser)->get(route('results.edit', $order->id));
        $response->assertStatus(200);
        $response->assertSee('result-value-select');
        $response->assertSee('Non-Reactive');
        $response->assertSee('Reactive');
    }

    public function test_result_entry_saves_selected_predefined_option()
    {
        $test = $this->createQualitativeSingleTest();
        TestResultOption::create([
            'test_id' => $test->id,
            'option_label' => 'Non-Reactive',
            'option_value' => 'Non-Reactive',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $order = $this->createOrderWithTest($test);

        $orderTest = $order->orderTests->first();
        $result = $orderTest->results->first();

        $response = $this->actingAs($this->adminUser)->post(route('results.store', $order->id), [
            'results' => [
                $result->id => [
                    'value' => 'Non-Reactive',
                    'result_format_mode' => 'auto',
                ],
            ],
        ]);

        $response->assertRedirect();
        $this->assertEquals('Non-Reactive', $result->fresh()->value);
        $this->assertEquals('submitted', $orderTest->fresh()->result_status);
    }

    public function test_result_entry_rejects_unauthorized_value_when_custom_text_disallowed()
    {
        $test = $this->createQualitativeSingleTest();
        $test->update([
            'has_predefined_options' => true,
            'allow_custom_text' => false, // Strict mode
        ]);

        TestResultOption::create([
            'test_id' => $test->id,
            'option_label' => 'Negative',
            'option_value' => 'Negative',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $order = $this->createOrderWithTest($test);
        $result = $order->orderTests->first()->results->first();

        // Submit an invalid/unauthorized string that is not in active options
        $response = $this->actingAs($this->adminUser)->post(route('results.store', $order->id), [
            'results' => [
                $result->id => [
                    'value' => 'Random Hacker Value',
                ],
            ],
        ]);

        $response->assertSessionHasErrors("results.{$result->id}.value");
        $this->assertNull($result->fresh()->value);
    }

    public function test_result_entry_allows_custom_text_when_enabled()
    {
        $test = $this->createQualitativeSingleTest();
        $test->update([
            'has_predefined_options' => true,
            'allow_custom_text' => true,
        ]);

        TestResultOption::create([
            'test_id' => $test->id,
            'option_label' => 'Negative',
            'option_value' => 'Negative',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $order = $this->createOrderWithTest($test);
        $result = $order->orderTests->first()->results->first();

        // Submit __CUSTOM__ along with custom_value
        $response = $this->actingAs($this->adminUser)->post(route('results.store', $order->id), [
            'results' => [
                $result->id => [
                    'value' => '__CUSTOM__',
                    'custom_value' => 'Borderline Indeterminate',
                ],
            ],
        ]);

        $response->assertRedirect();
        $this->assertEquals('Borderline Indeterminate', $result->fresh()->value);
    }

    public function test_historical_result_is_preserved_even_when_option_is_inactive_or_deleted()
    {
        $test = $this->createQualitativeSingleTest();
        $test->update([
            'has_predefined_options' => true,
            'allow_custom_text' => false, // Strict mode
        ]);

        $opt = TestResultOption::create([
            'test_id' => $test->id,
            'option_label' => 'Old Option',
            'option_value' => 'Old Option',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $order = $this->createOrderWithTest($test);
        $result = $order->orderTests->first()->results->first();
        $result->update(['value' => 'Old Option']);

        // Now deactivate or delete the option
        $opt->update(['is_active' => false]);

        // Saving without changing the historical value should pass and not be rejected
        $response = $this->actingAs($this->adminUser)->post(route('results.store', $order->id), [
            'results' => [
                $result->id => [
                    'value' => 'Old Option',
                ],
            ],
        ]);

        $response->assertRedirect();
        $this->assertEquals('Old Option', $result->fresh()->value);
    }

    public function test_parameter_level_predefined_options_in_profile_tests()
    {
        // Profile Test
        $profile = Test::create([
            'test_code' => 'PRF-' . substr(uniqid(), -6),
            'test_name' => 'Infectious Diseases Profile',
            'test_type' => 'parameterized',
            'report_type' => 'standard',
            'test_department_id' => $this->deptPathology->id,
            'sample_type' => 'Blood',
            'price' => 1200.00,
            'is_active' => true,
        ]);

        TestPrice::create([
            'test_id' => $profile->id,
            'price' => 1200.00,
            'effective_from' => date('Y-m-d'),
            'is_current' => true,
        ]);

        $param = TestParameter::create([
            'test_id' => $profile->id,
            'parameter_name' => 'HBsAg Screening',
            'result_type' => 'text',
            'sort_order' => 1,
            'is_active' => true,
            'has_predefined_options' => true,
            'allow_custom_text' => false,
        ]);

        // Add option directly to parameter
        $paramOpt = TestResultOption::create([
            'test_parameter_id' => $param->id,
            'option_label' => 'Non-Reactive',
            'option_value' => 'Non-Reactive',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->assertCount(1, $param->getActiveOptions());
        $this->assertEquals('Non-Reactive', $param->getActiveOptions()->first()->option_label);

        // Book order
        $order = $this->createOrderWithTest($profile);

        $result = $order->orderTests->first()->results->first();
        $this->assertEquals($param->id, $result->test_parameter_id);

        // Test valid save
        $response = $this->actingAs($this->adminUser)->post(route('results.store', $order->id), [
            'results' => [
                $result->id => [
                    'value' => 'Non-Reactive',
                ],
            ],
        ]);
        $response->assertRedirect();
        $this->assertEquals('Non-Reactive', $result->fresh()->value);
    }

    public function test_numeric_tests_and_other_result_types_remain_unaffected()
    {
        // Numeric test
        $numTest = Test::create([
            'test_code' => 'HB-' . substr(uniqid(), -6),
            'test_name' => 'Hemoglobin Quantitative',
            'test_type' => 'single',
            'report_type' => 'standard',
            'test_department_id' => $this->deptPathology->id,
            'result_type' => 'numeric',
            'unit' => 'g/dL',
            'sample_type' => 'Blood',
            'price' => 150.00,
            'is_active' => true,
            'has_predefined_options' => false,
        ]);

        TestPrice::create([
            'test_id' => $numTest->id,
            'price' => 150.00,
            'effective_from' => date('Y-m-d'),
            'is_current' => true,
        ]);

        ReferenceRange::create([
            'test_id' => $numTest->id,
            'gender' => 'all',
            'reference_type' => 'between',
            'normal_min' => 12.0,
            'normal_max' => 16.0,
        ]);

        $order = $this->createOrderWithTest($numTest);

        $result = $order->orderTests->first()->results->first();

        // View result entry: should not render result-value-select
        $response = $this->actingAs($this->adminUser)->get(route('results.edit', $order->id));
        $response->assertStatus(200);
        $response->assertDontSee("result_select_{$result->id}");

        // Save numeric result: should calculate normal/abnormal flag accurately
        $saveResponse = $this->actingAs($this->adminUser)->post(route('results.store', $order->id), [
            'results' => [
                $result->id => [
                    'value' => '14.5',
                ],
            ],
        ]);

        $saveResponse->assertRedirect();
        $this->assertEquals('14.5', $result->fresh()->value);
        $this->assertEquals('normal', $result->fresh()->flag);
    }

    public function test_admin_can_add_and_update_result_option_using_single_result_option_field()
    {
        $test = $this->createQualitativeSingleTest();

        // 1. Add option with single 'result_option' input
        $response = $this->actingAs($this->adminUser)->post(route('tests.options.store', $test->id), [
            'result_option' => 'Non-Reactive',
            'sort_order' => 1,
            'is_active' => 1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('test_result_options', [
            'test_id' => $test->id,
            'option_label' => 'Non-Reactive',
            'option_value' => 'Non-Reactive',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $option = TestResultOption::where('test_id', $test->id)->first();
        $this->assertEquals('Non-Reactive', $option->result_option);

        // 2. Update option with single 'result_option' input
        $updateResponse = $this->actingAs($this->adminUser)->put(route('tests.options.update', $option->id), [
            'result_option' => 'Weakly Reactive',
            'sort_order' => 2,
            'is_active' => 1,
        ]);

        $updateResponse->assertRedirect();
        $this->assertDatabaseHas('test_result_options', [
            'id' => $option->id,
            'option_label' => 'Weakly Reactive',
            'option_value' => 'Weakly Reactive',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $this->assertEquals('Weakly Reactive', $option->fresh()->result_option);
    }

    public function test_duplicate_result_option_is_prevented_case_insensitively_for_test_and_parameter()
    {
        $test = $this->createQualitativeSingleTest();

        // Create initial option: 'Negative'
        $this->actingAs($this->adminUser)->post(route('tests.options.store', $test->id), [
            'result_option' => 'Negative',
            'sort_order' => 1,
        ]);

        // Attempt duplicate with lowercase 'negative'
        $responseLower = $this->actingAs($this->adminUser)->post(route('tests.options.store', $test->id), [
            'result_option' => 'negative',
            'sort_order' => 2,
        ]);
        $responseLower->assertSessionHasErrors(['result_option', 'option_value']);

        // Attempt duplicate with uppercase 'NEGATIVE'
        $responseUpper = $this->actingAs($this->adminUser)->post(route('tests.options.store', $test->id), [
            'result_option' => 'NEGATIVE',
            'sort_order' => 3,
        ]);
        $responseUpper->assertSessionHasErrors(['result_option', 'option_value']);

        // Test on Parameter level
        $profile = $this->createParameterizedTest();
        $param = $profile->parameters->first();

        // Create initial option for parameter
        $this->actingAs($this->adminUser)->post(route('tests.options.store', $profile->id), [
            'test_parameter_id' => $param->id,
            'result_option' => 'Positive',
            'sort_order' => 1,
        ]);

        // Attempt case-insensitive duplicate for parameter
        $paramDup = $this->actingAs($this->adminUser)->post(route('tests.options.store', $profile->id), [
            'test_parameter_id' => $param->id,
            'result_option' => 'positive',
            'sort_order' => 2,
        ]);
        $paramDup->assertSessionHasErrors(['result_option', 'option_value']);
    }
}

