<?php

namespace Tests\Feature;

use App\Models\CollectionCentre;
use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CollectionCentreIsolationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_collection_centre_user_is_limited_to_assigned_records_and_operational_permissions(): void
    {
        $first = CollectionCentre::create(['name' => 'Audit Centre A', 'is_active' => true]);
        $second = CollectionCentre::create(['name' => 'Audit Centre B', 'is_active' => true]);
        $user = User::factory()->create([
            'account_type' => 'collection_centre',
            'collection_centre_id' => $first->id,
            'status' => 'active',
        ]);
        $patientA = Patient::create(['patient_id' => 'CC-A-' . uniqid(), 'name' => 'Centre A Patient', 'gender' => 'male', 'mobile' => '9000000001', 'is_active' => true, 'registered_by' => $user->id]);
        $patientB = Patient::create(['patient_id' => 'CC-B-' . uniqid(), 'name' => 'Centre B Patient', 'gender' => 'female', 'mobile' => '9000000002', 'is_active' => true, 'registered_by' => $user->id]);
        $orderA = LabOrder::create(['order_number' => 'CC-A-' . uniqid(), 'patient_id' => $patientA->id, 'collection_centre_id' => $first->id, 'status' => 'pending', 'total_amount' => 10, 'discount_amount' => 0, 'net_amount' => 10, 'created_by' => $user->id]);
        $orderB = LabOrder::create(['order_number' => 'CC-B-' . uniqid(), 'patient_id' => $patientB->id, 'collection_centre_id' => $second->id, 'status' => 'pending', 'total_amount' => 20, 'discount_amount' => 0, 'net_amount' => 20, 'created_by' => $user->id]);
        Invoice::create(['invoice_number' => 'CC-A-' . uniqid(), 'lab_order_id' => $orderA->id, 'patient_id' => $patientA->id, 'subtotal' => 10, 'total' => 10, 'amount_paid' => 0, 'amount_due' => 10, 'payment_status' => 'pending', 'created_by' => $user->id]);
        Invoice::create(['invoice_number' => 'CC-B-' . uniqid(), 'lab_order_id' => $orderB->id, 'patient_id' => $patientB->id, 'subtotal' => 20, 'total' => 20, 'amount_paid' => 0, 'amount_due' => 20, 'payment_status' => 'pending', 'created_by' => $user->id]);

        $this->actingAs($user);

        $this->assertTrue($user->hasPermission('orders.create'));
        $this->assertTrue($user->hasPermission('billing.view'));
        $this->assertFalse($user->hasPermission('results.enter'));
        $this->assertSame([$orderA->id], LabOrder::pluck('id')->all());
        $this->assertSame([$patientA->id], Patient::pluck('id')->all());
        $this->assertSame(1, Invoice::count());
        $this->assertTrue($this->get(route('orders.index'))->isOk());
    }

    public function test_inactive_assigned_centre_blocks_login(): void
    {
        $centre = CollectionCentre::create(['name' => 'Inactive Audit Centre', 'is_active' => false]);
        $user = User::factory()->create(['employee_id' => 'CC-LOGIN-' . uniqid(), 'account_type' => 'collection_centre', 'collection_centre_id' => $centre->id, 'status' => 'active', 'password' => Hash::make('password')]);

        $response = $this->withoutMiddleware()->post(route('login'), ['employee_id' => $user->employee_id, 'password' => 'password']);
        $response->assertStatus(302);
        $this->assertGuest();
    }

    public function test_collection_centre_dashboard_renders_with_joined_invoice_data(): void
    {
        $permission = Permission::firstOrCreate(['slug' => 'collection_centres.view'], ['name' => 'View collection centres']);
        $role = Role::firstOrCreate(['slug' => 'cc-dashboard-test'], ['name' => 'CC dashboard test']);
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach($role->id);
        $centre = CollectionCentre::create(['name' => 'Dashboard Audit Centre', 'is_active' => true]);
        $patient = Patient::create(['patient_id' => 'CC-DASH-' . uniqid(), 'name' => 'Dashboard Patient', 'gender' => 'male', 'mobile' => '9000000003', 'is_active' => true, 'registered_by' => $admin->id]);
        $order = LabOrder::create(['order_number' => 'CC-DASH-' . uniqid(), 'patient_id' => $patient->id, 'collection_centre_id' => $centre->id, 'registered_at' => now(), 'status' => 'pending', 'total_amount' => 25, 'discount_amount' => 0, 'net_amount' => 25, 'created_by' => $admin->id]);
        Invoice::create(['invoice_number' => 'CC-DASH-' . uniqid(), 'lab_order_id' => $order->id, 'patient_id' => $patient->id, 'subtotal' => 25, 'total' => 25, 'amount_paid' => 0, 'amount_due' => 25, 'payment_status' => 'pending', 'created_by' => $admin->id]);

        $response = $this->actingAs($admin)->get(route('collection-centres.dashboard'));

        $response->assertOk()->assertSee('Collection Centre Dashboard')->assertSee('Dashboard Audit Centre');
    }

    public function test_cc_users_screen_filters_and_paginates_server_side(): void
    {
        $permission = Permission::firstOrCreate(['slug' => 'collection_centres.manage'], ['name' => 'Manage collection centres']);
        $role = Role::firstOrCreate(['slug' => 'cc-users-test'], ['name' => 'CC users test']);
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach($role->id);
        $centre = CollectionCentre::create(['name' => 'Users Audit Centre', 'is_active' => true]);
        User::factory()->count(2)->create(['account_type' => 'collection_centre', 'collection_centre_id' => $centre->id, 'status' => 'active']);

        $response = $this->actingAs($admin)->get(route('collection-centres.users.index', ['collection_centre_id' => $centre->id, 'per_page' => 10]));

        $response->assertOk()->assertSee('2 matching accounts')->assertSee('Rows per page')->assertSee('Users Audit Centre');
    }

    public function test_collection_centre_crud_and_user_password_update(): void
    {
        $managePerm = Permission::firstOrCreate(['slug' => 'collection_centres.manage'], ['name' => 'Manage collection centres']);
        $viewPerm = Permission::firstOrCreate(['slug' => 'collection_centres.view'], ['name' => 'View collection centres']);
        $role = Role::firstOrCreate(['slug' => 'cc-crud-test'], ['name' => 'CC CRUD test']);
        $role->permissions()->syncWithoutDetaching([$managePerm->id, $viewPerm->id]);
        $admin = User::factory()->create(['status' => 'active']);
        $admin->roles()->attach($role->id);

        // Index renders cleanly
        $this->actingAs($admin)->get(route('collection-centres.index'))->assertOk()->assertSee('Collection Centres');

        // Store centre
        $this->actingAs($admin)->post(route('collection-centres.store'), [
            'name' => 'Hailakandi Centre',
            'mobile' => '9876543211',
            'district' => 'Hailakandi',
        ])->assertRedirect();

        $centre = CollectionCentre::where('name', 'Hailakandi Centre')->firstOrFail();

        // Show renders cleanly
        $this->actingAs($admin)->get(route('collection-centres.show', $centre))->assertOk()->assertSee('Hailakandi Centre');

        // Create & update CC User including password confirmation
        $this->actingAs($admin)->post(route('collection-centres.users.store'), [
            'name' => 'CC Operator',
            'email' => 'ccop_' . uniqid() . '@example.com',
            'collection_centre_id' => $centre->id,
            'password' => 'SecretPass123',
            'password_confirmation' => 'SecretPass123',
            'status' => 'active',
        ])->assertRedirect();

        $ccUser = User::where('collection_centre_id', $centre->id)->where('account_type', 'collection_centre')->firstOrFail();

        $this->actingAs($admin)->put(route('collection-centres.users.update', $ccUser), [
            'name' => 'CC Operator Updated',
            'email' => $ccUser->email,
            'collection_centre_id' => $centre->id,
            'password' => 'NewSecretPass123',
            'password_confirmation' => 'NewSecretPass123',
            'status' => 'active',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $ccUser->refresh();
        $this->assertSame('CC Operator Updated', $ccUser->name);
        $this->assertTrue(Hash::check('NewSecretPass123', $ccUser->password));
    }
}
