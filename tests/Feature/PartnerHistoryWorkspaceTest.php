<?php

namespace Tests\Feature;

use App\Models\CollectionCentre;
use App\Models\IncentiveRule;
use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Referral;
use App\Models\ReferralPartner;
use App\Models\ReferralPartnerType;
use App\Models\Role;
use App\Models\Test;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\ReferralSettlementService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PartnerHistoryWorkspaceTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $viewerUser;
    protected User $unauthUser;
    protected ReferralPartnerType $doctorType;
    protected CollectionCentre $centre;
    protected Patient $patient1;
    protected Patient $patient2;
    protected Test $test1;
    protected Test $test2;
    protected Test $test3;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create(['status' => 'active']);
        $adminRole = Role::where('slug', 'admin')->first() ?: Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->viewerUser = User::factory()->create(['status' => 'active']);
        $viewPerm = Permission::firstOrCreate(['slug' => 'referrals.view'], ['name' => 'View Referrals', 'module' => 'referrals']);
        $viewerRole = Role::create(['name' => 'Ref Hist Viewer', 'slug' => 'ref_hist_viewer_' . uniqid()]);
        $viewerRole->permissions()->attach($viewPerm->id);
        $this->viewerUser->roles()->attach($viewerRole->id);

        $this->unauthUser = User::factory()->create(['status' => 'active']);

        $this->doctorType = ReferralPartnerType::firstOrCreate(['name' => 'Doctor'], ['is_active' => true]);
        $this->centre = CollectionCentre::first() ?: CollectionCentre::create(['name' => 'Main Centre', 'is_active' => true]);

        $this->patient1 = Patient::create([
            'patient_id' => 'PID-PH-01',
            'name' => 'Aarav Sharma',
            'gender' => 'male',
            'age' => 34,
            'mobile' => '9876541101',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);

        $this->patient2 = Patient::create([
            'patient_id' => 'PID-PH-02',
            'name' => 'Priya Verma',
            'gender' => 'female',
            'age' => 28,
            'mobile' => '9876541102',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);

        $this->test1 = Test::first();
        $this->test2 = Test::skip(1)->first() ?: $this->test1;
        $this->test3 = Test::skip(2)->first() ?: $this->test1;
    }

    public function test_partner_history_profile_header_5_kpis_and_last_3_days_default(): void
    {
        $tz = PaymentService::getTimezone();
        $now = Carbon::now($tz);

        $partner = ReferralPartner::create([
            'partner_id' => 'DR-PH-100',
            'partner_type_id' => $this->doctorType->id,
            'name' => 'Dr. History Master',
            'contact_person' => 'Mr. Roy',
            'mobile' => '9988776601',
            'email' => 'history@example.com',
            'is_active' => true,
        ]);

        IncentiveRule::create([
            'partner_id' => $partner->id,
            'incentive_type' => 'percentage',
            'incentive_value' => 15,
            'valid_from' => $now->copy()->subDays(30)->toDateString(),
            'is_active' => true,
        ]);

        $oldUtc = $now->copy()->subDays(10)->utc();
        $oldOrder = new LabOrder([
            'order_number' => 'ORD-PH-OLD',
            'patient_id' => $this->patient1->id,
            'referral_partner_id' => $partner->id,
            'collection_centre_id' => $this->centre->id,
            'total_amount' => 1000,
            'net_amount' => 1000,
            'status' => 'pending',
            'created_by' => $this->adminUser->id,
        ]);
        $oldOrder->created_at = $oldUtc;
        $oldOrder->updated_at = $oldUtc;
        $oldOrder->save();

        $oldRef = new Referral([
            'lab_order_id' => $oldOrder->id,
            'partner_id' => $partner->id,
            'commission_amount' => 150,
            'settlement_status' => 'pending',
        ]);
        $oldRef->created_at = $oldUtc;
        $oldRef->updated_at = $oldUtc;
        $oldRef->save();

        // Recent order (today) — ₹2000, ₹300 commission
        $recentOrder = LabOrder::create([
            'order_number' => 'ORD-PH-NEW',
            'patient_id' => $this->patient2->id,
            'referral_partner_id' => $partner->id,
            'collection_centre_id' => $this->centre->id,
            'total_amount' => 2000,
            'net_amount' => 2000,
            'status' => 'pending',
            'created_by' => $this->adminUser->id,
            'created_at' => $now->copy()->utc(),
        ]);
        Referral::create([
            'lab_order_id' => $recentOrder->id,
            'partner_id' => $partner->id,
            'commission_amount' => 300,
            'settlement_status' => 'pending',
            'created_at' => $now->copy()->utc(),
        ]);

        // Settle ₹100 today (FIFO settles oldRef first)
        ReferralSettlementService::settlePartner(
            $partner,
            100,
            'cash',
            'STL-REF-1',
            'Partial opening settlement',
            $this->adminUser->id
        );

        $response = $this->actingAs($this->adminUser)->get(route('partners.history', $partner->id));
        $response->assertStatus(200);
        $response->assertSee('Dr. History Master');
        $response->assertSee('DR-PH-100');
        $response->assertSee('Rate: 15%');
        $response->assertSee('Back to Directory');
        $response->assertSee('Edit Configuration');
        $response->assertSee('Print Statement');
        $response->assertSee('Patients Referred');
        $response->assertSee('Total Test Amount');
        $response->assertSee('Commission Accrued');
        $response->assertSee('Settled Payouts');
        $response->assertSee('Outstanding Due');
        // Default last_3_days shows recent order but not old order
        $response->assertSee('ORD-PH-NEW');
        $response->assertDontSee('ORD-PH-OLD');

        // AJAX check on default last_3_days:
        // Period patients = 1, testAmt = 2000, accrued = 300, settled = 100, cumulative outstanding = (150 + 300) - 100 = 350
        $ajaxResp = $this->actingAs($this->adminUser)->getJson(
            route('partners.history', $partner->id),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $ajaxResp->assertStatus(200);
        $kpis = $ajaxResp->json('kpis');
        $this->assertSame(1, $kpis['patientsReferred']);
        $this->assertEquals(2000.0, $kpis['totalTestAmount']);
        $this->assertEquals(300.0, $kpis['commissionAccrued']);
        $this->assertEquals(100.0, $kpis['settledPayouts']);
        $this->assertEquals(350.0, $kpis['outstandingDue']);
        $this->assertTrue($kpis['showFinancial']);

        // All time shows both orders
        $allTimeResp = $this->actingAs($this->adminUser)->getJson(
            route('partners.history', [$partner->id, 'date_range' => 'all']),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $allTimeResp->assertStatus(200);
        $allKpis = $allTimeResp->json('kpis');
        $this->assertSame(2, $allKpis['patientsReferred']);
        $this->assertEquals(3000.0, $allKpis['totalTestAmount']);
        $this->assertEquals(450.0, $allKpis['commissionAccrued']);
        $this->assertEquals(350.0, $allKpis['outstandingDue']);
    }

    public function test_ajax_search_by_patient_mobile_order_invoice_and_status_filter(): void
    {
        $tz = PaymentService::getTimezone();
        $now = Carbon::now($tz);

        $partner = ReferralPartner::create([
            'partner_id' => 'DR-PH-200',
            'partner_type_id' => $this->doctorType->id,
            'name' => 'Dr. Search Test',
            'mobile' => '9988776602',
            'is_active' => true,
        ]);

        $order1 = LabOrder::create([
            'order_number' => 'ORD-SRCH-1',
            'patient_id' => $this->patient1->id,
            'referral_partner_id' => $partner->id,
            'collection_centre_id' => $this->centre->id,
            'total_amount' => 1000,
            'net_amount' => 1000,
            'status' => 'pending',
            'created_by' => $this->adminUser->id,
            'created_at' => $now->copy()->utc(),
        ]);
        Invoice::create([
            'invoice_number' => 'INV-SRCH-991',
            'lab_order_id' => $order1->id,
            'patient_id' => $this->patient1->id,
            'subtotal' => 1000,
            'net_amount' => 1000,
            'paid_amount' => 1000,
            'balance' => 0,
            'payment_status' => 'paid',
            'created_by' => $this->adminUser->id,
        ]);
        Referral::create([
            'lab_order_id' => $order1->id,
            'partner_id' => $partner->id,
            'commission_amount' => 100,
            'settlement_status' => 'settled',
            'created_at' => $now->copy()->utc(),
        ]);

        $order2 = LabOrder::create([
            'order_number' => 'ORD-SRCH-2',
            'patient_id' => $this->patient2->id,
            'referral_partner_id' => $partner->id,
            'collection_centre_id' => $this->centre->id,
            'total_amount' => 500,
            'net_amount' => 500,
            'status' => 'pending',
            'created_by' => $this->adminUser->id,
            'created_at' => $now->copy()->utc(),
        ]);
        Referral::create([
            'lab_order_id' => $order2->id,
            'partner_id' => $partner->id,
            'commission_amount' => 50,
            'settlement_status' => 'pending',
            'created_at' => $now->copy()->utc(),
        ]);

        // Search by invoice number
        $invResp = $this->actingAs($this->adminUser)->getJson(
            route('partners.history', [$partner->id, 'search' => 'INV-SRCH-991']),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $invResp->assertStatus(200);
        $this->assertSame(1, $invResp->json('totalCount'));
        $this->assertStringContainsString('ORD-SRCH-1', $invResp->json('html'));

        // Search by mobile
        $mobResp = $this->actingAs($this->adminUser)->getJson(
            route('partners.history', [$partner->id, 'search' => '9876541102']),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $mobResp->assertStatus(200);
        $this->assertSame(1, $mobResp->json('totalCount'));
        $this->assertStringContainsString('ORD-SRCH-2', $mobResp->json('html'));

        // Status filter: pending
        $pendingResp = $this->actingAs($this->adminUser)->getJson(
            route('partners.history', [$partner->id, 'status' => 'pending']),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $pendingResp->assertStatus(200);
        $this->assertSame(1, $pendingResp->json('totalCount'));
        $this->assertStringContainsString('ORD-SRCH-2', $pendingResp->json('html'));
    }

    public function test_unconfigured_partner_vs_preserved_historical_commission_and_explicit_zero(): void
    {
        $tz = PaymentService::getTimezone();
        $now = Carbon::now($tz);

        // 1. Unconfigured partner with NO historical commission
        $unconf = ReferralPartner::create([
            'partner_id' => 'DR-PH-301',
            'partner_type_id' => $this->doctorType->id,
            'name' => 'Dr. Unconfigured',
            'mobile' => '9988776603',
            'is_active' => true,
        ]);
        LabOrder::create([
            'order_number' => 'ORD-UNCONF-1',
            'patient_id' => $this->patient1->id,
            'referral_partner_id' => $unconf->id,
            'collection_centre_id' => $this->centre->id,
            'total_amount' => 800,
            'net_amount' => 800,
            'status' => 'pending',
            'created_by' => $this->adminUser->id,
            'created_at' => $now->copy()->utc(),
        ]);

        $r1 = $this->actingAs($this->adminUser)->getJson(
            route('partners.history', $unconf->id),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $r1->assertStatus(200);
        $this->assertFalse($r1->json('kpis.showFinancial'));
        $this->assertEquals(800.0, $r1->json('kpis.totalTestAmount'));

        // 2. Unconfigured currently, but HAS historical commission liability
        $histPartner = ReferralPartner::create([
            'partner_id' => 'DR-PH-302',
            'partner_type_id' => $this->doctorType->id,
            'name' => 'Dr. Historical Liability',
            'mobile' => '9988776604',
            'is_active' => true,
        ]);
        $histOrder = LabOrder::create([
            'order_number' => 'ORD-HIST-1',
            'patient_id' => $this->patient1->id,
            'referral_partner_id' => $histPartner->id,
            'collection_centre_id' => $this->centre->id,
            'total_amount' => 1000,
            'net_amount' => 1000,
            'status' => 'pending',
            'created_by' => $this->adminUser->id,
            'created_at' => $now->copy()->utc(),
        ]);
        Referral::create([
            'lab_order_id' => $histOrder->id,
            'partner_id' => $histPartner->id,
            'commission_amount' => 250,
            'settlement_status' => 'pending',
            'created_at' => $now->copy()->utc(),
        ]);

        $r2 = $this->actingAs($this->adminUser)->getJson(
            route('partners.history', $histPartner->id),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $r2->assertStatus(200);
        $this->assertTrue($r2->json('kpis.showFinancial'));
        $this->assertEquals(250.0, $r2->json('kpis.outstandingDue'));

        // 3. Explicit 0% commission rule
        $zeroPartner = ReferralPartner::create([
            'partner_id' => 'DR-PH-303',
            'partner_type_id' => $this->doctorType->id,
            'name' => 'Dr. Explicit Zero',
            'mobile' => '9988776605',
            'is_active' => true,
        ]);
        IncentiveRule::create([
            'partner_id' => $zeroPartner->id,
            'incentive_type' => 'percentage',
            'incentive_value' => 0,
            'valid_from' => $now->toDateString(),
            'is_active' => true,
        ]);
        $r3 = $this->actingAs($this->adminUser)->get(route('partners.history', $zeroPartner->id));
        $r3->assertStatus(200);
        $r3->assertSee('Rate: 0%');
    }

    public function test_multiple_tests_display_and_lazy_tabs_settlements_and_commissions(): void
    {
        $tz = PaymentService::getTimezone();
        $now = Carbon::now($tz);

        $partner = ReferralPartner::create([
            'partner_id' => 'DR-PH-400',
            'partner_type_id' => $this->doctorType->id,
            'name' => 'Dr. Multi Test',
            'mobile' => '9988776606',
            'is_active' => true,
        ]);

        IncentiveRule::create([
            'partner_id' => $partner->id,
            'incentive_type' => 'percentage',
            'incentive_value' => 10,
            'valid_from' => $now->copy()->subDays(60)->toDateString(),
            'valid_to' => $now->copy()->subDays(10)->toDateString(),
            'is_active' => false,
        ]);
        IncentiveRule::create([
            'partner_id' => $partner->id,
            'incentive_type' => 'percentage',
            'incentive_value' => 12,
            'valid_from' => $now->copy()->subDays(9)->toDateString(),
            'is_active' => true,
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-MULTI-1',
            'patient_id' => $this->patient1->id,
            'referral_partner_id' => $partner->id,
            'collection_centre_id' => $this->centre->id,
            'total_amount' => 2000,
            'net_amount' => 2000,
            'status' => 'pending',
            'created_by' => $this->adminUser->id,
            'created_at' => $now->copy()->utc(),
        ]);

        foreach ([$this->test1, $this->test2, $this->test3] as $t) {
            OrderTest::create([
                'lab_order_id' => $order->id,
                'test_id' => $t->id,
                'price' => $t->base_price ?? 500,
                'status' => 'pending',
            ]);
        }

        Referral::create([
            'lab_order_id' => $order->id,
            'partner_id' => $partner->id,
            'commission_amount' => 240,
            'settlement_status' => 'pending',
            'created_at' => $now->copy()->utc(),
        ]);

        ReferralSettlementService::settlePartner(
            $partner,
            120,
            'bank_transfer',
            'NEFT-909',
            'Partial payout',
            $this->adminUser->id
        );

        $page = $this->actingAs($this->adminUser)->get(route('partners.history', $partner->id));
        $page->assertStatus(200);
        $page->assertSee('+2 more');

        $settlementsTab = $this->actingAs($this->adminUser)->get(route('partners.history.settlements', $partner->id));
        $settlementsTab->assertStatus(200);
        $settlementsTab->assertSee('NEFT-909');
        $settlementsTab->assertSee('120.00');

        $commissionsTab = $this->actingAs($this->adminUser)->get(route('partners.history.commissions', $partner->id));
        $commissionsTab->assertStatus(200);
        $commissionsTab->assertSee('10%');
        $commissionsTab->assertSee('12%');
        $commissionsTab->assertSee('Historical');
        $commissionsTab->assertSee('Active');
    }

    public function test_statement_pdf_exports_and_permissions(): void
    {
        $partner = ReferralPartner::create([
            'partner_id' => 'DR-PH-500',
            'partner_type_id' => $this->doctorType->id,
            'name' => 'Dr. Export Auth',
            'mobile' => '9988776607',
            'is_active' => true,
        ]);

        // Unauth user gets 403
        $this->actingAs($this->unauthUser)->get(route('partners.history', $partner->id))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('partners.history.settlements', $partner->id))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('partners.history.commissions', $partner->id))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('partners.history.export.pdf', $partner->id))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('partners.history.export.excel', $partner->id))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('partners.statement', $partner->id))->assertStatus(403);

        // Viewer user can view history (without Edit Configuration button) and export/statement
        $viewerPage = $this->actingAs($this->viewerUser)->get(route('partners.history', $partner->id));
        $viewerPage->assertStatus(200);
        $viewerPage->assertDontSee('Edit Configuration');

        $stmt = $this->actingAs($this->viewerUser)->get(route('partners.statement', [$partner->id, 'date_range' => 'last_3_days']));
        $stmt->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $stmt->headers->get('content-type'));

        $pdf = $this->actingAs($this->viewerUser)->get(route('partners.history.export.pdf', [$partner->id, 'date_range' => 'last_3_days']));
        $pdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('content-type'));

        $excel = $this->actingAs($this->viewerUser)->get(route('partners.history.export.excel', [$partner->id, 'date_range' => 'last_3_days']));
        $excel->assertStatus(200);
    }
}
