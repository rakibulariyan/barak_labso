<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TestMasterModalTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::where('slug', 'admin')->first();
        $this->adminUser = User::where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->where('slug', 'admin'))
            ->first();

        if (!$this->adminUser) {
            $this->adminUser = User::create([
                'employee_id' => 'EMP-TM-' . uniqid(),
                'name' => 'Test Master Admin',
                'email' => 'tm_admin_' . uniqid() . '@example.com',
                'password' => bcrypt('password'),
                'status' => 'active',
            ]);
            if ($adminRole) {
                $this->adminUser->roles()->attach($adminRole->id);
            }
        }
    }

    public function test_test_master_index_renders_add_and_view_overlay_modals(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('tests.index'));

        $response->assertOk();
        $response->assertSee('id="addTestModal"', false);
        $response->assertSee('id="viewTestModal"', false);
        $response->assertSee('id="viewTestModalStatus"', false);
        $response->assertSee('id="openAddTestModalBtn"', false);
        $response->assertSee('id="summaryTotalTests"', false);
        $response->assertSee('id="summaryActiveTests"', false);
        $response->assertSee('id="summaryInactiveTests"', false);
    }

    public function test_ajax_with_summary_returns_html_and_live_counters(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->getJson(route('tests.index', ['ajax' => 1, 'with_summary' => 1]));

        $response->assertOk()
            ->assertJsonStructure(['html', 'totalTests', 'activeTests', 'inactiveTests']);
    }

    public function test_store_test_returns_json_validation_errors_and_creates_test_for_modal(): void
    {
        $department = TestDepartment::where('is_active', true)->first()
            ?? TestDepartment::create(['name' => 'Biochemistry', 'is_active' => true]);

        // Validation failure returns 422 JSON
        $invalidResponse = $this->actingAs($this->adminUser)
            ->postJson(route('tests.store'), ['test_code' => '']);
        $invalidResponse->assertStatus(422)
            ->assertJsonValidationErrors(['test_code', 'test_name', 'test_type', 'test_department_id', 'sample_type', 'price', 'effective_from']);

        // Valid creation returns 201 JSON
        $code = 'TM' . strtoupper(substr(uniqid(), -6));
        $validResponse = $this->actingAs($this->adminUser)
            ->postJson(route('tests.store'), [
                'test_code' => $code,
                'test_name' => 'Modal Created Test',
                'test_type' => 'single',
                'report_type' => 'standard',
                'test_department_id' => $department->id,
                'result_type' => 'numeric',
                'unit' => 'mg/dL',
                'sample_type' => 'Blood',
                'price' => 250,
                'effective_from' => date('Y-m-d'),
            ]);

        $validResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('test.test_code', $code);

        $this->assertDatabaseHas('tests', ['test_code' => $code, 'test_name' => 'Modal Created Test']);
    }

    public function test_show_in_modal_mode_uses_embedded_layout_and_preserves_fallback_create_page(): void
    {
        $test = Test::first();
        $this->assertNotNull($test);

        $modalResponse = $this->actingAs($this->adminUser)
            ->get(route('tests.show', ['test' => $test->id, 'modal' => 1]));

        $modalResponse->assertOk();
        $modalResponse->assertDontSee('class="main-sidebar', false);
        $modalResponse->assertDontSee('Manage test parameters, normal ranges, price history, and report templates.');
        $modalResponse->assertSee('data-test-modal-heading', false);
        $modalResponse->assertSee('data-test-modal-active', false);
        $modalResponse->assertSee('testMasterUpdated', false);

        $standaloneResponse = $this->actingAs($this->adminUser)
            ->get(route('tests.show', $test->id));
        $standaloneResponse->assertOk();
        $standaloneResponse->assertSee('Manage test parameters, normal ranges, price history, and report templates.');
        $standaloneResponse->assertSee('Back to Test List');

        $createFallback = $this->actingAs($this->adminUser)->get(route('tests.create'));
        $createFallback->assertOk();
        $createFallback->assertSee('id="createTestForm"', false);
    }
}
