<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Expense;
use App\Models\InventoryBatch;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\LeaveApplication;
use App\Models\OrderTest;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Setting;
use App\Models\User;
use App\Support\DateRangeFilter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardMetricsService
{
    public const DATE_PRESETS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        'last_3_days' => 'Last 3 Days',
        'last_7_days' => 'Last 7 Days',
        'last_30_days' => 'Last 30 Days',
        'this_month' => 'This Month',
        'last_month' => 'Last Month',
        'custom' => 'Custom Date Range',
    ];

    public static function getCapabilities(User $user): array
    {
        if ($user->isCollectionCentreUser()) {
            return [
                'patients' => true, 'orders' => true, 'results' => false, 'verify' => false,
                'reports' => true, 'billing' => true, 'expenses' => false, 'inventory' => false,
                'hr' => false, 'quick_order' => true, 'quick_patient' => true, 'quick_collect' => true,
                'quick_results' => false, 'quick_verify' => false, 'quick_purchase' => false,
            ];
        }
        return [
            'patients' => $user->hasPermission('patients.view') || $user->hasPermission('orders.view'),
            'orders' => $user->hasPermission('orders.view'),
            'results' => $user->hasPermission('results.enter') || $user->hasPermission('results.entry') || $user->hasPermission('orders.view'),
            'verify' => $user->hasPermission('reports.verify') || $user->hasPermission('orders.view'),
            'reports' => $user->hasPermission('reports.view') || $user->hasPermission('orders.view'),
            'billing' => $user->hasPermission('billing.view') || $user->hasPermission('billing.create') || $user->hasPermission('billing.collect'),
            'expenses' => $user->hasPermission('expenses.view'),
            'inventory' => $user->hasPermission('inventory.view'),
            'hr' => $user->hasPermission('employees.view') || $user->hasPermission('employees.attendance.manage'),
            'quick_order' => $user->hasPermission('orders.create'),
            'quick_patient' => $user->hasPermission('patients.create'),
            'quick_collect' => $user->hasPermission('billing.create') || $user->hasPermission('billing.collect'),
            'quick_results' => $user->hasPermission('results.enter') || $user->hasPermission('results.entry'),
            'quick_verify' => $user->hasPermission('reports.verify'),
            'quick_purchase' => $user->hasPermission('inventory.purchase'),
        ];
    }

    public static function getDashboardData(
        User $user,
        string $dateRange = 'today',
        ?string $dateFrom = null,
        ?string $dateTo = null,
        int $chartDays = 7,
        bool $forceRefresh = false
    ): array {
        $tz = PaymentService::getTimezone();
        if (! array_key_exists($dateRange, self::DATE_PRESETS)) {
            $dateRange = 'today';
        }
        if (! in_array($chartDays, [7, 30, 90], true)) {
            $chartDays = 7;
        }

        $resolved = DateRangeFilter::resolve($dateRange, $dateFrom, $dateTo);
        $caps = self::getCapabilities($user);
        $permKey = md5(json_encode($caps));
        $cacheKey = sprintf(
            'dashboard_overview:%s:%s:%s:%d:%s',
            $resolved['preset'],
            $resolved['date_from'] ?? '',
            $resolved['date_to'] ?? '',
            $chartDays,
            $permKey
        );

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $payload = Cache::remember($cacheKey, 20, function () use ($caps, $resolved, $chartDays, $tz) {
            $utcStart = $resolved['utc_start'];
            $utcEnd = $resolved['utc_end'];
            $fromDate = $resolved['date_from'] ?: Carbon::now($tz)->toDateString();
            $toDate = $resolved['date_to'] ?: Carbon::now($tz)->toDateString();

            // Equivalent previous period for percentage change calculation
            $prevResolved = self::resolvePreviousPeriod($resolved, $tz);

            $kpis = self::computePrimaryKpis($caps, $utcStart, $utcEnd, $fromDate, $toDate, $resolved, $prevResolved);
            $workflow = self::computeWorkflowOverview($caps, $utcStart, $utcEnd);
            $financial = self::computeFinancialSummary($caps, $resolved, $fromDate, $toDate);
            $inventory = self::computeInventoryAlerts($caps);
            $attendance = self::computeStaffAttendance($caps, $tz);
            $recentOrders = self::computeRecentOrders($caps, $utcStart, $utcEnd);
            $charts = self::computeCharts($caps, $chartDays, $tz);

            return [
                'date' => [
                    'preset' => $resolved['preset'],
                    'label' => $resolved['label'],
                    'date_from' => $fromDate,
                    'date_to' => $toDate,
                ],
                'kpis' => $kpis,
                'workflow' => $workflow,
                'financial' => $financial,
                'inventory' => $inventory,
                'attendance' => $attendance,
                'recentOrders' => $recentOrders,
                'charts' => $charts,
            ];
        });

        $payload['capabilities'] = $caps;
        $payload['lastUpdated'] = Carbon::now($tz)->format('d M Y, h:i:s A');

        return $payload;
    }

    protected static function resolvePreviousPeriod(array $resolved, string $tz): ?array
    {
        if (empty($resolved['date_from']) || empty($resolved['date_to'])) {
            return null;
        }

        $start = Carbon::parse($resolved['date_from'], $tz)->startOfDay();
        $end = Carbon::parse($resolved['date_to'], $tz)->endOfDay();
        $days = (int) $start->diffInDays($end) + 1;

        $prevEnd = $start->copy()->subDay()->endOfDay();
        $prevStart = $prevEnd->copy()->subDays($days - 1)->startOfDay();

        return [
            'date_from' => $prevStart->toDateString(),
            'date_to' => $prevEnd->toDateString(),
            'utc_start' => $prevStart->copy()->utc(),
            'utc_end' => $prevEnd->copy()->utc(),
        ];
    }

    protected static function pctDelta(float|int $current, float|int $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    protected static function computePrimaryKpis(
        array $caps,
        ?Carbon $utcStart,
        ?Carbon $utcEnd,
        string $fromDate,
        string $toDate,
        array $resolved,
        ?array $prevResolved
    ): array {
        $newPatients = null;
        $newPatientsDelta = null;
        if ($caps['patients']) {
            $q = Patient::query();
            if ($utcStart && $utcEnd) {
                $q->whereBetween('created_at', [$utcStart, $utcEnd]);
            }
            $newPatients = (int) $q->count();

            if ($prevResolved) {
                $prevCount = (int) Patient::whereBetween('created_at', [$prevResolved['utc_start'], $prevResolved['utc_end']])->count();
                $newPatientsDelta = self::pctDelta($newPatients, $prevCount);
            }
        }

        $testRequests = null;
        $testRequestsDelta = null;
        if ($caps['orders']) {
            $q = LabOrder::where('status', '!=', 'cancelled');
            if ($utcStart && $utcEnd) {
                $q->whereBetween('created_at', [$utcStart, $utcEnd]);
            }
            $testRequests = (int) $q->count();

            if ($prevResolved) {
                $prevCount = (int) LabOrder::where('status', '!=', 'cancelled')
                    ->whereBetween('created_at', [$prevResolved['utc_start'], $prevResolved['utc_end']])
                    ->count();
                $testRequestsDelta = self::pctDelta($testRequests, $prevCount);
            }
        }

        $netCollection = null;
        $netCollectionDelta = null;
        if ($caps['billing']) {
            $colData = PaymentService::getCollectionData([
                'date_range' => $resolved['preset'],
                'date_from' => $resolved['date_from'],
                'date_to' => $resolved['date_to'],
            ]);
            $netCollection = round((float) ($colData['netCollection'] ?? 0), 2);

            if ($prevResolved) {
                $prevCol = PaymentService::getCollectionData([
                    'date_range' => 'custom',
                    'date_from' => $prevResolved['date_from'],
                    'date_to' => $prevResolved['date_to'],
                ]);
                $netCollectionDelta = self::pctDelta($netCollection, (float) ($prevCol['netCollection'] ?? 0));
            }
        }

        $totalExpenses = null;
        $totalExpensesDelta = null;
        if ($caps['expenses']) {
            $totalExpenses = round((float) Expense::whereBetween('expense_date', [$fromDate, $toDate])->sum('amount'), 2);
            if ($prevResolved) {
                $prevExp = round((float) Expense::whereBetween('expense_date', [$prevResolved['date_from'], $prevResolved['date_to']])->sum('amount'), 2);
                $totalExpensesDelta = self::pctDelta($totalExpenses, $prevExp);
            }
        }

        return [
            'newPatients' => $newPatients,
            'newPatientsDelta' => $newPatientsDelta,
            'testRequests' => $testRequests,
            'testRequestsDelta' => $testRequestsDelta,
            'netCollection' => $netCollection,
            'netCollectionDelta' => $netCollectionDelta,
            'totalExpenses' => $totalExpenses,
            'totalExpensesDelta' => $totalExpensesDelta,
        ];
    }

    protected static function computeWorkflowOverview(array $caps, ?Carbon $utcStart, ?Carbon $utcEnd): ?array
    {
        if (! $caps['results'] && ! $caps['verify'] && ! $caps['reports'] && ! $caps['orders']) {
            return null;
        }

        $activeOrderFilter = fn ($q) => $q->where('status', '!=', 'cancelled');

        $pendingResultEntry = ($caps['results'] || $caps['orders'])
            ? (int) OrderTest::where('result_status', 'pending')->whereHas('labOrder', $activeOrderFilter)->count()
            : null;

        $pendingVerification = ($caps['verify'] || $caps['orders'])
            ? (int) OrderTest::where('result_status', 'submitted')->whereHas('labOrder', $activeOrderFilter)->count()
            : null;

        $pendingSampleCollection = $caps['orders']
            ? (int) LabOrder::where('status', 'pending')->count()
            : null;

        $reportsReleased = ($caps['reports'] || $caps['orders'])
            ? (int) LabOrder::where('status', 'released')
                ->when($utcStart && $utcEnd, fn ($q) => $q->whereBetween('updated_at', [$utcStart, $utcEnd]))
                ->count()
            : null;

        return [
            'pendingResultEntry' => $pendingResultEntry,
            'pendingVerification' => $pendingVerification,
            'pendingSampleCollection' => $pendingSampleCollection,
            'reportsReleased' => $reportsReleased,
        ];
    }

    protected static function computeFinancialSummary(array $caps, array $resolved, string $fromDate, string $toDate): ?array
    {
        if (! $caps['billing'] && ! $caps['expenses']) {
            return null;
        }

        $summary = [
            'grossCollection' => null,
            'cashCollection' => null,
            'onlineCollection' => null,
            'refunds' => null,
            'netCollection' => null,
            'totalExpenses' => null,
            'currentOutstandingDues' => null,
        ];

        if ($caps['billing']) {
            $colData = PaymentService::getCollectionData([
                'date_range' => $resolved['preset'],
                'date_from' => $resolved['date_from'],
                'date_to' => $resolved['date_to'],
            ]);
            $summary['grossCollection'] = round((float) ($colData['grossCollection'] ?? 0), 2);
            $summary['cashCollection'] = round((float) ($colData['cashCollection'] ?? 0), 2);
            $summary['onlineCollection'] = round((float) ($colData['onlineCollection'] ?? 0), 2);
            $summary['refunds'] = round((float) ($colData['totalRefunds'] ?? 0), 2);
            $summary['netCollection'] = round((float) ($colData['netCollection'] ?? 0), 2);
            $summary['currentOutstandingDues'] = round((float) Invoice::where('amount_due', '>', 0)
                ->whereHas('labOrder', fn ($q) => $q->where('status', '!=', 'cancelled'))
                ->sum('amount_due'), 2);
        }

        if ($caps['expenses']) {
            $summary['totalExpenses'] = round((float) Expense::whereBetween('expense_date', [$fromDate, $toDate])->sum('amount'), 2);
        }

        return $summary;
    }

    protected static function computeInventoryAlerts(array $caps): ?array
    {
        if (! $caps['inventory']) {
            return null;
        }

        $nearMonths = max(1, min(24, (int) Setting::get('inventory_near_expiry_months', 6)));
        $stockSql = '(' . InventoryBatch::usableStockQuery()->toRawSql() . ')';

        $lowStockItems = (int) InventoryItem::where('is_active', true)
            ->where('minimum_stock', '>', 0)
            ->where(fn ($q) => $q->where('maximum_stock', 0)->orWhereColumn('maximum_stock', '>=', 'minimum_stock'))
            ->whereRaw($stockSql . ' > 0')
            ->whereRaw($stockSql . ' < minimum_stock')
            ->count();

        $outOfStockItems = (int) InventoryItem::where('is_active', true)
            ->whereRaw($stockSql . ' = 0')
            ->count();

        $nearExpiryBatches = (int) InventoryBatch::usable()
            ->whereDate('expiry_date', '<=', today()->addMonths($nearMonths))
            ->count();

        $expiredBatches = (int) InventoryBatch::where('quantity', '>', 0)
            ->whereDate('expiry_date', '<', today())
            ->count();

        return [
            'lowStockItems' => $lowStockItems,
            'outOfStockItems' => $outOfStockItems,
            'nearExpiryBatches' => $nearExpiryBatches,
            'expiredBatches' => $expiredBatches,
        ];
    }

    protected static function computeStaffAttendance(array $caps, string $tz): ?array
    {
        if (! $caps['hr']) {
            return null;
        }

        $today = Carbon::now($tz)->toDateString();

        return [
            'presentToday' => (int) Attendance::whereDate('date', $today)
                ->whereHas('status', fn ($q) => $q->where('counts_as_present', true))
                ->count(),
            'absentToday' => (int) Attendance::whereDate('date', $today)
                ->whereHas('status', fn ($q) => $q->where('code', 'A'))
                ->count(),
            'onLeaveToday' => (int) Attendance::whereDate('date', $today)
                ->whereHas('status', fn ($q) => $q->where('code', 'OL'))
                ->count(),
            'pendingLeaveRequests' => (int) LeaveApplication::where('status', 'pending')->count(),
        ];
    }

    protected static function computeRecentOrders(array $caps, ?Carbon $utcStart, ?Carbon $utcEnd): ?array
    {
        if (! $caps['orders']) {
            return null;
        }

        $tz = PaymentService::getTimezone();
        $orders = LabOrder::with(['patient', 'invoice'])
            ->withCount('orderTests')
            ->when($utcStart && $utcEnd, fn ($q) => $q->whereBetween('created_at', [$utcStart, $utcEnd]))
            ->latest()
            ->limit(8)
            ->get();

        return $orders->map(function (LabOrder $o) use ($tz) {
            $local = $o->created_at->copy()->timezone($tz);
            return [
                'id' => $o->id,
                'order_number' => $o->order_number,
                'patient_name' => $o->patient?->name ?? '—',
                'patient_id' => $o->patient?->patient_id ?? '—',
                'date' => $local->format('d M Y'),
                'time' => $local->format('h:i A'),
                'test_count' => (int) $o->order_tests_count,
                'net_amount' => round((float) $o->net_amount, 2),
                'payment_status' => $o->invoice?->payment_status ?? 'unpaid',
                'status' => $o->status,
                'show_url' => route('orders.show', $o->id),
                'invoice_url' => $o->invoice ? route('invoices.patientcopy', $o->invoice->id) : null,
            ];
        })->values()->all();
    }

    protected static function computeCharts(array $caps, int $days, string $tz): array
    {
        $endLocal = Carbon::now($tz)->endOfDay();
        $startLocal = Carbon::now($tz)->subDays($days - 1)->startOfDay();
        $utcStart = $startLocal->copy()->utc();
        $utcEnd = $endLocal->copy()->utc();

        $dates = [];
        $labels = [];
        for ($i = 0; $i < $days; $i++) {
            $d = $startLocal->copy()->addDays($i);
            $key = $d->toDateString();
            $dates[] = $key;
            $labels[] = $d->format($days <= 14 ? 'd M' : 'd/m');
        }

        // Financial trend (Net Collection vs Total Expenses)
        $financialTrend = null;
        if ($caps['billing'] || $caps['expenses']) {
            $paymentsByDate = [];
            $refundsByDate = [];
            if ($caps['billing']) {
                $payRows = Payment::where('status', 'completed')
                    ->whereBetween('created_at', [$utcStart, $utcEnd])
                    ->get(['amount', 'created_at']);
                foreach ($payRows as $p) {
                    $k = $p->created_at->copy()->timezone($tz)->toDateString();
                    $paymentsByDate[$k] = ($paymentsByDate[$k] ?? 0.0) + (float) $p->amount;
                }

                $refRows = Refund::whereBetween('created_at', [$utcStart, $utcEnd])
                    ->get(['amount', 'created_at']);
                foreach ($refRows as $r) {
                    $k = $r->created_at->copy()->timezone($tz)->toDateString();
                    $refundsByDate[$k] = ($refundsByDate[$k] ?? 0.0) + (float) $r->amount;
                }
            }

            $expensesByDate = [];
            if ($caps['expenses']) {
                $expRows = Expense::whereBetween('expense_date', [$startLocal->toDateString(), $endLocal->toDateString()])
                    ->selectRaw('DATE(expense_date) as d, SUM(amount) as total')
                    ->groupBy('d')
                    ->pluck('total', 'd');
                foreach ($expRows as $d => $tot) {
                    $expensesByDate[$d] = (float) $tot;
                }
            }

            $netSeries = [];
            $expSeries = [];
            foreach ($dates as $d) {
                $netSeries[] = round(($paymentsByDate[$d] ?? 0.0) - ($refundsByDate[$d] ?? 0.0), 2);
                $expSeries[] = round($expensesByDate[$d] ?? 0.0, 2);
            }

            $financialTrend = [
                'labels' => $labels,
                'netCollection' => $caps['billing'] ? $netSeries : [],
                'totalExpenses' => $caps['expenses'] ? $expSeries : [],
            ];
        }

        // Lab Activity trend (Test Requests vs Reports Released)
        $labActivityTrend = null;
        if ($caps['orders'] || $caps['reports']) {
            $reqByDate = [];
            $relByDate = [];

            if ($caps['orders']) {
                $ordRows = LabOrder::where('status', '!=', 'cancelled')
                    ->whereBetween('created_at', [$utcStart, $utcEnd])
                    ->get(['created_at']);
                foreach ($ordRows as $o) {
                    $k = $o->created_at->copy()->timezone($tz)->toDateString();
                    $reqByDate[$k] = ($reqByDate[$k] ?? 0) + 1;
                }
            }

            if ($caps['reports'] || $caps['orders']) {
                $relRows = LabOrder::where('status', 'released')
                    ->whereBetween('updated_at', [$utcStart, $utcEnd])
                    ->get(['updated_at']);
                foreach ($relRows as $o) {
                    $k = $o->updated_at->copy()->timezone($tz)->toDateString();
                    $relByDate[$k] = ($relByDate[$k] ?? 0) + 1;
                }
            }

            $reqSeries = [];
            $relSeries = [];
            foreach ($dates as $d) {
                $reqSeries[] = $reqByDate[$d] ?? 0;
                $relSeries[] = $relByDate[$d] ?? 0;
            }

            $labActivityTrend = [
                'labels' => $labels,
                'testRequests' => $reqSeries,
                'reportsReleased' => $relSeries,
            ];
        }

        return [
            'days' => $days,
            'financialTrend' => $financialTrend,
            'labActivityTrend' => $labActivityTrend,
        ];
    }
}
