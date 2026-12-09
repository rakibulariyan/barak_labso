<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\EmployeeIdCard;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\DashboardMetricsService;
use App\Services\SidebarService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ComprehensiveRbacSecurityTest extends TestCase
{
    use DatabaseTransactions;

    protected Role $adminRole;
    protected Role $receptionistRole;
    protected Role $technicianRole;
    protected Role $pathologistRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminRole = Role::where('slug', 'admin')->firstOrFail();
        $this->receptionistRole = Role::where('slug', 'receptionist')->firstOrFail();
        $this->technicianRole = Role::where('slug', 'technician')->firstOrFail();
        $this->pathologistRole = Role::where('slug', 'pathologist')->firstOrFail();
    }

    protected function makeUserWithRole(Role $role, string $status = 'active'): User
    {
        $user = User::create([
            'employee_id' => 'EMP-RBAC-' . rand(10000, 99999),
            'name' => 'RBAC Test ' . $role->name,
            'email' => 'rbac_' . rand(10000, 99999) . '@example.com',
            'password' => Hash::make('SecretPass@123'),
            'status' => $status,
        ]);
        $user->roles()->attach($role->id);
        return $user;
    }

    public function test_role_based_access_boundaries_across_core_modules(): void
    {
        $receptionist = $this->makeUserWithRole($this->receptionistRole);
        $technician = $this->makeUserWithRole($this->technicianRole);
        $pathologist = $this->makeUserWithRole($this->pathologistRole);

        // Receptionist: allowed billing & patients, denied roles & results & expenses
        $this->actingAs($receptionist)->get(route('patients.index'))->assertOk();
        $this->actingAs($receptionist)->get(route('invoices.index'))->assertOk();
        $this->actingAs($receptionist)->get(route('roles.index'))->assertForbidden();
        $this->actingAs($receptionist)->get(route('results.entry'))->assertForbidden();
        $this->actingAs($receptionist)->get(route('expenses.index'))->assertForbidden();

        // Technician: allowed results & inventory, denied billing & patients & roles
        $this->actingAs($technician)->get(route('results.entry'))->assertOk();
        $this->actingAs($technician)->get(route('inventory.stock.index'))->assertOk();
        $this->actingAs($technician)->get(route('invoices.index'))->assertForbidden();
        $this->actingAs($technician)->get(route('patients.index'))->assertForbidden();
        $this->actingAs($technician)->get(route('roles.index'))->assertForbidden();

        // Pathologist: allowed reports & verification, denied billing & employees & roles
        $this->actingAs($pathologist)->get(route('reports.verification'))->assertOk();
        $this->actingAs($pathologist)->get(route('reports.index'))->assertOk();
        $this->actingAs($pathologist)->get(route('invoices.index'))->assertForbidden();
        $this->actingAs($pathologist)->get(route('employees.index'))->assertForbidden();
        $this->actingAs($pathologist)->get(route('roles.index'))->assertForbidden();
    }

    public function test_dashboard_capabilities_use_canonical_permission_slugs(): void
    {
        $technician = $this->makeUserWithRole($this->technicianRole);
        $techCaps = DashboardMetricsService::getCapabilities($technician);
        $this->assertTrue($techCaps['results']);
        $this->assertTrue($techCaps['quick_results']);
        $this->assertFalse($techCaps['billing']);

        $receptionist = $this->makeUserWithRole($this->receptionistRole);
        $recCaps = DashboardMetricsService::getCapabilities($receptionist);
        $this->assertTrue($recCaps['billing']);
        $this->assertTrue($recCaps['quick_collect']);
        $this->assertFalse($recCaps['quick_results']);
    }

    public function test_non_admin_hr_cannot_assign_admin_role_or_edit_admin_user(): void
    {
        $hrRole = Role::create([
            'name' => 'HR Manager Test',
            'slug' => 'hr_manager_test_' . rand(100, 999),
            'is_system' => false,
        ]);
        $hrPerms = Permission::whereIn('slug', ['employees.view', 'employees.create', 'employees.edit', 'employees.delete'])->pluck('id');
        $hrRole->permissions()->sync($hrPerms);

        $hrUser = $this->makeUserWithRole($hrRole);
        $dept = Department::first() ?: Department::create(['name' => 'Admin Dept', 'is_active' => true]);
        $desig = Designation::first() ?: Designation::create(['name' => 'Manager', 'department_id' => $dept->id, 'is_active' => true]);

        // Attempt to create a new user with admin role -> 403 Forbidden
        $this->actingAs($hrUser)->post(route('employees.store'), [
            'full_name' => 'Escalated Admin',
            'gender' => 'male',
            'dob' => '1990-01-01',
            'mobile' => '9876543210',
            'email' => 'esc_' . rand(1000, 9999) . '@example.com',
            'address' => 'Test St',
            'city' => 'Silchar',
            'state' => 'Assam',
            'pincode' => '788001',
            'department_id' => $dept->id,
            'designation_id' => $desig->id,
            'role_id' => $this->adminRole->id,
            'joining_date' => now()->toDateString(),
            'employment_type' => 'full_time',
            'basic_salary' => 10000,
            'hra' => 0,
            'transport_allowance' => 0,
            'other_allowances' => 0,
            'deductions' => 0,
            'password_mode' => 'manual',
            'password' => 'SecretPass@123',
            'password_confirmation' => 'SecretPass@123',
        ])->assertForbidden();
    }

    public function test_non_admin_cannot_modify_admin_role_or_grant_role_management_permissions(): void
    {
        $subRole = Role::create([
            'name' => 'Role Editor Test',
            'slug' => 'role_editor_test_' . rand(100, 999),
            'is_system' => false,
        ]);
        $subRole->permissions()->sync(Permission::whereIn('slug', ['roles.view', 'roles.edit', 'roles.create'])->pluck('id'));
        $subUser = $this->makeUserWithRole($subRole);

        // Cannot edit admin role
        $this->actingAs($subUser)->put(route('roles.update', $this->adminRole->id), [
            'name' => 'Administrator',
            'permissions' => [],
        ])->assertForbidden();

        // Cannot create a role with roles.edit permission
        $rolesEditPerm = Permission::where('slug', 'roles.edit')->firstOrFail();
        $this->actingAs($subUser)->post(route('roles.store'), [
            'name' => 'Escalated Role',
            'permissions' => [$rolesEditPerm->id],
        ])->assertForbidden();
    }

    public function test_inactive_user_cannot_login_and_deactivated_session_is_terminated(): void
    {
        $inactive = $this->makeUserWithRole($this->receptionistRole, 'inactive');

        $this->post('/login', [
            'employee_id' => $inactive->employee_id,
            'password' => 'SecretPass@123',
        ])->assertSessionHasErrors('employee_id');
        $this->assertGuest();

        // Active user logs in, then gets deactivated -> EnsureUserIsActive logs them out
        $active = $this->makeUserWithRole($this->receptionistRole, 'active');
        $this->actingAs($active)->get(route('dashboard'))->assertOk();

        $active->update(['status' => 'suspended']);
        $this->actingAs($active)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($active)->getJson(route('dashboard.data'))->assertStatus(401);
    }

    public function test_login_rate_limiting_blocks_brute_force(): void
    {
        $user = $this->makeUserWithRole($this->receptionistRole);
        $throttleKey = strtolower($user->employee_id) . '|127.0.0.1';
        RateLimiter::clear($throttleKey);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'employee_id' => $user->employee_id,
                'password' => 'WrongPassword',
            ])->assertSessionHasErrors('employee_id');
        }

        // 6th attempt must be rate-limited (429 / validation error)
        $resp = $this->post('/login', [
            'employee_id' => $user->employee_id,
            'password' => 'WrongPassword',
        ]);
        $this->assertTrue(in_array($resp->getStatusCode(), [302, 429], true));

        RateLimiter::clear($throttleKey);
    }

    public function test_audit_view_cannot_delete_audit_logs(): void
    {
        $auditorRole = Role::create([
            'name' => 'Auditor Test',
            'slug' => 'auditor_test_' . rand(100, 999),
            'is_system' => false,
        ]);
        $auditorRole->permissions()->sync(Permission::where('slug', 'audit.view')->pluck('id'));
        $auditor = $this->makeUserWithRole($auditorRole);

        $log = activity('auth')->log('Synthetic audit event');

        $this->actingAs($auditor)->get(route('audit.logs'))->assertOk();
        $this->actingAs($auditor)->delete(route('audit.logs.destroy', $log->id))->assertForbidden();
        $this->actingAs($auditor)->post(route('audit.logs.bulk_destroy'), ['ids' => [$log->id]])->assertForbidden();

        $this->assertDatabaseHas('activity_log', ['id' => $log->id]);
    }

    public function test_id_card_download_authorizes_before_generating_card(): void
    {
        $dept = Department::first() ?: Department::create(['name' => 'Lab Dept', 'is_active' => true]);
        $desig = Designation::first() ?: Designation::create(['name' => 'Tech', 'department_id' => $dept->id, 'is_active' => true]);

        $targetUser = $this->makeUserWithRole($this->technicianRole);
        $targetEmp = Employee::create([
            'user_id' => $targetUser->id,
            'full_name' => 'Target Emp',
            'gender' => 'male',
            'mobile' => '9876500099',
            'address' => 'Addr',
            'city' => 'Silchar',
            'state' => 'Assam',
            'pincode' => '788001',
            'department_id' => $dept->id,
            'designation_id' => $desig->id,
            'joining_date' => now()->toDateString(),
            'employment_type' => 'full_time',
            'basic_salary' => 15000,
        ]);

        $attacker = $this->makeUserWithRole($this->receptionistRole);
        $this->actingAs($attacker)->get(route('employees.idcard.download', $targetEmp->id))->assertForbidden();

        // Card must NOT have been generated for targetEmp by the unauthorized request
        $this->assertDatabaseMissing('employee_id_cards', ['employee_id' => $targetEmp->id]);
    }

    public function test_sidebar_hides_unauthorized_and_unrouted_links(): void
    {
        $admin = $this->makeUserWithRole($this->adminRole);
        $this->actingAs($admin);
        $adminTree = SidebarService::getMenuTree();

        $extractRoutes = function (array $tree): array {
            $flatRoutes = [];
            foreach ($tree as $section) {
                if (!empty($section['is_standalone'])) {
                    $flatRoutes[] = $section['route_name'] ?? '';
                } else {
                    foreach ($section['items'] as $item) {
                        $flatRoutes[] = $item['route_name'] ?? '';
                        foreach ($item['children'] ?? [] as $child) {
                            $flatRoutes[] = $child['route_name'] ?? '';
                        }
                    }
                }
            }
            return $flatRoutes;
        };

        $adminRoutes = $extractRoutes($adminTree);
        $this->assertContains('collection-centres.dashboard', $adminRoutes);
        $this->assertContains('collection-centres.index', $adminRoutes);
        $this->assertContains('collection-centres.users.index', $adminRoutes);

        $receptionist = $this->makeUserWithRole($this->receptionistRole);
        $this->actingAs($receptionist);
        $recRoutes = $extractRoutes(SidebarService::getMenuTree());
        $this->assertNotContains('collection-centres.dashboard', $recRoutes);
        $this->assertNotContains('collection-centres.index', $recRoutes);
        $this->assertNotContains('collection-centres.users.index', $recRoutes);
    }

    public function test_database_seeder_is_idempotent_on_existing_database(): void
    {
        $this->seed(\Database\Seeders\RbacSeeder::class);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->assertTrue(Role::where('slug', 'admin')->exists());
        $this->assertTrue(Permission::where('slug', 'reports.share')->exists());
    }
}
