<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\ReferralPartner;
use App\Models\ReferralPartnerType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RegisterPartnerModalTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $viewerUser;
    protected ReferralPartnerType $doctorType;
    protected ReferralPartnerType $clinicType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create(['status' => 'active']);
        $adminRole = Role::where('slug', 'admin')->first() ?: Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->viewerUser = User::factory()->create(['status' => 'active']);
        $viewPerm = Permission::firstOrCreate(['slug' => 'referrals.view'], ['name' => 'View Referrals', 'module' => 'referrals']);
        $viewerRole = Role::create(['name' => 'Ref Modal Viewer', 'slug' => 'ref_modal_viewer_' . uniqid()]);
        $viewerRole->permissions()->attach($viewPerm->id);
        $this->viewerUser->roles()->attach($viewerRole->id);

        $this->doctorType = ReferralPartnerType::firstOrCreate(['name' => 'Doctor'], ['is_active' => true]);
        $this->clinicType = ReferralPartnerType::firstOrCreate(['name' => 'Clinic'], ['is_active' => true]);
    }

    public function test_partners_directory_renders_register_partner_modal_and_create_redirects(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('partners.index'));
        $response->assertStatus(200);
        $response->assertSee('id="openRegisterPartnerModalBtn"', false);
        $response->assertSee('id="registerPartnerModal"', false);
        $response->assertSee('Partner Information');
        $response->assertSee('Contact Information');
        $response->assertSee('Commission rates are not set during registration');

        $createRedirect = $this->actingAs($this->adminUser)->get(route('partners.create'));
        $createRedirect->assertRedirect(route('partners.index', ['register' => 1]));

        $viewerResp = $this->actingAs($this->viewerUser)->get(route('partners.index'));
        $viewerResp->assertStatus(200);
        $viewerResp->assertDontSee('id="openRegisterPartnerModalBtn"', false);
        $viewerResp->assertDontSee('id="registerPartnerModal"', false);
    }

    public function test_ajax_partner_registration_preserves_numbering_and_no_auto_commission(): void
    {
        $response = $this->actingAs($this->adminUser)->postJson(route('partners.store'), [
            'name' => 'Dr. Modal Test',
            'partner_type_id' => $this->doctorType->id,
            'contact_person' => 'Front Desk',
            'mobile' => '9876512345',
            'email' => 'modaltest@example.com',
            'address' => 'Silchar Main Road',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        $partnerId = $response->json('partner.partner_id');
        $this->assertMatchesRegularExpression('/^RF\/\d{2}\/\d{2}\/\d{3,}$/', $partnerId);

        $partner = ReferralPartner::find($response->json('partner.id'));
        $this->assertNotNull($partner);
        $this->assertFalse($partner->has_commission_configured);
        $this->assertNull($partner->activeIncentiveRule);
    }

    public function test_validation_errors_returned_as_422_json(): void
    {
        $response = $this->actingAs($this->adminUser)->postJson(route('partners.store'), [
            'name' => '',
            'partner_type_id' => '',
            'mobile' => '',
            'email' => 'not-an-email',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'partner_type_id', 'mobile', 'email']);
    }

    public function test_duplicate_detection_warns_same_name_and_allows_shared_contact_details(): void
    {
        // First partner
        $first = $this->actingAs($this->adminUser)->postJson(route('partners.store'), [
            'name' => 'Dr. Shared Clinic',
            'partner_type_id' => $this->doctorType->id,
            'mobile' => '9876501111',
            'email' => 'sharedclinic@example.com',
        ]);
        $first->assertStatus(201);

        // Second distinct partner sharing same clinic mobile & email must succeed without blocking
        $second = $this->actingAs($this->adminUser)->postJson(route('partners.store'), [
            'name' => 'Dr. Second Doctor',
            'partner_type_id' => $this->doctorType->id,
            'mobile' => '9876501111',
            'email' => 'sharedclinic@example.com',
        ]);
        $second->assertStatus(201);

        // Re-submitting same name + type triggers 409 non-blocking warning
        $dupWarn = $this->actingAs($this->adminUser)->postJson(route('partners.store'), [
            'name' => 'dr. shared clinic',
            'partner_type_id' => $this->doctorType->id,
            'mobile' => '9876502222',
        ]);
        $dupWarn->assertStatus(409)
            ->assertJson(['duplicate_warning' => true]);

        // Confirming duplicate proceeds cleanly
        $confirmed = $this->actingAs($this->adminUser)->postJson(route('partners.store'), [
            'name' => 'Dr. Shared Clinic',
            'partner_type_id' => $this->doctorType->id,
            'mobile' => '9876502222',
            'confirm_duplicate' => '1',
        ]);
        $confirmed->assertStatus(201);
    }

    public function test_quick_add_and_permissions(): void
    {
        $this->actingAs($this->viewerUser)->get(route('partners.create'))->assertStatus(403);
        $this->actingAs($this->viewerUser)->postJson(route('partners.store'), [
            'name' => 'Unauthorized Partner',
            'partner_type_id' => $this->doctorType->id,
            'mobile' => '9876509999',
        ])->assertStatus(403);
        $this->actingAs($this->viewerUser)->postJson(route('partners.quick-add'), [
            'name' => 'Unauthorized Quick',
            'partner_type_id' => $this->doctorType->id,
        ])->assertStatus(403);

        $quick = $this->actingAs($this->adminUser)->postJson(route('partners.quick-add'), [
            'name' => 'Quick Clinic Test',
            'partner_type_id' => $this->clinicType->id,
            'mobile' => '9876508888',
        ]);
        $quick->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertSame('Quick Clinic Test', $quick->json('partner.name'));
    }
}
