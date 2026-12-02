<?php

namespace Tests\Feature;

use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Report;
use App\Models\Result;
use App\Models\ResultVersion;
use App\Models\Role;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReleasedReportEditTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $receptionistUser;
    protected Patient $patient;
    protected Test $test;
    protected LabOrder $order;
    protected OrderTest $orderTest;
    protected Result $result;
    protected Report $report;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Administrator', 'is_active' => true]);
        $recepRole = Role::firstOrCreate(['slug' => 'receptionist'], ['name' => 'Receptionist', 'is_active' => true]);

        $permReportsView = Permission::firstOrCreate(['slug' => 'reports.view'], ['name' => 'View Reports', 'module' => 'Reports']);
        $permReportsVerify = Permission::firstOrCreate(['slug' => 'reports.verify'], ['name' => 'Verify Reports', 'module' => 'Reports']);
        $permResultsEnter = Permission::firstOrCreate(['slug' => 'results.enter'], ['name' => 'Enter Results', 'module' => 'Laboratory']);

        $adminRole->permissions()->syncWithoutDetaching([$permReportsView->id, $permReportsVerify->id, $permResultsEnter->id]);
        $recepRole->permissions()->syncWithoutDetaching([$permReportsView->id]);

        $this->adminUser = User::factory()->create(['status' => 'active']);
        $this->adminUser->roles()->sync([$adminRole->id]);

        $this->receptionistUser = User::factory()->create(['status' => 'active']);
        $this->receptionistUser->roles()->sync([$recepRole->id]);

        $dept = TestDepartment::firstOrCreate(['code' => 'BIO'], ['name' => 'Biochemistry', 'is_active' => true]);

        $this->test = Test::create([
            'test_department_id' => $dept->id,
            'test_code' => 'GLU_' . uniqid(),
            'test_name' => 'Fasting Blood Sugar',
            'test_type' => 'single',
            'result_type' => 'numeric',
            'unit' => 'mg/dL',
            'price' => 150,
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'patient_id' => 'PAT-EDIT-' . uniqid(),
            'name' => 'Test Patient Edit',
            'gender' => 'male',
            'age' => 40,
            'registered_by' => $this->adminUser->id,
        ]);

        $this->order = LabOrder::create([
            'order_number' => 'ORD-EDIT-' . uniqid(),
            'patient_id' => $this->patient->id,
            'status' => 'released',
            'total_amount' => 150,
            'net_amount' => 150,
            'created_by' => $this->adminUser->id,
        ]);

        $this->orderTest = OrderTest::create([
            'lab_order_id' => $this->order->id,
            'test_id' => $this->test->id,
            'price' => 150,
            'status' => 'completed',
            'result_status' => 'verified',
        ]);

        $this->result = Result::create([
            'order_test_id' => $this->orderTest->id,
            'test_parameter_id' => null,
            'value' => '95',
            'unit' => 'mg/dL',
            'flag' => 'normal',
            'normal_range' => '70–100',
        ]);

        $this->report = Report::create([
            'lab_order_id' => $this->order->id,
            'version' => 1,
            'status' => 'released',
            'verified_by' => $this->adminUser->id,
            'verified_at' => now(),
            'released_by' => $this->adminUser->id,
            'released_at' => now(),
        ]);
    }

    public function test_reports_queue_shows_edit_button_for_authorized_user_and_hides_for_view_only_user(): void
    {
        $editUrl = route('results.edit', $this->order->id);

        $responseAdmin = $this->actingAs($this->adminUser)->get(route('reports.index'));
        $responseAdmin->assertStatus(200);
        $responseAdmin->assertSee($editUrl, false);
        $responseAdmin->assertSee('Edit');

        $responseRecep = $this->actingAs($this->receptionistUser)->get(route('reports.index'));
        $responseRecep->assertStatus(200);
        $responseRecep->assertDontSee($editUrl, false);
    }

    public function test_released_report_can_be_opened_in_result_entry_and_resubmitted_for_new_version(): void
    {
        Storage::fake('public');

        // 1. Open edit page for released order
        $editResponse = $this->actingAs($this->adminUser)->get(route('results.edit', $this->order->id));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('id="resultForm"', false);
        $editResponse->assertSee('95');

        // 2. Submit updated result with correction reason
        $storeResponse = $this->actingAs($this->adminUser)->post(route('results.store', $this->order->id), [
            'results' => [
                $this->result->id => [
                    'value' => '112',
                ],
            ],
            'correction_reason' => 'Re-tested sample after calibration check',
        ]);

        $storeResponse->assertRedirect(route('results.entry'));
        $storeResponse->assertSessionHas('success');

        $this->order->refresh();
        $this->orderTest->refresh();
        $this->result->refresh();

        $this->assertEquals('processing', $this->order->status);
        $this->assertEquals('submitted', $this->orderTest->result_status);
        $this->assertEquals('112', $this->result->value);

        $this->assertDatabaseHas('result_versions', [
            'result_id' => $this->result->id,
            'old_value' => '95',
            'new_value' => '112',
            'correction_reason' => 'Re-tested sample after calibration check',
        ]);

        // 3. Pathologist re-verifies -> generates Version 2
        $approveResponse = $this->actingAs($this->adminUser)->post(route('reports.approve', $this->order->id), [
            'pathologist_comment' => 'Revised report after re-check.',
        ]);

        $approveResponse->assertRedirect(route('reports.verification'));

        $this->order->refresh();
        $this->assertEquals('released', $this->order->status);

        $this->assertDatabaseHas('reports', [
            'lab_order_id' => $this->order->id,
            'version' => 1,
            'status' => 'superseded',
        ]);
        $this->assertDatabaseHas('reports', [
            'lab_order_id' => $this->order->id,
            'version' => 2,
            'status' => 'released',
        ]);
    }
}
