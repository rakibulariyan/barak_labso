<?php

namespace Tests\Feature;

use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\Referral;
use App\Models\ReferralPartner;
use App\Models\ReferralPartnerType;
use App\Models\ReferralSettlement;
use App\Models\User;
use App\Services\ReferralSettlementService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use InvalidArgumentException;
use Tests\TestCase;

class ReferralSettlementLedgerTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected ReferralPartner $partner;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::first() ?: User::factory()->create();

        $partnerType = ReferralPartnerType::first() ?: ReferralPartnerType::create(['name' => 'Doctor']);
        
        $this->partner = ReferralPartner::create([
            'partner_id' => 'TEST-REF-' . uniqid(),
            'partner_type_id' => $partnerType->id,
            'name' => 'Dr. Test Partner',
            'mobile' => '9876543210',
            'is_active' => true,
        ]);

        $this->patient = Patient::first() ?: Patient::create([
            'patient_id' => 'PAT-TEST-' . uniqid(),
            'name' => 'Test Patient',
            'gender' => 'male',
            'registered_by' => $this->adminUser->id,
        ]);
    }

    protected function createOrderWithReferral(float $commissionAmount): Referral
    {
        $order = LabOrder::create([
            'order_number' => 'ORD-TEST-' . uniqid(),
            'patient_id' => $this->patient->id,
            'referral_partner_id' => $this->partner->id,
            'status' => 'pending',
            'total_amount' => $commissionAmount * 5,
            'discount_amount' => 0,
            'net_amount' => $commissionAmount * 5,
            'created_by' => $this->adminUser->id,
        ]);

        return Referral::create([
            'lab_order_id' => $order->id,
            'partner_id' => $this->partner->id,
            'commission_amount' => $commissionAmount,
            'settlement_status' => 'pending',
        ]);
    }

    public function test_single_full_settlement_and_invariants()
    {
        $ref = $this->createOrderWithReferral(1000.00);

        $this->assertEquals(1000.00, $this->partner->total_outstanding_due);

        $settlement = ReferralSettlementService::settlePartner(
            $this->partner,
            1000.00,
            'cash',
            'TXN-FULL-01',
            'Full payout',
            $this->adminUser->id
        );

        $this->assertEquals('posted', $settlement->status);
        $this->assertNotNull($settlement->settlement_number);
        $this->assertEquals(1, $settlement->items()->count());
        $this->assertEquals(1000.00, (float) $settlement->items()->first()->allocated_amount);

        // Invariant: Settlement amount equals sum of allocated items
        $this->assertEquals(1000.00, (float) $settlement->items()->sum('allocated_amount'));

        $ref->refresh();
        $this->assertEquals('settled', $ref->settlement_status);
        $this->assertEquals(1000.00, $ref->settled_amount);
        $this->assertEquals(0.00, $ref->remaining_amount);

        $this->partner->refresh();
        $this->assertEquals(0.00, $this->partner->total_outstanding_due);
        $this->assertEquals(1000.00, $this->partner->total_settled_commission);
    }

    public function test_partial_settlement_preserves_remaining_balance()
    {
        $ref = $this->createOrderWithReferral(1000.00);

        // Partial settlement of ₹400
        $settlement = ReferralSettlementService::settlePartner(
            $this->partner,
            400.00,
            'bank_transfer',
            'TXN-PARTIAL-01',
            'Partial payout',
            $this->adminUser->id
        );

        $ref->refresh();
        $this->assertEquals('partially_settled', $ref->settlement_status);
        $this->assertEquals(400.00, $ref->settled_amount);
        $this->assertEquals(600.00, $ref->remaining_amount);

        // Original commission amount is immutable
        $this->assertEquals(1000.00, (float) $ref->commission_amount);

        $this->partner->refresh();
        $this->assertEquals(600.00, $this->partner->total_outstanding_due);
        $this->assertEquals(400.00, $this->partner->total_settled_commission);
    }

    public function test_fifo_multi_order_settlement_and_subsequent_settlement()
    {
        $ref1 = $this->createOrderWithReferral(2000.00);
        $ref2 = $this->createOrderWithReferral(3000.00);

        $this->partner->refresh();
        $this->assertEquals(5000.00, $this->partner->total_outstanding_due);

        // First payout: ₹3,500 (covers Ref1 ₹2,000 and Ref2 ₹1,500)
        $settle1 = ReferralSettlementService::settlePartner(
            $this->partner,
            3500.00,
            'UPI',
            'UPI-001',
            'Payout 1',
            $this->adminUser->id
        );

        $ref1->refresh();
        $ref2->refresh();

        $this->assertEquals('settled', $ref1->settlement_status);
        $this->assertEquals(2000.00, $ref1->settled_amount);
        $this->assertEquals(0.00, $ref1->remaining_amount);

        $this->assertEquals('partially_settled', $ref2->settlement_status);
        $this->assertEquals(1500.00, $ref2->settled_amount);
        $this->assertEquals(1500.00, $ref2->remaining_amount);

        $this->partner->refresh();
        $this->assertEquals(1500.00, $this->partner->total_outstanding_due);

        // Second payout: ₹1,500 (settles remaining balance on Ref2)
        $settle2 = ReferralSettlementService::settlePartner(
            $this->partner,
            1500.00,
            'cash',
            'CASH-002',
            'Payout 2',
            $this->adminUser->id
        );

        $ref2->refresh();
        $this->assertEquals('settled', $ref2->settlement_status);
        $this->assertEquals(3000.00, $ref2->settled_amount);
        $this->assertEquals(0.00, $ref2->remaining_amount);

        $this->partner->refresh();
        $this->assertEquals(0.00, $this->partner->total_outstanding_due);
        $this->assertEquals(5000.00, $this->partner->total_settled_commission);
    }

    public function test_overpayment_protection_blocks_transaction()
    {
        $this->createOrderWithReferral(500.00);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot exceed total outstanding payable commission');

        ReferralSettlementService::settlePartner(
            $this->partner,
            700.00,
            'cash',
            null,
            null,
            $this->adminUser->id
        );
    }

    public function test_zero_or_negative_amount_throws_exception()
    {
        $this->createOrderWithReferral(500.00);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('greater than zero');

        ReferralSettlementService::settlePartner(
            $this->partner,
            0.00,
            'cash',
            null,
            null,
            $this->adminUser->id
        );
    }

    public function test_void_settlement_reverses_allocations_non_destructively()
    {
        $ref = $this->createOrderWithReferral(1000.00);

        $settlement = ReferralSettlementService::settlePartner(
            $this->partner,
            600.00,
            'cash',
            'TXN-VOID-TEST',
            'To be voided',
            $this->adminUser->id
        );

        $ref->refresh();
        $this->assertEquals('partially_settled', $ref->settlement_status);
        $this->assertEquals(600.00, $ref->settled_amount);

        // Void the settlement
        ReferralSettlementService::voidSettlement($settlement, 'Duplicate entry error', $this->adminUser->id);

        $settlement->refresh();
        $this->assertEquals('voided', $settlement->status);
        $this->assertEquals($this->adminUser->id, $settlement->voided_by);
        $this->assertEquals('Duplicate entry error', $settlement->void_reason);

        // Allocation item remains for auditing
        $this->assertEquals(1, $settlement->items()->count());

        // Referral balance is fully restored to pending with 0 active settled amount
        $ref->refresh();
        $this->assertEquals('pending', $ref->settlement_status);
        $this->assertEquals(0.00, $ref->settled_amount);
        $this->assertEquals(1000.00, $ref->remaining_amount);

        $this->partner->refresh();
        $this->assertEquals(1000.00, $this->partner->total_outstanding_due);
        $this->assertEquals(0.00, $this->partner->total_settled_commission);
    }

    public function test_audit_partner_ledger_integrity_reconciles_accurately()
    {
        $this->createOrderWithReferral(1500.00);
        $this->createOrderWithReferral(2500.00);

        ReferralSettlementService::settlePartner(
            $this->partner,
            1800.00,
            'bank_transfer',
            'TXN-AUDIT-01',
            'Audit test payout',
            $this->adminUser->id
        );

        $audit = ReferralSettlementService::auditPartnerLedger($this->partner);

        $this->assertTrue($audit['isReconciled']);
        $this->assertEquals(4000.00, $audit['totalAccrued']);
        $this->assertEquals(1800.00, $audit['totalSettled']);
        $this->assertEquals(1800.00, $audit['totalAllocatedOnItems']);
        $this->assertEquals(2200.00, $audit['outstandingDue']);
    }
}
