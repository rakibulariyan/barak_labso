<?php

namespace Tests\Feature;

use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Result;
use App\Models\Role;
use App\Models\Test;
use App\Models\TestParameter;
use App\Models\User;
use App\Services\LabOrderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ResultEntryDateWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Gate::before(fn ($user, $ability) => true);

        $this->adminUser = User::first() ?: User::factory()->create();
    }

    public function test_result_entry_defaults_to_today_and_auto_opens_first_pending_order(): void
    {
        $today = now()->toDateString();
        $suffix = uniqid();

        $patientToday = Patient::create([
            'patient_id' => 'PAT-TODAY-' . $suffix,
            'name' => 'Dipali Sutradhar ' . $suffix,
            'gender' => 'female',
            'dob' => now()->subYears(32)->toDateString(),
            'mobile' => '9876543210',
            'registered_by' => $this->adminUser->id,
        ]);

        $test = Test::create([
            'test_code' => 'CBC-' . $suffix,
            'test_name' => 'Complete Blood Count ' . $suffix,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'price' => 350.00,
            'is_active' => true,
        ]);

        $orderTodayNum = 'BLS-TDY-' . $suffix;
        $orderToday = LabOrder::create([
            'order_number' => $orderTodayNum,
            'patient_id' => $patientToday->id,
            'status' => 'pending',
            'total_amount' => 350.00,
            'net_amount' => 350.00,
            'registered_at' => now(),
            'created_by' => $this->adminUser->id,
        ]);

        LabOrderService::provisionOrderTestsAndResults($orderToday, [$test]);

        // Create an order from yesterday
        $patientYesterday = Patient::create([
            'patient_id' => 'PAT-YDAY-' . $suffix,
            'name' => 'Yesterday Patient ' . $suffix,
            'gender' => 'male',
            'dob' => now()->subYears(40)->toDateString(),
            'mobile' => '9876543211',
            'registered_by' => $this->adminUser->id,
        ]);

        $orderYesterdayNum = 'BLS-YST-' . $suffix;
        $orderYesterday = LabOrder::create([
            'order_number' => $orderYesterdayNum,
            'patient_id' => $patientYesterday->id,
            'status' => 'pending',
            'total_amount' => 350.00,
            'net_amount' => 350.00,
            'registered_at' => now()->subDay(),
            'created_at' => now()->subDay(),
            'created_by' => $this->adminUser->id,
        ]);

        LabOrderService::provisionOrderTestsAndResults($orderYesterday, [$test]);

        $response = $this->actingAs($this->adminUser)->get(route('results.entry'));

        $response->assertStatus(200);
        $response->assertSee('Result Entry');
        // Date From and To are populated with today
        $response->assertSee('name="date_from"', false);
        $response->assertSee('name="date_to"', false);
        $response->assertSee('value="' . $today . '"', false);

        // First pending order's form is directly opened
        $response->assertSee('id="resultForm"', false);
        $response->assertSee('Submit Results');
        $response->assertSee($orderTodayNum);
        $response->assertSee('Dipali Sutradhar ' . $suffix);

        // No awkward intermediate cards or old queue table
        $response->assertDontSee('Ready for Result Entry');
        $response->assertDontSee('Active LIS Queue');

        // Yesterday's order not shown under default today's filter
        $response->assertDontSee($orderYesterdayNum);
        $response->assertDontSee('Yesterday Patient ' . $suffix);
    }

    public function test_orders_with_only_manual_external_tests_are_excluded_from_pending_entry(): void
    {
        $today = now()->toDateString();
        $suffix = uniqid();

        $patient = Patient::create([
            'patient_id' => 'PAT-XRAY-' . $suffix,
            'name' => 'Manual Patient ' . $suffix,
            'gender' => 'female',
            'dob' => now()->subYears(45)->toDateString(),
            'mobile' => '9876543299',
            'registered_by' => $this->adminUser->id,
        ]);

        $manualTest = Test::create([
            'test_code' => 'XRAY-' . $suffix,
            'test_name' => 'Chest X-Ray ' . $suffix,
            'test_type' => 'manual_external',
            'result_type' => 'text',
            'price' => 700.00,
            'is_active' => true,
        ]);

        $manualOrderNum = 'BLS-XRAY-' . $suffix;
        $orderManual = LabOrder::create([
            'order_number' => $manualOrderNum,
            'patient_id' => $patient->id,
            'status' => 'pending',
            'total_amount' => 700.00,
            'net_amount' => 700.00,
            'registered_at' => now(),
            'created_by' => $this->adminUser->id,
        ]);

        LabOrderService::provisionOrderTestsAndResults($orderManual, [$manualTest]);

        $response = $this->actingAs($this->adminUser)->get(route('results.entry', [
            'date_from' => $today,
            'date_to' => $today,
            'status' => 'pending',
        ]));

        $response->assertStatus(200);
        // Pure manual / external orders must not appear in the pending result entry list
        $response->assertDontSee($manualOrderNum);
        $response->assertDontSee('Chest X-Ray ' . $suffix);
        $response->assertDontSee('Awaiting Manual Report');
    }

    public function test_result_entry_date_from_and_to_range_filters_orders(): void
    {
        $twoDaysAgo = now()->subDays(2)->toDateString();
        $today = now()->toDateString();
        $suffix = uniqid();

        $patient = Patient::create([
            'patient_id' => 'PAT-RNG-' . $suffix,
            'name' => 'Range Patient ' . $suffix,
            'gender' => 'male',
            'dob' => now()->subYears(28)->toDateString(),
            'mobile' => '9876543222',
            'registered_by' => $this->adminUser->id,
        ]);

        $test = Test::create([
            'test_code' => 'LFT-' . $suffix,
            'test_name' => 'Liver Function Test ' . $suffix,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'price' => 500.00,
            'is_active' => true,
        ]);

        $orderNum = 'BLS-RNG-' . $suffix;
        $order = LabOrder::create([
            'order_number' => $orderNum,
            'patient_id' => $patient->id,
            'status' => 'pending',
            'total_amount' => 500.00,
            'net_amount' => 500.00,
            'registered_at' => now()->subDay(),
            'created_at' => now()->subDay(),
            'created_by' => $this->adminUser->id,
        ]);

        LabOrderService::provisionOrderTestsAndResults($order, [$test]);

        $response = $this->actingAs($this->adminUser)->get(route('results.entry', [
            'date_from' => $twoDaysAgo,
            'date_to' => $today,
        ]));

        $response->assertStatus(200);
        $response->assertSee($orderNum);
        $response->assertSee('Range Patient ' . $suffix);
    }

    public function test_result_entry_orders_ajax_returns_json_orders_with_date_range(): void
    {
        $today = now()->toDateString();
        $suffix = uniqid();

        $patient = Patient::create([
            'patient_id' => 'PAT-AJAX-' . $suffix,
            'name' => 'Suman Das ' . $suffix,
            'gender' => 'male',
            'dob' => now()->subYears(30)->toDateString(),
            'mobile' => '9876543233',
            'registered_by' => $this->adminUser->id,
        ]);

        $test = Test::create([
            'test_code' => 'GLU-' . $suffix,
            'test_name' => 'Fasting Blood Sugar ' . $suffix,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'price' => 100.00,
            'is_active' => true,
        ]);

        $orderNum = 'BLS-AJX-' . $suffix;
        $order = LabOrder::create([
            'order_number' => $orderNum,
            'patient_id' => $patient->id,
            'status' => 'pending',
            'total_amount' => 100.00,
            'net_amount' => 100.00,
            'registered_at' => now(),
            'created_by' => $this->adminUser->id,
        ]);

        LabOrderService::provisionOrderTestsAndResults($order, [$test]);

        $response = $this->actingAs($this->adminUser)->getJson(route('results.orders-ajax', [
            'date_from' => $today,
            'date_to' => $today,
            'status' => 'pending',
        ]));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
        $response->assertJsonFragment([
            'order_number' => $orderNum,
            'patient_name' => 'Suman Das ' . $suffix,
        ]);
    }

    public function test_selecting_order_directly_opens_result_entry_form(): void
    {
        $suffix = uniqid();

        $patient = Patient::create([
            'patient_id' => 'PAT-DIR-' . $suffix,
            'name' => 'Anjali Paul ' . $suffix,
            'gender' => 'female',
            'dob' => now()->subYears(25)->toDateString(),
            'mobile' => '9876543244',
            'registered_by' => $this->adminUser->id,
        ]);

        $test = Test::create([
            'test_code' => 'HB-' . $suffix,
            'test_name' => 'Hemoglobin Test ' . $suffix,
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'g/dL',
            'price' => 150.00,
            'is_active' => true,
        ]);

        $orderNum = 'BLS-DIR-' . $suffix;
        $order = LabOrder::create([
            'order_number' => $orderNum,
            'patient_id' => $patient->id,
            'status' => 'pending',
            'total_amount' => 150.00,
            'net_amount' => 150.00,
            'registered_at' => now(),
            'created_by' => $this->adminUser->id,
        ]);

        LabOrderService::provisionOrderTestsAndResults($order, [$test]);

        // Direct navigation to order result entry
        $response = $this->actingAs($this->adminUser)->get(route('results.edit', $order->id));

        $response->assertStatus(200);
        // Form is directly rendered
        $response->assertSee('id="resultForm"', false);
        $response->assertSee('Submit Results');
        $response->assertSee('Anjali Paul ' . $suffix);
        $response->assertSee($orderNum);
        $response->assertSee('Hemoglobin Test ' . $suffix);
        // Top selector dropdown is present with order selected
        $response->assertSee('id="order_selector"', false);
        $response->assertDontSee('Ready for Result Entry');
    }

    public function test_empty_state_rendered_when_no_pending_orders(): void
    {
        $futureStart = now()->addDays(30)->toDateString();
        $futureEnd = now()->addDays(35)->toDateString();

        $response = $this->actingAs($this->adminUser)->get(route('results.entry', [
            'date_from' => $futureStart,
            'date_to' => $futureEnd,
        ]));

        $response->assertStatus(200);
        $response->assertSee('No Pending Orders Found');
        $response->assertDontSee('Ready for Result Entry');
    }
}
