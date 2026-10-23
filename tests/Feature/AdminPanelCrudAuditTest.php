<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\InventoryBatch;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\LabOrder;
use App\Models\LeavePolicy;
use App\Models\LeavePolicyRule;
use App\Models\LeaveType;
use App\Models\Patient;
use App\Models\ReferralPartner;
use App\Models\ReferralPartnerType;
use App\Models\Role;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AdminPanelCrudAuditTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $unauthorizedUser;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::where('slug', 'admin')->first();

        $this->adminUser = User::where('status', 'active')
            ->whereHas('roles', function ($q) {
                $q->where('slug', 'admin');
            })->first();

        if (!$this->adminUser) {
            $this->adminUser = User::create([
                'employee_id' => 'EMP-ADM-' . uniqid(),
                'name' => 'Active Admin User',
                'email' => 'active_admin_' . uniqid() . '@example.com',
                'password' => bcrypt('password'),
                'status' => 'active',
            ]);
            if ($adminRole) {
                $this->adminUser->roles()->attach($adminRole->id);
            }
        }

        // Create an unauthorized test user with receptionist role
        $role = Role::where('slug', 'receptionist')->first();
        $this->unauthorizedUser = User::create([
            'employee_id' => 'EMP-AUDIT-' . uniqid(),
            'name' => 'Unauthorized Audit User',
            'email' => 'unauth_audit_' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'status' => 'active',
        ]);
        if ($role) {
            $this->unauthorizedUser->roles()->attach($role->id);
        }
    }

    /* -------------------------------------------------------------------------- */
    /* 1. EXPENSES MODULE AUDIT & CRUD TESTS                                     */
    /* -------------------------------------------------------------------------- */

    public function test_expenses_index_accessible_by_authorized_user()
    {
        $response = $this->actingAs($this->adminUser)->get(route('expenses.index'));
        $response->assertStatus(200);
        $response->assertSee('All Recorded Expenses');
    }

    public function test_expenses_edit_and_update()
    {
        $category = ExpenseCategory::first() ?: ExpenseCategory::create(['name' => 'Office Supplies', 'is_active' => true]);

        $expense = Expense::create([
            'expense_number' => 'EXP-TEST-' . uniqid(),
            'expense_category_id' => $category->id,
            'amount' => 1250.00,
            'expense_date' => date('Y-m-d'),
            'payee' => 'Original Vendor',
            'payment_method' => 'cash',
            'created_by' => $this->adminUser->id,
        ]);

        // Access edit page
        $editResponse = $this->actingAs($this->adminUser)->get(route('expenses.edit', $expense->id));
        $editResponse->assertStatus(200);
        $editResponse->assertSee($expense->expense_number);

        // Update expense
        $updateResponse = $this->actingAs($this->adminUser)->put(route('expenses.update', $expense->id), [
            'expense_category_id' => $category->id,
            'amount' => 1850.50,
            'expense_date' => date('Y-m-d'),
            'payee' => 'Updated Vendor Ltd',
            'payment_method' => 'bank_transfer',
            'reference_number' => 'REF-998877',
            'description' => 'Updated expense description',
        ]);

        $updateResponse->assertRedirect(route('expenses.index'));
        $this->assertDatabaseHas('expenses', [
            'id' => $expense->id,
            'amount' => '1850.50',
            'payee' => 'Updated Vendor Ltd',
            'payment_method' => 'bank_transfer',
        ]);
    }

    public function test_expense_single_delete_requires_reason_and_logs_activity()
    {
        $category = ExpenseCategory::first() ?: ExpenseCategory::create(['name' => 'Utilities', 'is_active' => true]);

        $expense = Expense::create([
            'expense_number' => 'EXP-DEL-' . uniqid(),
            'expense_category_id' => $category->id,
            'amount' => 300.00,
            'expense_date' => date('Y-m-d'),
            'payee' => 'Electricity Board',
            'payment_method' => 'UPI',
            'created_by' => $this->adminUser->id,
        ]);

        // Delete with valid reason
        $response = $this->actingAs($this->adminUser)->delete(route('expenses.destroy', $expense->id), [
            'deletion_reason' => 'Duplicate expense entry',
            'deletion_remarks' => 'Accidentally entered twice',
        ]);

        $response->assertRedirect(route('expenses.index'));
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);

        // Verify audit log
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'expenses',
        ]);
    }

    public function test_expense_bulk_delete_deletes_records_safely()
    {
        $category = ExpenseCategory::first() ?: ExpenseCategory::create(['name' => 'Lab Chemicals', 'is_active' => true]);

        $exp1 = Expense::create([
            'expense_number' => 'EXP-B1-' . uniqid(),
            'expense_category_id' => $category->id,
            'amount' => 100.00,
            'expense_date' => date('Y-m-d'),
            'payee' => 'Dummy Payee 1',
            'payment_method' => 'cash',
            'created_by' => $this->adminUser->id,
        ]);

        $exp2 = Expense::create([
            'expense_number' => 'EXP-B2-' . uniqid(),
            'expense_category_id' => $category->id,
            'amount' => 200.00,
            'expense_date' => date('Y-m-d'),
            'payee' => 'Dummy Payee 2',
            'payment_method' => 'cash',
            'created_by' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->adminUser)->postJson(route('expenses.bulk-delete'), [
            'expense_ids' => [$exp1->id, $exp2->id],
            'deletion_reason' => 'Test / dummy record',
            'deletion_remarks' => 'Bulk cleaning demo data',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'deleted_count' => 2]);
        $this->assertDatabaseMissing('expenses', ['id' => $exp1->id]);
        $this->assertDatabaseMissing('expenses', ['id' => $exp2->id]);
    }

    public function test_unauthorized_user_cannot_delete_expense()
    {
        $category = ExpenseCategory::first() ?: ExpenseCategory::create(['name' => 'General', 'is_active' => true]);

        $expense = Expense::create([
            'expense_number' => 'EXP-SEC-' . uniqid(),
            'expense_category_id' => $category->id,
            'amount' => 500.00,
            'expense_date' => date('Y-m-d'),
            'payee' => 'Vendor',
            'payment_method' => 'cash',
            'created_by' => $this->adminUser->id,
        ]);

        $response = $this->actingAs($this->unauthorizedUser)->delete(route('expenses.destroy', $expense->id), [
            'deletion_reason' => 'Test',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseHas('expenses', ['id' => $expense->id]);
    }

    /* -------------------------------------------------------------------------- */
    /* 2. INVENTORY ITEMS MODULE AUDIT & REFERENTIAL INTEGRITY                   */
    /* -------------------------------------------------------------------------- */

    public function test_inventory_item_update_and_toggle()
    {
        $category = InventoryCategory::first() ?: InventoryCategory::create(['name' => 'Glassware', 'is_active' => true]);

        $item = InventoryItem::create([
            'item_code' => 'ITM-TEST-' . uniqid(),
            'name' => 'Test Reagent Glassware',
            'inventory_category_id' => $category->id,
            'unit' => 'Vial',
            'minimum_stock' => 5,
            'maximum_stock' => 50,
            'is_active' => true,
        ]);

        // Update item
        $response = $this->actingAs($this->adminUser)->put(route('inventory.items.update', $item->id), [
            'name' => 'Updated Reagent Glassware',
            'inventory_category_id' => $category->id,
            'unit' => 'Box of 10',
            'minimum_stock' => 10,
            'maximum_stock' => 100,
            'is_active' => true,
        ]);

        $response->assertRedirect(route('inventory.items.index'));
        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'name' => 'Updated Reagent Glassware',
            'unit' => 'Box of 10',
            'minimum_stock' => 10,
        ]);

        // Toggle status
        $toggleResponse = $this->actingAs($this->adminUser)->post(route('inventory.items.toggle', $item->id));
        $toggleResponse->assertRedirect(route('inventory.items.index'));
        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'is_active' => false,
        ]);
    }

    public function test_inventory_item_delete_blocked_when_referenced_in_batches()
    {
        $category = InventoryCategory::first() ?: InventoryCategory::create(['name' => 'Consumables', 'is_active' => true]);

        $item = InventoryItem::create([
            'item_code' => 'ITM-REF-' . uniqid(),
            'name' => 'Referenced Blood Tubes',
            'inventory_category_id' => $category->id,
            'unit' => 'Box',
            'minimum_stock' => 5,
            'maximum_stock' => 50,
            'is_active' => true,
        ]);

        // Create a batch linking to this item
        InventoryBatch::create([
            'inventory_item_id' => $item->id,
            'batch_number' => 'BATCH-TEST-01',
            'expiry_date' => date('Y-m-d', strtotime('+1 year')),
            'quantity' => 20,
            'cost' => 15.00,
        ]);

        // Attempt delete
        $response = $this->actingAs($this->adminUser)->deleteJson(route('inventory.items.destroy', $item->id));
        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
        $this->assertDatabaseHas('inventory_items', ['id' => $item->id]);
    }

    public function test_unreferenced_inventory_item_deleted_safely()
    {
        $category = InventoryCategory::first() ?: InventoryCategory::create(['name' => 'Test Cat', 'is_active' => true]);

        $item = InventoryItem::create([
            'item_code' => 'ITM-UNREF-' . uniqid(),
            'name' => 'Unreferenced Test Item',
            'inventory_category_id' => $category->id,
            'unit' => 'Pack',
            'minimum_stock' => 1,
            'maximum_stock' => 10,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->deleteJson(route('inventory.items.destroy', $item->id));
        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $this->assertDatabaseMissing('inventory_items', ['id' => $item->id]);
    }

    /* -------------------------------------------------------------------------- */
    /* 3. REFERRAL PARTNERS MODULE AUDIT & REFERENTIAL PROTECTION                */
    /* -------------------------------------------------------------------------- */

    public function test_system_default_partner_self_cannot_be_deleted()
    {
        // Partner ID 1 is 'Self'
        $response = $this->actingAs($this->adminUser)->delete(route('partners.destroy', 1));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('referral_partners', ['id' => 1]);
    }

    public function test_partner_with_linked_orders_cannot_be_deleted()
    {
        $type = ReferralPartnerType::first() ?: ReferralPartnerType::create(['name' => 'Hospital', 'is_active' => true]);

        $partner = ReferralPartner::create([
            'partner_id' => 'PART-ORD-' . uniqid(),
            'partner_type_id' => $type->id,
            'name' => 'Partner With Orders',
            'mobile' => '9876543210',
            'is_active' => true,
        ]);

        $patient = Patient::create([
            'patient_id' => 'PAT-REF-' . uniqid(),
            'name' => 'Order Test Patient',
            'gender' => 'male',
            'age' => 30,
            'mobile' => '9123456780',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);

        // Link an order
        LabOrder::create([
            'order_number' => 'BLS-ORD-' . uniqid(),
            'patient_id' => $patient->id,
            'referral_partner_id' => $partner->id,
            'registered_at' => now(),
            'status' => 'pending',
            'total_amount' => 500,
            'net_amount' => 500,
            'created_by' => $this->adminUser->id,
        ]);

        // Attempt delete
        $response = $this->actingAs($this->adminUser)->delete(route('partners.destroy', $partner->id));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('referral_partners', ['id' => $partner->id]);
    }

    public function test_unreferenced_dummy_partner_can_be_deleted_safely()
    {
        $type = ReferralPartnerType::first() ?: ReferralPartnerType::create(['name' => 'Clinic', 'is_active' => true]);

        $partner = ReferralPartner::create([
            'partner_id' => 'PART-DUM-' . uniqid(),
            'partner_type_id' => $type->id,
            'name' => 'Unreferenced Dummy Partner',
            'mobile' => '9988776655',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('partners.destroy', $partner->id));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('referral_partners', ['id' => $partner->id]);
    }

    /* -------------------------------------------------------------------------- */
    /* 4. LEAVE POLICIES MODULE AUDIT & ASSIGNMENT INTEGRITY                     */
    /* -------------------------------------------------------------------------- */

    public function test_unassigned_leave_policy_can_be_deleted()
    {
        $policy = LeavePolicy::create([
            'name' => 'Temporary Test Policy ' . uniqid(),
            'leave_year' => 2026,
            'is_active' => false,
            'created_by' => $this->adminUser->id,
        ]);

        $leaveType = LeaveType::first();
        if ($leaveType) {
            LeavePolicyRule::create([
                'leave_policy_id' => $policy->id,
                'leave_type_id' => $leaveType->id,
                'annual_entitlement' => 12,
                'accrual_method' => 'annual',
            ]);
        }

        $response = $this->actingAs($this->adminUser)->delete(route('leave-policies.destroy', $policy->id));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('leave_policies', ['id' => $policy->id]);
    }

    /* -------------------------------------------------------------------------- */
    /* 5. EMPLOYEE SELF-DELETION AUDIT                                           */
    /* -------------------------------------------------------------------------- */

    public function test_administrator_cannot_delete_their_own_account()
    {
        $dept = Department::first() ?: Department::create(['name' => 'Administration', 'code' => 'ADMIN', 'is_active' => true]);
        $desig = Designation::first() ?: Designation::create(['name' => 'Administrator', 'department_id' => $dept->id, 'is_active' => true]);

        $employee = Employee::where('user_id', $this->adminUser->id)->first();
        if (!$employee) {
            $employee = Employee::create([
                'user_id' => $this->adminUser->id,
                'full_name' => $this->adminUser->name,
                'department_id' => $dept->id,
                'designation_id' => $desig->id,
                'mobile' => '9999999999',
                'joining_date' => now()->toDateString(),
                'employment_type' => 'full_time',
                'status' => 'active',
            ]);
        }

        $response = $this->actingAs($this->adminUser)->delete(route('employees.destroy', $employee->id));
        $response->assertSessionHas('error', 'You cannot delete your own employee or user account.');
        $this->assertDatabaseHas('employees', ['id' => $employee->id]);
    }

    /* -------------------------------------------------------------------------- */
    /* 6. TEST DEPARTMENTS & TESTS DEACTIVATION VS DELETION                      */
    /* -------------------------------------------------------------------------- */

    public function test_test_department_with_tests_is_deactivated_instead_of_hard_deleted()
    {
        $dept = TestDepartment::create([
            'name' => 'Dept With Tests ' . uniqid(),
            'code' => 'DWT' . rand(100, 999),
            'is_active' => true,
        ]);

        Test::create([
            'test_code' => 'TST-' . uniqid(),
            'test_name' => 'Sub Test',
            'test_department_id' => $dept->id,
            'price' => 100,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('test-departments.destroy', $dept->id));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('test_departments', [
            'id' => $dept->id,
            'is_active' => false,
        ]);
    }

    public function test_unreferenced_test_department_can_be_deleted()
    {
        $dept = TestDepartment::create([
            'name' => 'Empty Test Dept ' . uniqid(),
            'code' => 'ETD' . rand(100, 999),
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->delete(route('test-departments.destroy', $dept->id));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('test_departments', ['id' => $dept->id]);
    }
}
