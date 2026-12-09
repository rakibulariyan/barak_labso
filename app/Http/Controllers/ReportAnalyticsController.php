<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Expense;
use App\Models\LabOrder;
use App\Models\OrderTest;
use Illuminate\Http\Request;

class ReportAnalyticsController extends Controller
{
    public function lab()
    {
        $this->authorize('reports.view');

        // Clinical counts
        $totalTestsCount = OrderTest::count();
        
        $statusBreakdown = OrderTest::select('result_status', \DB::raw('count(*) as total'))
            ->groupBy('result_status')
            ->get()
            ->pluck('total', 'result_status')
            ->toArray();

        $departmentBreakdown = OrderTest::join('tests', 'order_tests.test_id', '=', 'tests.id')
            ->join('test_departments', 'tests.test_department_id', '=', 'test_departments.id')
            ->select('test_departments.name', \DB::raw('count(*) as total'))
            ->groupBy('test_departments.name')
            ->get();

        return view('reports.analytics_lab', compact('totalTestsCount', 'statusBreakdown', 'departmentBreakdown'));
    }

    public function revenue()
    {
        $this->authorize('billing.view');

        $tz = \App\Services\PaymentService::getTimezone();

        // Active (non-cancelled) invoice totals
        $activeInvoicesQuery = Invoice::where(function ($q) {
            $q->whereDoesntHave('labOrder')
                ->orWhereHas('labOrder', fn($oq) => $oq->where('status', '!=', 'cancelled'));
        });

        $accruedBilling = round((float) (clone $activeInvoicesQuery)->sum('total'), 2);
        $totalDues = round((float) (clone $activeInvoicesQuery)->sum('amount_due'), 2);

        // Authoritative collections from completed payments & refunds
        $completedPayments = \App\Models\Payment::where('status', 'completed')
            ->get(['amount', 'payment_method', 'created_at', 'payment_date']);
        $refunds = \App\Models\Refund::get(['amount', 'payment_method', 'created_at', 'refund_date']);

        $grossCash = round((float) $completedPayments->filter(fn($p) => strtolower((string) $p->payment_method) === 'cash')->sum('amount'), 2);
        $grossOnline = round((float) $completedPayments->filter(fn($p) => strtolower((string) $p->payment_method) !== 'cash')->sum('amount'), 2);
        $cashRefunds = round((float) $refunds->filter(fn($r) => strtolower((string) $r->payment_method) === 'cash')->sum('amount'), 2);
        $onlineRefunds = round((float) $refunds->filter(fn($r) => strtolower((string) $r->payment_method) !== 'cash')->sum('amount'), 2);

        $cashCollected = round($grossCash - $cashRefunds, 2);
        $onlineCollected = round($grossOnline - $onlineRefunds, 2);
        $totalRefunds = round($cashRefunds + $onlineRefunds, 2);
        $netCollections = round(($grossCash + $grossOnline) - $totalRefunds, 2);
        $totalExpenses = round((float) Expense::sum('amount'), 2);

        // Net operating cash flow (Collections minus Expenses — not accrual Net Profit)
        $netCashFlow = round($netCollections - $totalExpenses, 2);
        $netProfit = $netCashFlow; // backward-compatible alias for view

        // Monthly collections grouped by actual Payment/Refund transaction date in lab timezone
        $monthlyBuckets = [];
        foreach ($completedPayments as $p) {
            $m = $p->created_at
                ? $p->created_at->copy()->timezone($tz)->format('Y-m')
                : ($p->payment_date?->format('Y-m') ?? '');
            if ($m !== '') {
                $monthlyBuckets[$m] = ($monthlyBuckets[$m] ?? 0.0) + (float) $p->amount;
            }
        }
        foreach ($refunds as $r) {
            $m = $r->created_at
                ? $r->created_at->copy()->timezone($tz)->format('Y-m')
                : ($r->refund_date?->format('Y-m') ?? '');
            if ($m !== '') {
                $monthlyBuckets[$m] = ($monthlyBuckets[$m] ?? 0.0) - (float) $r->amount;
            }
        }
        ksort($monthlyBuckets);

        $monthlyCollections = collect($monthlyBuckets)->map(function ($total, $month) {
            return (object) [
                'month' => $month,
                'total' => round($total, 2),
            ];
        })->values();

        return view('reports.analytics_revenue', compact(
            'accruedBilling',
            'cashCollected',
            'onlineCollected',
            'totalRefunds',
            'netCollections',
            'totalDues',
            'totalExpenses',
            'netCashFlow',
            'netProfit',
            'monthlyCollections'
        ));
    }
}
