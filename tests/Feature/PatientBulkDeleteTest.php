<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Report;
use App\Models\Role;
use App\Models\Test;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class PatientBulkDeleteTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $unauthorizedUser;
    protected Test $test;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::whereHas('roles', fn($q) => $q->where('slug', 'admin'))->first()
            ?: User::first();

        // Non-admin user without patients.delete permission
        $role = Role::where('slug', 'receptionist')->first();
        $this->unauthorizedUser = User::create([
            'employee_id' => 'EMP-' . uniqid(),
            'name' => 'Receptionist User',
            'email' => 'receptionist_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]);
        if ($role) {
            $this->unauthorizedUser->roles()->attach($role->id);
        }

        $this->test = Test::first() ?: Test::create([
            'test_code' => 'TEST_PBD_01',
            'test_name' => 'Complete Blood Count',
            'price' => 250.00,
            'is_active' => true,
        ]);
    }

    protected function createPatient(array $attributes = []): Patient
    {
        return Patient::create(array_merge([
            'patient_id' => 'PID-' . uniqid(),
            'name' => 'Test Patient ' . uniqid(),
            'gender' => 'female',
            'age' => 28,
            'age_unit' => 'years',
            'mobile' => '9876543210',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ], $attributes));
    }

    protected function createOrderForPatient(Patient $patient, array $attributes = []): LabOrder
    {
        $order = LabOrder::create(array_merge([
            'order_number' => 'ORD-PT-' . uniqid(),
            'patient_id' => $patient->id,
            'collection_centre_id' => 1,
            'registered_at' => now(),
            'status' => 'pending',
            'total_amount' => 250.00,
            'discount_amount' => 0.00,
            'net_amount' => 250.00,
            'created_by' => $this->adminUser->id,
        ], $attributes));

        OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $this->test->id,
            'price' => 250.00,
            'result_status' => 'pending',
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-PT-' . uniqid(),
            'lab_order_id' => $order->id,
            'patient_id' => $patient->id,
            'subtotal' => 250.00,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total' => 250.00,
            'payment_status' => 'pending',
            'amount_paid' => 0,
            'amount_due' => 250.00,
            'created_by' => $this->adminUser->id,
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'test_id' => $this->test->id,
            'description' => $this->test->test_name,
            'amount' => 250.00,
        ]);

        return $order;
    }

    /**
     * Scenario 1: Delete one patient with no dependent records.
     */
    public function test_can_delete_single_eligible_patient()
    {
        $patient = $this->createPatient();

        $response = $this->actingAs($this->adminUser)->postJson(route('patients.bulk-delete'), [
            'patient_ids' => [$patient->id],
            'deletion_reason' => 'Registered by mistake',
            'deletion_remarks' => 'Single patient test deletion',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'deleted_count' => 1,
            'blocked_count' => 0,
        ]);

        $this->assertDatabaseMissing('patients', ['id' => $patient->id]);
    }

    /**
     * Scenario 2: Bulk-delete multiple eligible patients.
     */
    public function test_can_bulk_delete_multiple_eligible_patients()
    {
        $patient1 = $this->createPatient();
        $patient2 = $this->createPatient();

        $response = $this->actingAs($this->adminUser)->postJson(route('patients.bulk-delete'), [
            'patient_ids' => [$patient1->id, $patient2->id],
            'deletion_reason' => 'Duplicate patient registration',
            'deletion_remarks' => 'Bulk cleaning redundant test registrations',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'deleted_count' => 2,
            'blocked_count' => 0,
        ]);

        $this->assertDatabaseMissing('patients', ['id' => $patient1->id]);
        $this->assertDatabaseMissing('patients', ['id' => $patient2->id]);
    }

    /**
     * Scenario 3: Attempt deletion without a reason (fails validation).
     */
    public function test_attempt_deletion_without_reason_fails_validation()
    {
        $patient = $this->createPatient();

        $response = $this->actingAs($this->adminUser)->postJson(route('patients.bulk-delete'), [
            'patient_ids' => [$patient->id],
            'deletion_reason' => '',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['deletion_reason']);
        $this->assertDatabaseHas('patients', ['id' => $patient->id]);
    }

    /**
     * Scenario 4: Attempt deletion with reason 'Other' without required remarks.
     */
    public function test_attempt_deletion_with_reason_other_requires_remarks()
    {
        $patient = $this->createPatient();

        $response = $this->actingAs($this->adminUser)->postJson(route('patients.bulk-delete'), [
            'patient_ids' => [$patient->id],
            'deletion_reason' => 'Other',
            'deletion_remarks' => '',
        ]);

        $response->assertStatus(422);
        $response->assertJsonFragment(['success' => false]);
        $this->assertDatabaseHas('patients', ['id' => $patient->id]);
    }

    /**
     * Scenario 5: Attempt deletion without permission (403 Forbidden).
     */
    public function test_attempt_deletion_without_permission_is_forbidden()
    {
        $patient = $this->createPatient();

        $response = $this->actingAs($this->unauthorizedUser)->postJson(route('patients.bulk-delete'), [
            'patient_ids' => [$patient->id],
            'deletion_reason' => 'Patient record created for testing purposes',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseHas('patients', ['id' => $patient->id]);
    }

    /**
     * Scenario 6: Patient with multiple test requests is blocked from deletion.
     */
    public function test_patient_with_multiple_test_requests_is_blocked()
    {
        $patient = $this->createPatient();
        $this->createOrderForPatient($patient);
        $this->createOrderForPatient($patient);

        $response = $this->actingAs($this->adminUser)->postJson(route('patients.bulk-delete'), [
            'patient_ids' => [$patient->id],
            'deletion_reason' => 'Duplicate patient registration',
            'deletion_remarks' => 'Attempting deletion with orders',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'deleted_count' => 0,
            'blocked_count' => 1,
        ]);
        $this->assertStringContainsString('associated test request', json_encode($response->json()));

        $this->assertDatabaseHas('patients', ['id' => $patient->id]);
    }

    /**
     * Scenario 7: Patient with released diagnostic report is blocked from deletion.
     */
    public function test_patient_with_released_report_is_blocked()
    {
        $patient = $this->createPatient();
        $order = $this->createOrderForPatient($patient, ['status' => 'released']);

        Report::create([
            'lab_order_id' => $order->id,
            'version' => 1,
            'status' => 'released',
            'file_path' => 'reports/test_report.pdf',
            'released_by' => $this->adminUser->id,
            'released_at' => now(),
        ]);

        $response = $this->actingAs($this->adminUser)->postJson(route('patients.bulk-delete'), [
            'patient_ids' => [$patient->id],
            'deletion_reason' => 'Incorrect patient information',
            'deletion_remarks' => 'Attempting deletion with released report',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'deleted_count' => 0,
            'blocked_count' => 1,
        ]);
        $this->assertStringContainsString('released medical diagnostic reports', json_encode($response->json()));

        $this->assertDatabaseHas('patients', ['id' => $patient->id]);
    }

    /**
     * Scenario 8: Patient with finalized invoices and payments is blocked from deletion.
     */
    public function test_patient_with_finalized_payments_is_blocked()
    {
        $patient = $this->createPatient();
        $order = $this->createOrderForPatient($patient);

        Payment::create([
            'invoice_id' => $order->invoice->id,
            'amount' => 250.00,
            'payment_method' => 'cash',
            'status' => 'completed',
            'payment_date' => now(),
            'received_by' => $this->adminUser->id,
        ]);
        $order->invoice->update([
            'amount_paid' => 250.00,
            'amount_due' => 0.00,
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->adminUser)->postJson(route('patients.bulk-delete'), [
            'patient_ids' => [$patient->id],
            'deletion_reason' => 'Registered by mistake',
            'deletion_remarks' => 'Attempting deletion with paid invoice',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'deleted_count' => 0,
            'blocked_count' => 1,
        ]);
        $this->assertStringContainsString('financial payments', json_encode($response->json()));

        $this->assertDatabaseHas('patients', ['id' => $patient->id]);
    }

    /**
     * Scenario 9: Mixed selection deletes eligible patients while preserving blocked ones.
     */
    public function test_mixed_selection_deletes_eligible_and_reports_blocked()
    {
        $eligiblePatient = $this->createPatient();

        $ineligiblePatient = $this->createPatient();
        $this->createOrderForPatient($ineligiblePatient);

        $response = $this->actingAs($this->adminUser)->postJson(route('patients.bulk-delete'), [
            'patient_ids' => [$eligiblePatient->id, $ineligiblePatient->id],
            'deletion_reason' => 'Duplicate patient registration',
            'deletion_remarks' => 'Mixed batch deletion',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'deleted_count' => 1,
            'blocked_count' => 1,
        ]);

        // Eligible patient is deleted
        $this->assertDatabaseMissing('patients', ['id' => $eligiblePatient->id]);

        // Ineligible patient is preserved
        $this->assertDatabaseHas('patients', ['id' => $ineligiblePatient->id]);
    }

    /**
     * Scenario 10: Audit log survives patient deletion.
     */
    public function test_audit_log_persists_after_patient_deletion()
    {
        $patient = $this->createPatient();
        $patientIdCode = $patient->patient_id;

        $response = $this->actingAs($this->adminUser)->postJson(route('patients.bulk-delete'), [
            'patient_ids' => [$patient->id],
            'deletion_reason' => 'Patient record created for testing purposes',
            'deletion_remarks' => 'Audit persistence check',
        ]);

        $response->assertStatus(200);

        // Verify activity log
        $activity = Activity::where('log_name', 'patients')
            ->where('description', 'like', "%{$patientIdCode}%")
            ->latest('id')
            ->first();

        $this->assertNotNull($activity, 'Activity log record was not created for patient deletion');
        $this->assertEquals($this->adminUser->id, $activity->causer_id);
        $this->assertEquals('Patient record created for testing purposes', $activity->properties['reason']);
        $this->assertEquals('Audit persistence check', $activity->properties['remarks']);
    }

    /**
     * Scenario 11: Transaction rollback on simulated exception.
     */
    public function test_transaction_rollback_on_database_exception()
    {
        $patient = $this->createPatient();
        $patientId = $patient->id;

        Patient::deleting(function ($model) use ($patientId) {
            if ($model->id === $patientId) {
                throw new \RuntimeException('Simulated database error during patient deletion');
            }
        });

        try {
            $this->actingAs($this->adminUser)->postJson(route('patients.bulk-delete'), [
                'patient_ids' => [$patientId],
                'deletion_reason' => 'Registered by mistake',
                'deletion_remarks' => 'Simulating failure',
            ]);
        } catch (\Throwable $e) {
            // Expected
        }

        $this->assertDatabaseHas('patients', ['id' => $patientId]);
    }
}
