<?php

namespace Tests\Feature;

use App\Models\CollectionCentre;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Referral;
use App\Models\ReferralPartner;
use App\Models\ReferralPartnerType;
use App\Models\Role;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\ReferralSettlementService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SettlementsDashboardTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $viewerUser;
    protected User $unauthUser;
    protected ReferralPartnerType $doctorType;
    protected CollectionCentre $centre;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create(['status' => 'active']);
        $adminRole = Role::where('slug', 'admin')->first() ?: Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->viewerUser = User::factory()->create(['status' => 'active']);
        $viewPerm = Permission::firstOrCreate(['slug' => 'referrals.view'], ['name' => 'View Referrals', 'module' => 'referrals']);
        $viewerRole = Role::create(['name' => 'Stl Viewer', 'slug' => 'stl_viewer_' . uniqid()]);
        $viewerRole->permissions()->attach($viewPerm->id);
        $this->viewerUser->roles()->attach($viewerRole->id);

        $this->unauthUser = User::factory()->create(['status' => 'active']);

        $this->doctorType = ReferralPartnerType::firstOrCreate(['name' => 'Doctor'], ['is_active' => true]);
        $this->centre = CollectionCentre::first() ?: CollectionCentre::create(['name' => 'Main Centre', 'is_active' => true]);

        $this->patient = Patient::create([
            'patient_id' => 'PID-STL-01',
            'name' => 'Suresh Das',
            'gender' => 'male',
            'mobile' => '9876548801',
            'registered_by' => $this->adminUser->id,
            'is_active' => true,
        ]);
    }

    public function test_settlements_dashboard_4_kpis_last_3_days_default_and_opening_dues(): void
    {
        $tz = PaymentService::getTimezone();
        $now = Carbon::now($tz);

        $partner = ReferralPartner::create([
            'partner_id' => 'DR-STL-100',
            'partner_type_id' => $this->doctorType->id,
            'name' => 'Dr. Settlement Opening',
            'mobile' => '9988775501',
            'is_active' => true,
        ]);

        // Opening liability from 10 days ago (₹500)
        $oldUtc = $now->copy()->subDays(10)->utc();
        $oldOrder = new LabOrder([
            'order_number' => 'ORD-STL-OLD',
            'patient_id' => $this->patient->id,
            'referral_partner_id' => $partner->id,
            'collection_centre_id' => $this->centre->id,
            'total_amount' => 5000,
            'net_amount' => 5000,
            'status' => 'pending',
            'created_by' => $this->adminUser->id,
        ]);
        $oldOrder->created_at = $oldUtc;
        $oldOrder->updated_at = $oldUtc;
        $oldOrder->save();

        $oldRef = new Referral([
            'lab_order_id' => $oldOrder->id,
            'partner_id' => $partner->id,
            'commission_amount' => 500,
            'settlement_status' => 'pending',
        ]);
        $oldRef->created_at = $oldUtc;
        $oldRef->updated_at = $oldUtc;
        $oldRef->save();

        // Settle ₹200 today
        ReferralSettlementService::settlePartner(
            $partner,
            200,
            'cash',
            null,
            'Opening partial payout',
            $this->adminUser->id
        );

        $page = $this->actingAs($this->adminUser)->get(route('settlements.index'));
        $page->assertStatus(200);
        $page->assertSee('Referral Settlements');
        $page->assertSee('Total Settled');
        $page->assertSee('Outstanding Commission');
        $page->assertSee('Settlement Transactions');
        $page->assertSee('Partners With Dues');
        $page->assertSee('id="openRecordPayoutModalBtn"', false);
        $page->assertSee('Dr. Settlement Opening');

        $ajax = $this->actingAs($this->adminUser)->getJson(
            route('settlements.index', ['partner_id' => $partner->id]),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $ajax->assertStatus(200);
        $kpis = $ajax->json('kpis');
        $this->assertEquals(200.0, $kpis['totalSettled']);
        $this->assertEquals(300.0, $kpis['outstandingCommission']);
        $this->assertSame(1, $kpis['settlementTransactions']);
        $this->assertSame(1, $kpis['partnersWithDues']);
    }

    public function test_ajax_partner_search_summary_fifo_preview_and_filters(): void
    {
        $tz = PaymentService::getTimezone();
        $now = Carbon::now($tz);

        $partner = ReferralPartner::create([
            'partner_id' => 'DR-STL-200',
            'partner_type_id' => $this->doctorType->id,
            'name' => 'Dr. FIFO Preview',
            'mobile' => '9988775502',
            'is_active' => true,
        ]);

        $order1 = LabOrder::create([
            'order_number' => 'ORD-FIFO-1',
            'patient_id' => $this->patient->id,
            'referral_partner_id' => $partner->id,
            'collection_centre_id' => $this->centre->id,
            'total_amount' => 1000,
            'net_amount' => 1000,
            'status' => 'pending',
            'created_by' => $this->adminUser->id,
        ]);
        Referral::create([
            'lab_order_id' => $order1->id,
            'partner_id' => $partner->id,
            'commission_amount' => 100,
            'settlement_status' => 'pending',
        ]);

        $order2 = LabOrder::create([
            'order_number' => 'ORD-FIFO-2',
            'patient_id' => $this->patient->id,
            'referral_partner_id' => $partner->id,
            'collection_centre_id' => $this->centre->id,
            'total_amount' => 2000,
            'net_amount' => 2000,
            'status' => 'pending',
            'created_by' => $this->adminUser->id,
        ]);
        Referral::create([
            'lab_order_id' => $order2->id,
            'partner_id' => $partner->id,
            'commission_amount' => 200,
            'settlement_status' => 'pending',
        ]);

        $search = $this->actingAs($this->adminUser)->getJson(route('settlements.partners.search', ['q' => 'FIFO Preview']));
        $search->assertStatus(200);
        $this->assertGreaterThanOrEqual(1, count($search->json('results')));

        $summary = $this->actingAs($this->adminUser)->getJson(route('settlements.partners.summary', $partner->id));
        $summary->assertStatus(200);
        $this->assertEquals(300.0, $summary->json('accrued_commission'));
        $this->assertEquals(300.0, $summary->json('outstanding_due'));

        $preview = $this->actingAs($this->adminUser)->postJson(route('settlements.partners.preview-fifo', $partner->id), [
            'amount' => 150,
        ]);
        $preview->assertStatus(200);
        $this->assertFalse($preview->json('exceeds_due'));
        $this->assertEquals(150.0, $preview->json('remaining_after_payout'));
        $allocs = $preview->json('allocations');
        $this->assertCount(2, $allocs);
        $this->assertEquals(100.0, $allocs[0]['allocated_amount']);
        $this->assertEquals(50.0, $allocs[1]['allocated_amount']);
    }

    public function test_ajax_settlement_store_validation_overpayment_idempotency_and_void(): void
    {
        $partner = ReferralPartner::create([
            'partner_id' => 'DR-STL-300',
            'partner_type_id' => $this->doctorType->id,
            'name' => 'Dr. Store Void',
            'mobile' => '9988775503',
            'is_active' => true,
        ]);

        $order = LabOrder::create([
            'order_number' => 'ORD-SV-1',
            'patient_id' => $this->patient->id,
            'referral_partner_id' => $partner->id,
            'collection_centre_id' => $this->centre->id,
            'total_amount' => 1000,
            'net_amount' => 1000,
            'status' => 'pending',
            'created_by' => $this->adminUser->id,
        ]);
        Referral::create([
            'lab_order_id' => $order->id,
            'partner_id' => $partner->id,
            'commission_amount' => 250,
            'settlement_status' => 'pending',
        ]);

        // Missing reference for bank_transfer returns 422
        $missingRef = $this->actingAs($this->adminUser)->postJson(route('settlements.store'), [
            'partner_id' => $partner->id,
            'amount' => 100,
            'payment_method' => 'bank_transfer',
        ]);
        $missingRef->assertStatus(422)->assertJsonValidationErrors(['reference_number']);

        // Overpayment returns 422
        $overpay = $this->actingAs($this->adminUser)->postJson(route('settlements.store'), [
            'partner_id' => $partner->id,
            'amount' => 500,
            'payment_method' => 'cash',
        ]);
        $overpay->assertStatus(422);

        // Valid payout with idempotency key returns 201
        $idemKey = 'idem-test-' . uniqid();
        $valid = $this->actingAs($this->adminUser)->postJson(route('settlements.store'), [
            'partner_id' => $partner->id,
            'amount' => 150,
            'payment_method' => 'UPI',
            'reference_number' => 'UPI-777888',
            'idempotency_key' => $idemKey,
        ]);
        $valid->assertStatus(201)->assertJson(['success' => true]);
        $settlementId = $valid->json('settlement.id');

        // Re-submitting same idempotency key returns 409
        $dup = $this->actingAs($this->adminUser)->postJson(route('settlements.store'), [
            'partner_id' => $partner->id,
            'amount' => 50,
            'payment_method' => 'cash',
            'idempotency_key' => $idemKey,
        ]);
        $dup->assertStatus(409);

        // Void settlement restores balance
        $voidResp = $this->actingAs($this->adminUser)->postJson(route('settlements.void', $settlementId), [
            'void_reason' => 'Test reversal',
        ]);
        $voidResp->assertStatus(200)->assertJson(['success' => true]);
        $this->assertEquals(250.0, (float) $partner->fresh()->total_outstanding_due);
    }

    public function test_settlement_details_voucher_pdf_exports_and_permissions(): void
    {
        $partner = ReferralPartner::create([
            'partner_id' => 'DR-STL-400',
            'partner_type_id' => $this->doctorType->id,
            'name' => 'Dr. Export Voucher',
            'mobile' => '9988775504',
            'is_active' => true,
        ]);
        $order = LabOrder::create([
            'order_number' => 'ORD-EV-1',
            'patient_id' => $this->patient->id,
            'referral_partner_id' => $partner->id,
            'collection_centre_id' => $this->centre->id,
            'total_amount' => 1000,
            'net_amount' => 1000,
            'status' => 'pending',
            'created_by' => $this->adminUser->id,
        ]);
        Referral::create([
            'lab_order_id' => $order->id,
            'partner_id' => $partner->id,
            'commission_amount' => 100,
            'settlement_status' => 'pending',
        ]);
        $settlement = ReferralSettlementService::settlePartner(
            $partner,
            100,
            'cash',
            null,
            'Full payout',
            $this->adminUser->id
        );

        // Unauth user gets 403
        $this->actingAs($this->unauthUser)->get(route('settlements.index'))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('settlements.details', $settlement->id))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('settlements.voucher', $settlement->id))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('settlements.export.pdf'))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('settlements.export.excel'))->assertStatus(403);

        // Viewer cannot manage
        $viewerPage = $this->actingAs($this->viewerUser)->get(route('settlements.index'));
        $viewerPage->assertStatus(200);
        $viewerPage->assertDontSee('id="openRecordPayoutModalBtn"', false);
        $this->actingAs($this->viewerUser)->postJson(route('settlements.store'), [
            'partner_id' => $partner->id,
            'amount' => 10,
            'payment_method' => 'cash',
        ])->assertStatus(403);

        // Viewer can view details, voucher PDF, and exports
        $details = $this->actingAs($this->viewerUser)->getJson(route('settlements.details', $settlement->id));
        $details->assertStatus(200);
        $this->assertCount(1, $details->json('items'));

        $voucher = $this->actingAs($this->viewerUser)->get(route('settlements.voucher', $settlement->id));
        $voucher->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $voucher->headers->get('content-type'));

        $pdf = $this->actingAs($this->viewerUser)->get(route('settlements.export.pdf', ['date_range' => 'last_3_days']));
        $pdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('content-type'));

        $excel = $this->actingAs($this->viewerUser)->get(route('settlements.export.excel', ['date_range' => 'last_3_days']));
        $excel->assertStatus(200);
    }
}
