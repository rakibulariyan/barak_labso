<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Report;
use App\Models\Result;
use App\Models\Role;
use App\Models\Test;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class LabOrderBulkDeleteTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $unauthorizedUser;
    protected Patient $patient;
    protected Test $test;

    protected function setUp(): void
    {
        parent::setUp();

        // Admin User with full permissions
        $this->adminUser = User::whereHas('roles', fn($q) => $q->where('slug', 'admin'))->first()
            ?: User::first();

        // Non-admin user without orders.delete permission
        $role = Role::where('slug', 'receptionist')->first();
        $this->unauthorizedUser = User::create([
            'employee_id' => 'EMP-' . uniqid(),
            'name' => 'Test Receptionist',
            'email' => 'receptionist_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]);
        if ($role) {
            $this->unauthorizedUser->roles()->attach($role->id);
        }

        // Test patient
        $this->patient = Patient::create([
            'patient_id' => 'PID-' . uniqid(),
            'name' => 'Alice Test Patient',
            'gender' => 'female',
            'age' => 30,
            'age_unit' => 'years',
            'mobile' => '9876543210',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);

        // Test item
        $this->test = Test::first() ?: Test::create([
            'test_code' => 'TEST_CODE_01',
            'test_name' => 'Blood Sugar Fasting',
            'price' => 150.00,
            'is_active' => true,
        ]);
    }

    /**
     * Helper to create a test lab order with invoice and test line items.
     */
    protected function createLabOrder(array $attributes = []): LabOrder
    {
        $orderNumber = 'ORD-TEST-' . uniqid();

        $order = LabOrder::create(array_merge([
            'order_number' => $orderNumber,
            'patient_id' => $this->patient->id,
            'collection_centre_id' => 1,
            'registered_at' => now(),
            'status' => 'pending',
            'total_amount' => 150.00,
            'discount_amount' => 0.00,
            'net_amount' => 150.00,
            'created_by' => $this->adminUser->id,
        ], $attributes));

        $orderTest = OrderTest::create([
            'lab_order_id' => $order->id,
            'test_id' => $this->test->id,
            'price' => 150.00,
            'result_status' => 'pending',
        ]);

        Result::create([
            'order_test_id' => $orderTest->id,
            'test_parameter_id' => null,
            'value' => null,
            'unit' => 'mg/dL',
            'flag' => 'normal',
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-TEST-' . uniqid(),
            'lab_order_id' => $order->id,
            'patient_id' => $this->patient->id,
            'subtotal' => 150.00,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total' => 150.00,
            'payment_status' => 'pending',
            'amount_paid' => 0,
            'amount_due' => 150.00,
            'created_by' => $this->adminUser->id,
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'test_id' => $this->test->id,
            'description' => $this->test->test_name,
            'amount' => 150.00,
        ]);

        return $order;
    }

    /**
     * Scenario 1: Delete one eligible test request.
     */
    public function test_can_delete_single_eligible_test_request()
    {
        $order = $this->createLabOrder();
        $orderId = $order->id;
        $orderNumber = $order->order_number;

        $response = $this->actingAs($this->adminUser)->postJson(route('orders.bulk-delete'), [
            'order_ids' => [$orderId],
            'deletion_reason' => 'Test request entered by mistake',
            'deletion_remarks' => 'Entered duplicate under test',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'deleted_count' => 1,
        ]);

        $this->assertDatabaseMissing('lab_orders', ['id' => $orderId]);
        $this->assertDatabaseMissing('order_tests', ['lab_order_id' => $orderId]);
        $this->assertDatabaseMissing('invoices', ['lab_order_id' => $orderId]);
    }

    /**
     * Scenario 2: Bulk-delete multiple eligible requests.
     */
    public function test_can_bulk_delete_multiple_eligible_requests()
    {
        $order1 = $this->createLabOrder();
        $order2 = $this->createLabOrder();

        $response = $this->actingAs($this->adminUser)->postJson(route('orders.bulk-delete'), [
            'order_ids' => [$order1->id, $order2->id],
            'deletion_reason' => 'Duplicate registration',
            'deletion_remarks' => 'Bulk cleaning test entries',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'deleted_count' => 2,
        ]);

        $this->assertDatabaseMissing('lab_orders', ['id' => $order1->id]);
        $this->assertDatabaseMissing('lab_orders', ['id' => $order2->id]);
    }

    /**
     * Scenario 3: Attempt deletion without a reason (fails validation).
     */
    public function test_attempt_deletion_without_reason_fails_validation()
    {
        $order = $this->createLabOrder();

        $response = $this->actingAs($this->adminUser)->postJson(route('orders.bulk-delete'), [
            'order_ids' => [$order->id],
            'deletion_reason' => '',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['deletion_reason']);
        $this->assertDatabaseHas('lab_orders', ['id' => $order->id]);
    }

    /**
     * Scenario 4: Attempt deletion when reason is 'Other' without required remarks.
     */
    public function test_attempt_deletion_with_reason_other_requires_remarks()
    {
        $order = $this->createLabOrder();

        $response = $this->actingAs($this->adminUser)->postJson(route('orders.bulk-delete'), [
            'order_ids' => [$order->id],
            'deletion_reason' => 'Other',
            'deletion_remarks' => '',
        ]);

        $response->assertStatus(422);
        $response->assertJsonFragment([
            'success' => false,
        ]);
        $this->assertDatabaseHas('lab_orders', ['id' => $order->id]);
    }

    /**
     * Scenario 5: Attempt deletion without permission (403 Forbidden).
     */
    public function test_attempt_deletion_without_permission_is_forbidden()
    {
        $order = $this->createLabOrder();

        $response = $this->actingAs($this->unauthorizedUser)->postJson(route('orders.bulk-delete'), [
            'order_ids' => [$order->id],
            'deletion_reason' => 'Request cancelled by the patient',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseHas('lab_orders', ['id' => $order->id]);
    }

    /**
     * Scenario 6: Delete one of multiple requests belonging to the same patient.
     * Patient record and the other request MUST remain intact.
     */
    public function test_deleting_one_request_preserves_patient_and_other_requests()
    {
        $order1 = $this->createLabOrder();
        $order2 = $this->createLabOrder(); // Same patient

        $response = $this->actingAs($this->adminUser)->postJson(route('orders.bulk-delete'), [
            'order_ids' => [$order1->id],
            'deletion_reason' => 'Duplicate registration',
            'deletion_remarks' => 'Deleting redundant second order',
        ]);

        $response->assertStatus(200);

        // Order 1 is deleted
        $this->assertDatabaseMissing('lab_orders', ['id' => $order1->id]);

        // Order 2 is intact
        $this->assertDatabaseHas('lab_orders', ['id' => $order2->id]);

        // Patient record is intact
        $this->assertDatabaseHas('patients', ['id' => $this->patient->id]);
    }

    /**
     * Scenario 7: Delete request associated with recorded payment and invoice.
     * Request-specific payment and invoice are deleted, while patient and master test in database are strictly preserved.
     */
    public function test_deletes_request_with_recorded_payment_while_preserving_patient_and_master_test()
    {
        $order = $this->createLabOrder();
        $invoiceId = $order->invoice->id;

        // Record a completed payment on the invoice
        $payment = Payment::create([
            'invoice_id' => $invoiceId,
            'amount' => 150.00,
            'payment_method' => 'cash',
            'status' => 'completed',
            'payment_date' => now(),
            'received_by' => $this->adminUser->id,
        ]);
        $order->invoice->update([
            'amount_paid' => 150.00,
            'amount_due' => 0.00,
            'payment_status' => 'paid',
        ]);

        $response = $this->actingAs($this->adminUser)->postJson(route('orders.bulk-delete'), [
            'order_ids' => [$order->id],
            'deletion_reason' => 'Request cancelled by the patient',
            'deletion_remarks' => 'Deleting paid request and cleaning invoice',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // Order, invoice, and payment are deleted
        $this->assertDatabaseMissing('lab_orders', ['id' => $order->id]);
        $this->assertDatabaseMissing('invoices', ['id' => $invoiceId]);
        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);

        // CRITICAL: Master test in database is NOT deleted
        $this->assertDatabaseHas('tests', ['id' => $this->test->id]);

        // CRITICAL: Patient record and details are NOT deleted
        $this->assertDatabaseHas('patients', [
            'id' => $this->patient->id,
            'name' => 'Alice Test Patient',
            'mobile' => '9876543210',
        ]);
    }

    /**
     * Scenario 8: Delete request with reports and results.
     * Report records are deleted, while patient and master test catalog are preserved.
     */
    public function test_deletes_request_with_reports_while_preserving_patient_and_master_test()
    {
        $order = $this->createLabOrder(['status' => 'released']);

        $report = Report::create([
            'lab_order_id' => $order->id,
            'version' => 1,
            'status' => 'released',
            'file_path' => 'reports/test_report.pdf',
            'released_by' => $this->adminUser->id,
            'released_at' => now(),
        ]);

        $response = $this->actingAs($this->adminUser)->postJson(route('orders.bulk-delete'), [
            'order_ids' => [$order->id],
            'deletion_reason' => 'Duplicate registration',
            'deletion_remarks' => 'Removing duplicate registration',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // Order and report are deleted
        $this->assertDatabaseMissing('lab_orders', ['id' => $order->id]);
        $this->assertDatabaseMissing('reports', ['id' => $report->id]);

        // CRITICAL: Master test in database is NOT deleted
        $this->assertDatabaseHas('tests', ['id' => $this->test->id]);

        // CRITICAL: Patient record is NOT deleted
        $this->assertDatabaseHas('patients', ['id' => $this->patient->id]);
    }

    /**
     * Scenario 9: Non-existent order in bulk selection prevents any deletion.
     */
    public function test_non_existent_order_in_bulk_selection_fails_validation()
    {
        $eligibleOrder = $this->createLabOrder();

        $response = $this->actingAs($this->adminUser)->postJson(route('orders.bulk-delete'), [
            'order_ids' => [$eligibleOrder->id, 999999],
            'deletion_reason' => 'Duplicate registration',
            'deletion_remarks' => 'Mixed selection test',
        ]);

        $response->assertStatus(422);

        // The valid order should NOT be deleted
        $this->assertDatabaseHas('lab_orders', ['id' => $eligibleOrder->id]);
    }

    /**
     * Scenario 11: Audit log survives deletion.
     */
    public function test_audit_log_is_recorded_and_persists_after_deletion()
    {
        $order = $this->createLabOrder();
        $orderNumber = $order->order_number;

        $response = $this->actingAs($this->adminUser)->postJson(route('orders.bulk-delete'), [
            'order_ids' => [$order->id],
            'deletion_reason' => 'Test request entered by mistake',
            'deletion_remarks' => 'Logged audit verification test',
        ]);

        $response->assertStatus(200);

        // Verify activity log exists for this order deletion
        $activity = Activity::where('log_name', 'lab_orders')
            ->where('description', 'like', "%{$orderNumber}%")
            ->latest('id')
            ->first();

        $this->assertNotNull($activity, 'Activity log record was not created for order deletion');
        $this->assertEquals($this->adminUser->id, $activity->causer_id);
        $this->assertEquals('Test request entered by mistake', $activity->properties['deletion_reason']);
        $this->assertEquals('Logged audit verification test', $activity->properties['deletion_remarks']);
    }

    /**
     * Scenario 12: Transaction rollback on simulated exception.
     */
    public function test_transaction_rollback_on_database_exception()
    {
        $order = $this->createLabOrder();
        $orderId = $order->id;

        // Force an exception during order deletion by intercepting deleting event
        LabOrder::deleting(function ($model) use ($orderId) {
            if ($model->id === $orderId) {
                throw new \RuntimeException('Simulated database failure during deletion');
            }
        });

        try {
            $this->actingAs($this->adminUser)->postJson(route('orders.bulk-delete'), [
                'order_ids' => [$orderId],
                'deletion_reason' => 'Duplicate registration',
                'deletion_remarks' => 'Simulating failure',
            ]);
        } catch (\Throwable $e) {
            // Expected
        }

        // Verify order and all dependent items were rolled back and still exist
        $this->assertDatabaseHas('lab_orders', ['id' => $orderId]);
        $this->assertDatabaseHas('invoices', ['lab_order_id' => $orderId]);
    }
}
