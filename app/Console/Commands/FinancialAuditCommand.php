<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Referral;
use App\Models\ReferralPartner;
use App\Models\ReferralSettlement;
use App\Models\Refund;
use App\Services\ReferralSettlementService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FinancialAuditCommand extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'finance:audit {--json : Output report as JSON}';

    /**
     * The console command description.
     */
    protected $description = 'Read-only financial reconciliation audit to detect balance, status, overpayment, refund, and referral discrepancies without modifying any records.';

    public function handle(): int
    {
        $discrepancies = [];

        // 1. Invoice balance, status, overpayment, negative due, and refund-exceeding-payment checks
        Invoice::with(['completedPayments', 'refunds', 'labOrder'])->chunkById(200, function ($invoices) use (&$discrepancies) {
            foreach ($invoices as $inv) {
                $completedPaid = round((float) $inv->completedPayments->sum('amount'), 2);
                $totalRefunded = round((float) $inv->refunds->sum('amount'), 2);
                $expectedNetPaid = max(0.0, round($completedPaid - $totalRefunded, 2));
                $total = max(0.0, round((float) $inv->total, 2));
                $expectedDue = max(0.0, round($total - $expectedNetPaid, 2));

                $expectedStatus = 'pending';
                if ($expectedDue <= 0.0 && ($expectedNetPaid > 0.0 || $total <= 0.0)) {
                    $expectedStatus = 'paid';
                } elseif ($expectedNetPaid > 0.0) {
                    $expectedStatus = 'partial';
                }

                if (abs((float) $inv->amount_paid - $expectedNetPaid) >= 0.01) {
                    $discrepancies[] = [
                        'type' => 'INVOICE_PAID_MISMATCH',
                        'record_id' => $inv->id,
                        'reference' => $inv->invoice_number,
                        'expected' => $expectedNetPaid,
                        'actual' => (float) $inv->amount_paid,
                        'difference' => round((float) $inv->amount_paid - $expectedNetPaid, 2),
                    ];
                }

                if (abs((float) $inv->amount_due - $expectedDue) >= 0.01) {
                    $discrepancies[] = [
                        'type' => 'INVOICE_DUE_MISMATCH',
                        'record_id' => $inv->id,
                        'reference' => $inv->invoice_number,
                        'expected' => $expectedDue,
                        'actual' => (float) $inv->amount_due,
                        'difference' => round((float) $inv->amount_due - $expectedDue, 2),
                    ];
                }

                if ($inv->payment_status !== $expectedStatus) {
                    $discrepancies[] = [
                        'type' => 'INVOICE_STATUS_MISMATCH',
                        'record_id' => $inv->id,
                        'reference' => $inv->invoice_number,
                        'expected' => $expectedStatus,
                        'actual' => $inv->payment_status,
                        'difference' => null,
                    ];
                }

                if ((float) $inv->amount_due < 0) {
                    $discrepancies[] = [
                        'type' => 'NEGATIVE_OUTSTANDING_DUE',
                        'record_id' => $inv->id,
                        'reference' => $inv->invoice_number,
                        'expected' => '>= 0',
                        'actual' => (float) $inv->amount_due,
                        'difference' => (float) $inv->amount_due,
                    ];
                }

                if ($expectedNetPaid > $total + 0.009) {
                    $discrepancies[] = [
                        'type' => 'OVERPAYMENT',
                        'record_id' => $inv->id,
                        'reference' => $inv->invoice_number,
                        'expected' => $total,
                        'actual' => $expectedNetPaid,
                        'difference' => round($expectedNetPaid - $total, 2),
                    ];
                }

                if ($totalRefunded > $completedPaid + 0.009) {
                    $discrepancies[] = [
                        'type' => 'REFUND_EXCEEDS_PAYMENTS',
                        'record_id' => $inv->id,
                        'reference' => $inv->invoice_number,
                        'expected' => $completedPaid,
                        'actual' => $totalRefunded,
                        'difference' => round($totalRefunded - $completedPaid, 2),
                    ];
                }

                if (!$inv->labOrder) {
                    $discrepancies[] = [
                        'type' => 'ORPHANED_INVOICE',
                        'record_id' => $inv->id,
                        'reference' => $inv->invoice_number,
                        'expected' => 'Valid lab_order_id',
                        'actual' => $inv->lab_order_id,
                        'difference' => null,
                    ];
                }
            }
        });

        // 2. Orphaned payments & refunds
        $orphanedPayments = Payment::whereDoesntHave('invoice')->get(['id', 'invoice_id', 'amount']);
        foreach ($orphanedPayments as $p) {
            $discrepancies[] = [
                'type' => 'ORPHANED_PAYMENT',
                'record_id' => $p->id,
                'reference' => "PAY#{$p->id}",
                'expected' => 'Valid invoice_id',
                'actual' => $p->invoice_id,
                'difference' => (float) $p->amount,
            ];
        }

        $orphanedRefunds = Refund::whereDoesntHave('invoice')->get(['id', 'invoice_id', 'amount']);
        foreach ($orphanedRefunds as $r) {
            $discrepancies[] = [
                'type' => 'ORPHANED_REFUND',
                'record_id' => $r->id,
                'reference' => $r->refund_code,
                'expected' => 'Valid invoice_id',
                'actual' => $r->invoice_id,
                'difference' => (float) $r->amount,
            ];
        }

        // 3. Duplicate payment reference numbers on the same invoice (non-empty reference_number)
        $dupPaymentRefs = Payment::where('status', 'completed')
            ->whereNotNull('reference_number')
            ->where('reference_number', '!=', '')
            ->select('invoice_id', 'reference_number', DB::raw('COUNT(*) as cnt'), DB::raw('SUM(amount) as total_amt'))
            ->groupBy('invoice_id', 'reference_number')
            ->having('cnt', '>', 1)
            ->get();

        foreach ($dupPaymentRefs as $dup) {
            $discrepancies[] = [
                'type' => 'DUPLICATE_PAYMENT_REFERENCE',
                'record_id' => $dup->invoice_id,
                'reference' => $dup->reference_number,
                'expected' => 1,
                'actual' => (int) $dup->cnt,
                'difference' => (float) $dup->total_amt,
            ];
        }

        // 4. Referral settlement & partner ledger reconciliation
        ReferralSettlement::with('items')->where('status', 'posted')->chunkById(200, function ($settlements) use (&$discrepancies) {
            foreach ($settlements as $s) {
                $allocated = round((float) $s->items->sum('allocated_amount'), 2);
                $amount = round((float) $s->amount, 2);
                if (abs($amount - $allocated) >= 0.01) {
                    $discrepancies[] = [
                        'type' => 'SETTLEMENT_ALLOCATION_MISMATCH',
                        'record_id' => $s->id,
                        'reference' => $s->settlement_number,
                        'expected' => $amount,
                        'actual' => $allocated,
                        'difference' => round($allocated - $amount, 2),
                    ];
                }
            }
        });

        ReferralPartner::chunkById(200, function ($partners) use (&$discrepancies) {
            foreach ($partners as $partner) {
                $audit = ReferralSettlementService::auditPartnerLedger($partner);
                if (!$audit['isReconciled']) {
                    $discrepancies[] = [
                        'type' => 'PARTNER_LEDGER_MISMATCH',
                        'record_id' => $partner->id,
                        'reference' => $partner->partner_id,
                        'expected' => $audit['totalSettled'],
                        'actual' => $audit['totalAllocatedOnItems'],
                        'difference' => round($audit['totalAllocatedOnItems'] - $audit['totalSettled'], 2),
                    ];
                }
            }
        });

        if ($this->option('json')) {
            $this->line(json_encode([
                'status' => empty($discrepancies) ? 'clean' : 'discrepancies_found',
                'count' => count($discrepancies),
                'discrepancies' => $discrepancies,
            ], JSON_PRETTY_PRINT));

            return empty($discrepancies) ? self::SUCCESS : self::FAILURE;
        }

        if (empty($discrepancies)) {
            $this->info('Financial Audit Complete: 0 discrepancies found. All invoices, payments, refunds, and referral ledgers are reconciled.');
            return self::SUCCESS;
        }

        $this->warn('Financial Audit Complete: ' . count($discrepancies) . ' discrepancy(ies) found (read-only report, no records modified):');
        $this->table(
            ['Type', 'Record ID', 'Reference', 'Expected', 'Actual', 'Difference'],
            array_map(fn($d) => [
                $d['type'],
                $d['record_id'],
                $d['reference'],
                (string) $d['expected'],
                (string) $d['actual'],
                $d['difference'] !== null ? (string) $d['difference'] : '—',
            ], $discrepancies)
        );

        return self::FAILURE;
    }
}
