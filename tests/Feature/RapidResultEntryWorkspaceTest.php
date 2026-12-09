<?php

namespace Tests\Feature;

use App\Models\CollectionCentre;
use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Result;
use App\Models\ResultVersion;
use App\Models\Role;
use App\Models\Test as LabTest;
use App\Models\TestDepartment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RapidResultEntryWorkspaceTest extends TestCase
{
    use DatabaseTransactions;

    protected User $techUser;
    protected User $unauthUser;
    protected Patient $patient;
    protected Patient $otherPatient;
    protected CollectionCentre $centre;
    protected TestDepartment $haemDept;
    protected TestDepartment $biochemDept;
    protected LabTest $hbTest;
    protected LabTest $glucoseTest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->techUser = User::factory()->create(['status' => 'active']);
        $enterPerm = Permission::firstOrCreate(['slug' => 'results.enter'], ['name' => 'Enter Results', 'module' => 'laboratory']);
        $techRole = Role::create(['name' => 'Lab Tech Workspace', 'slug' => 'lab_tech_ws_' . uniqid()]);
        $techRole->permissions()->attach($enterPerm->id);
        $this->techUser->roles()->attach($techRole->id);

        $this->unauthUser = User::factory()->create(['status' => 'active']);

        $this->centre = CollectionCentre::first() ?: CollectionCentre::create(['name' => 'Main Centre', 'is_active' => true]);

        $this->haemDept = TestDepartment::firstOrCreate(['name' => 'Haematology'], ['code' => 'HAEM', 'is_active' => true]);
        $this->biochemDept = TestDepartment::firstOrCreate(['name' => 'Biochemistry'], ['code' => 'BIO', 'is_active' => true]);

        $this->hbTest = LabTest::create([
            'test_code' => 'HB-WS-' . rand(100, 999),
            'test_name' => 'Haemoglobin',
            'test_department_id' => $this->haemDept->id,
            'test_type' => 'single',
            'price' => 150,
            'unit' => 'g/dL',
            'is_active' => true,
        ]);

        $this->glucoseTest = LabTest::create([
            'test_code' => 'GLU-WS-' . rand(100, 999),
            'test_name' => 'Fasting Glucose',
            'test_department_id' => $this->biochemDept->id,
            'test_type' => 'single',
            'price' => 120,
            'unit' => 'mg/dL',
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'patient_id' => 'PID-WS-' . rand(1000, 9999),
            'name' => 'Workspace Patient',
            'age' => 42,
            'gender' => 'male',
            'mobile' => '9876509876',
            'registered_by' => $this->techUser->id,
            'is_active' => true,
        ]);

        $this->otherPatient = Patient::create([
            'patient_id' => 'PID-WS-OTHER-' . rand(1000, 9999),
            'name' => 'Other Patient',
            'age' => 30,
            'gender' => 'female',
            'mobile' => '9876500000',
            'registered_by' => $this->techUser->id,
            'is_active' => true,
        ]);
    }

    protected function makeOrder(Patient $patient, string $orderNum, string $status = 'pending', ?\Carbon\Carbon $createdAt = null): array
    {
        $ts = $createdAt ?: now();
        $order = new LabOrder([
            'order_number' => $orderNum,
            'patient_id' => $patient->id,
            'collection_centre_id' => $this->centre->id,
            'registered_at' => $ts,
            'status' => $status,
            'total_amount' => 270,
            'discount_amount' => 0,
            'discount_type' => 'flat',
            'net_amount' => 270,
            'created_by' => $this->techUser->id,
        ]);
        $order->created_at = $ts;
        $order->updated_at = $ts;
        $order->save();

        $ot1 = OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $this->hbTest->id,
            'price' => 150,
            'result_status' => 'pending',
        ]);
        $res1 = Result::create([
            'order_test_id' => $ot1->id,
            'value' => null,
            'unit' => 'g/dL',
            'flag' => 'normal',
        ]);

        $ot2 = OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $this->glucoseTest->id,
            'price' => 120,
            'result_status' => 'pending',
        ]);
        $res2 = Result::create([
            'order_test_id' => $ot2->id,
            'value' => null,
            'unit' => 'mg/dL',
            'flag' => 'normal',
        ]);

        return [$order, $ot1, $res1, $ot2, $res2];
    }

    public function test_workspace_renders_sticky_strip_navigator_discipline_grouping_and_toolbar(): void
    {
        [$order] = $this->makeOrder($this->patient, 'ORD-WS-01');

        $resp = $this->actingAs($this->techUser)->get(route('results.edit', $order->id));
        $resp->assertOk();
        $resp->assertSee('Workspace Patient');
        $resp->assertSee('ORD-WS-01');
        $resp->assertSee('Haematology');
        $resp->assertSee('Biochemistry');
        $resp->assertSee('Haemoglobin');
        $resp->assertSee('Fasting Glucose');
        $resp->assertSee('Save Draft');
        $resp->assertSee('Submit Results');
        $resp->assertSee('Rapid Result Entry Shortcuts');
    }

    public function test_draft_auto_save_and_concurrency_protection(): void
    {
        [$order, $ot1, $res1] = $this->makeOrder($this->patient, 'ORD-WS-DRAFT');
        $expectedUpdatedAt = $order->fresh()->updated_at->toIso8601String();

        // 1. Draft save persists value (including valid zero) without submitting order
        $draftResp = $this->actingAs($this->techUser)->postJson(route('results.draft-ajax', $order->id), [
            'expected_updated_at' => $expectedUpdatedAt,
            'results' => [
                $res1->id => ['value' => '0'],
            ],
            'test_comments' => [
                $ot1->id => 'Draft comment preserved',
            ],
        ]);
        $draftResp->assertOk();
        $draftResp->assertJsonPath('success', true);

        $this->assertEquals('0', $res1->fresh()->value);
        $this->assertEquals('Draft comment preserved', $ot1->fresh()->comments);
        $this->assertEquals('pending', $ot1->fresh()->result_status);
        $this->assertEquals('pending', $order->fresh()->status);

        // 2. Stale expected_updated_at triggers 409 Conflict (simulate concurrent save at later second)
        $order->forceFill(['updated_at' => now()->addSeconds(5)])->save();
        $conflictResp = $this->actingAs($this->techUser)->postJson(route('results.draft-ajax', $order->id), [
            'expected_updated_at' => $expectedUpdatedAt, // now stale!
            'results' => [
                $res1->id => ['value' => '14.2'],
            ],
        ]);
        $conflictResp->assertStatus(409);
        $conflictResp->assertJsonPath('conflict', true);
        $this->assertEquals('0', $res1->fresh()->value);

        // 3. Released order blocks silent draft overwrite
        $order->update(['status' => 'released']);
        $releasedResp = $this->actingAs($this->techUser)->postJson(route('results.draft-ajax', $order->id), [
            'results' => [$res1->id => ['value' => '15.0']],
        ]);
        $releasedResp->assertStatus(422);
    }

    public function test_previous_patient_results_are_strictly_patient_scoped(): void
    {
        // Previous result for same patient (2 days ago)
        [$prevOrder, , $prevRes1] = $this->makeOrder($this->patient, 'ORD-WS-PREV', 'released', now()->subDays(2));
        $prevRes1->update(['value' => '13.4', 'flag' => 'normal']);

        // Previous result for DIFFERENT patient (must NEVER leak)
        [$otherOrder, , $otherRes1] = $this->makeOrder($this->otherPatient, 'ORD-WS-OTHER', 'released', now()->subDay());
        $otherRes1->update(['value' => '99.9', 'flag' => 'critical_high']);

        // Current order
        [$currOrder, $ot1] = $this->makeOrder($this->patient, 'ORD-WS-CURR', 'pending', now());

        $histResp = $this->actingAs($this->techUser)->getJson(route('results.history-ajax', $currOrder->id) . '?test_id=' . $this->hbTest->id . '&unit=g/dL');
        $histResp->assertOk();
        $histResp->assertJsonCount(1, 'history');
        $histResp->assertJsonPath('history.0.value', '13.4');
        $histResp->assertJsonPath('history.0.order_number', 'ORD-WS-PREV');

        // Unauthorized user cannot access history or draft
        $this->actingAs($this->unauthUser)->getJson(route('results.history-ajax', $currOrder->id))->assertForbidden();
        $this->actingAs($this->unauthUser)->postJson(route('results.draft-ajax', $currOrder->id), [])->assertForbidden();
    }

    public function test_manual_flag_override_requires_reason_and_logs_audit(): void
    {
        [$order, , $res1] = $this->makeOrder($this->patient, 'ORD-WS-FLAG');

        // Missing reason -> validation error
        $failResp = $this->actingAs($this->techUser)->post(route('results.store', $order->id), [
            'results' => [
                $res1->id => [
                    'value' => '14.0',
                    'flag_override' => 'high',
                    'flag_override_reason' => '',
                ],
            ],
        ]);
        $failResp->assertSessionHasErrors("results.{$res1->id}.flag_override_reason");

        // With reason -> persists overridden flag and logs ResultVersion
        $okResp = $this->actingAs($this->techUser)->post(route('results.store', $order->id), [
            'results' => [
                $res1->id => [
                    'value' => '14.0',
                    'flag_override' => 'high',
                    'flag_override_reason' => 'Lipemic sample interference',
                ],
            ],
        ]);
        $okResp->assertRedirect();
        $this->assertEquals('high', $res1->fresh()->flag);
        $this->assertTrue(
            ResultVersion::where('result_id', $res1->id)
                ->where('correction_reason', 'like', '%Lipemic sample interference%')
                ->exists()
        );
    }
}
