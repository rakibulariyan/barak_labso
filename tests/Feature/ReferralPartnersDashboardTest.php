<?php

namespace Tests\Feature;

use App\Models\CollectionCentre;
use App\Models\IncentiveRule;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Referral;
use App\Models\ReferralPartner;
use App\Models\ReferralPartnerType;
use App\Models\ReferralSettlement;
use App\Models\Role;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\ReferralSettlementService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ReferralPartnersDashboardTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $viewerUser;
    protected User $unauthUser;
    protected ReferralPartnerType $doctorType;
    protected ReferralPartnerType $hospitalType;
    protected CollectionCentre $centre;
    protected Patient $patient1;
    protected Patient $patient2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create(['status' => 'active']);
        $adminRole = Role::where('slug', 'admin')->first() ?: Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->viewerUser = User::factory()->create(['status' => 'active']);
        $viewPerm = Permission::firstOrCreate(['slug' => 'referrals.view'], ['name' => 'View Referrals', 'module' => 'referrals']);
        $viewerRole = Role::create(['name' => 'Referral Viewer', 'slug' => 'ref_viewer_' . uniqid()]);
        $viewerRole->permissions()->attach($viewPerm->id);
        $this->viewerUser->roles()->attach($viewerRole->id);

        $this->unauthUser = User::factory()->create(['status' => 'active']);

        $this->doctorType = ReferralPartnerType::firstOrCreate(['name' => 'Doctor'], ['is_active' => true]);
        $this->hospitalType = ReferralPartnerType::firstOrCreate(['name' => 'Hospital'], ['is_active' => true]);
        $this->centre = CollectionCentre::first() ?: CollectionCentre::create(['name' => 'Main Centre', 'is_active' => true]);

        $this->patient1 = Patient::create([
            'patient_id' => 'PID-RP-01',
            'name' => 'Patient One',
            'gender' => 'male',
            'mobile' => '9876543001',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);

        $this->patient2 = Patient::create([
            'patient_id' => 'PID-RP-02',
            'name' => 'Patient Two',
            'gender' => 'female',
            'mobile' => '9876543002',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);
    }

    public function test_kpis_cumulative_outstanding_and_unconfigured_partner_display(): void
    {
        $tz = PaymentService::getTimezone();
        $now = Carbon::now($tz);

        // Partner A: Configured 10% commission, has ₹500 opening balance 10 days ago, ₹200 accrued today, ₹400 settled today -> Outstanding = 300
        $partnerA = ReferralPartner::create([
            'partner_id' => 'RP-DASH-A',
            'partner_type_id' => $this->doctorType->id,
            'name' => 'Dr. A. Bhattacharjee',
            'contact_person' => 'Anirban',
            'mobile' => '9876500111',
            'email' => 'dr.a@example.com',
            'is_active' => true,
        ]);
        IncentiveRule::create([
            'partner_id' => $partnerA->id,
            'incentive_type' => 'percentage',
            'incentive_value' => 10,
            'valid_from' => $now->copy()->subDays(30)->toDateString(),
            'is_active' => true,
        ]);

        // Opening order 10 days ago (₹5000 -> ₹500 comm)
        $oldUtc = $now->copy()->subDays(10)->utc();
        $oOld = new LabOrder([
            'order_number' => 'ORD-RP-OLD',
            'patient_id' => $this->patient1->id,
            'referral_partner_id' => $partnerA->id,
            'collection_centre_id' => $this->centre->id,
            'registered_at' => $oldUtc,
            'status' => 'pending',
            'total_amount' => 5000,
            'discount_amount' => 0,
            'discount_type' => 'flat',
            'net_amount' => 5000,
            'created_by' => $this->adminUser->id,
        ]);
        $oOld->created_at = $oldUtc;
        $oOld->updated_at = $oldUtc;
        $oOld->save();

        $rOld = new Referral([
            'lab_order_id' => $oOld->id,
            'partner_id' => $partnerA->id,
            'commission_amount' => 500.00,
            'settlement_status' => 'pending',
        ]);
        $rOld->created_at = $oldUtc;
        $rOld->updated_at = $oldUtc;
        $rOld->save();

        // Today's order for Partner A (₹2000 -> ₹200 comm)
        $oToday = LabOrder::create([
            'order_number' => 'ORD-RP-TODAY',
            'patient_id' => $this->patient2->id,
            'referral_partner_id' => $partnerA->id,
            'collection_centre_id' => $this->centre->id,
            'registered_at' => now(),
            'status' => 'pending',
            'total_amount' => 2000,
            'discount_amount' => 0,
            'discount_type' => 'flat',
            'net_amount' => 2000,
            'created_by' => $this->adminUser->id,
        ]);
        Referral::create([
            'lab_order_id' => $oToday->id,
            'partner_id' => $partnerA->id,
            'commission_amount' => 200.00,
            'settlement_status' => 'pending',
        ]);

        // Settle ₹400 today
        ReferralSettlementService::settlePartner($partnerA, 400.00, 'cash', 'SET-RP-1', null, $this->adminUser->id);

        // Partner B: Hospital without commission configured, referred 1 patient today (₹1000)
        $partnerB = ReferralPartner::create([
            'partner_id' => 'RP-DASH-B',
            'partner_type_id' => $this->hospitalType->id,
            'name' => 'Barak Valley Hospital',
            'mobile' => '9876500222',
            'is_active' => true,
        ]);
        LabOrder::create([
            'order_number' => 'ORD-RP-HOSP',
            'patient_id' => $this->patient1->id,
            'referral_partner_id' => $partnerB->id,
            'collection_centre_id' => $this->centre->id,
            'registered_at' => now(),
            'status' => 'pending',
            'total_amount' => 1000,
            'discount_amount' => 0,
            'discount_type' => 'flat',
            'net_amount' => 1000,
            'created_by' => $this->adminUser->id,
        ]);

        // Page load checks
        $page = $this->actingAs($this->adminUser)->get(route('partners.index'));
        $page->assertOk();
        $page->assertSee('Referral Partners');
        $page->assertSee('Register Partner');
        $page->assertSee('<option value="last_3_days" selected>', false);
        $page->assertSee('Dr. A. Bhattacharjee');
        $page->assertSee('Barak Valley Hospital');
        $page->assertSee('Not Configured');

        // AJAX Last 3 Days KPIs:
        // Referring Partners = 2, Patients Referred = 2 (patient1 & patient2), Test Amt = 3000 (2000 + 1000)
        // Period Accrued = 200, Period Settled = 400, Cumulative Outstanding = (500 + 200) - 400 = 300!
        $ajax = $this->actingAs($this->adminUser)->getJson(route('partners.index', ['ajax' => 1]));
        $ajax->assertOk();
        $ajax->assertJsonPath('kpis.referringPartners', 2);
        $ajax->assertJsonPath('kpis.patientsReferred', 2);
        $ajax->assertJsonPath('kpis.totalTestAmountFormatted', '3,000.00');
        $ajax->assertJsonPath('kpis.commissionAccruedFormatted', '200.00');
        $ajax->assertJsonPath('kpis.settledPayoutsFormatted', '400.00');
        $ajax->assertJsonPath('kpis.outstandingCommissionFormatted', '300.00');

        // Commission filter: unconfigured shows only Partner B
        $unconf = $this->actingAs($this->adminUser)->getJson(route('partners.index', [
            'ajax' => 1,
            'commission_status' => 'unconfigured',
        ]));
        $unconf->assertOk();
        $unconf->assertJsonPath('totalCount', 1);
        $this->assertStringContainsString('Barak Valley Hospital', $unconf->json('html'));
        $this->assertStringNotContainsString('Dr. A. Bhattacharjee', $unconf->json('html'));
    }

    public function test_toggle_status_history_statement_exports_and_permissions(): void
    {
        $partner = ReferralPartner::create([
            'partner_id' => 'RP-ACT-01',
            'partner_type_id' => $this->doctorType->id,
            'name' => 'Dr. Toggle Test',
            'mobile' => '9876500333',
            'is_active' => true,
        ]);

        // Toggle active -> inactive
        $toggleResp = $this->actingAs($this->adminUser)->postJson(route('partners.toggle-status', $partner->id));
        $toggleResp->assertOk();
        $this->assertFalse($partner->fresh()->is_active);

        // History & Statement PDF
        $this->actingAs($this->viewerUser)->get(route('partners.history', $partner->id))->assertOk();
        $stmtResp = $this->actingAs($this->viewerUser)->get(route('partners.statement', $partner->id));
        $stmtResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $stmtResp->headers->get('content-type'));

        // Exports
        $pdfResp = $this->actingAs($this->viewerUser)->get(route('partners.export.pdf', ['date_range' => 'all']));
        $pdfResp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('content-type'));

        $excelResp = $this->actingAs($this->viewerUser)->get(route('partners.export.excel', ['date_range' => 'all']));
        $excelResp->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $excelResp->headers->get('content-type'));

        // Viewer cannot toggle or delete; unauthorized cannot view
        $this->actingAs($this->viewerUser)->postJson(route('partners.toggle-status', $partner->id))->assertForbidden();
        $this->actingAs($this->unauthUser)->get(route('partners.index'))->assertForbidden();
        $this->actingAs($this->unauthUser)->get(route('partners.export.pdf'))->assertForbidden();
    }
}
