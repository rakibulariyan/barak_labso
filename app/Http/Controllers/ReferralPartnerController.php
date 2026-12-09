<?php

namespace App\Http\Controllers;

use App\Exports\PartnerHistoryExport;
use App\Exports\ReferralPartnersExport;
use App\Exports\ReferralSettlementsExport;
use App\Models\DocumentSequence;
use App\Models\LabOrder;
use App\Models\ReferralPartner;
use App\Models\ReferralPartnerSequence;
use App\Models\ReferralPartnerType;
use App\Models\ReferralSettlement;
use App\Models\Referral;
use App\Models\Setting;
use App\Services\PaymentService;
use App\Support\DateRangeFilter;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ReferralPartnerController extends Controller
{
    protected function buildFilteredPartnerQuery(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));
        $typeId = $request->input('partner_type_id', 'all');
        $status = $request->input('status', 'all');
        $commissionStatus = $request->input('commission_status', 'all');

        $dateRangeInput = $request->input('date_range', DateRangeFilter::DEFAULT_PRESET);
        $dateFromInput = $request->input('date_from');
        $dateToInput = $request->input('date_to');
        $resolvedDate = DateRangeFilter::resolve($dateRangeInput, $dateFromInput, $dateToInput);

        $sortBy = $request->input('sort_by', 'created_at');
        $allowedSorts = ['partner_id', 'name', 'patients_referred', 'total_test_amount', 'commission_accrued', 'settled_payouts', 'outstanding_due', 'created_at'];
        if (!in_array($sortBy, $allowedSorts, true)) {
            $sortBy = 'created_at';
        }
        $sortDir = strtolower((string) $request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $query = ReferralPartner::with(['type', 'activeIncentiveRule', 'incentiveRules']);

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('partner_id', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($typeId && $typeId !== 'all' && is_numeric($typeId)) {
            $query->where('partner_type_id', (int) $typeId);
        } else {
            $typeId = 'all';
        }

        if ($status && $status !== 'all' && in_array($status, ['active', 'inactive'], true)) {
            $query->where('is_active', $status === 'active');
        } else {
            $status = 'all';
        }

        if ($commissionStatus === 'configured') {
            $query->where(function (Builder $q) {
                $q->whereHas('incentiveRules', fn(Builder $rq) => $rq->where('is_active', true))
                    ->orWhereHas('referrals', fn(Builder $refQ) => $refQ->where('commission_amount', '>', 0));
            });
        } elseif ($commissionStatus === 'unconfigured') {
            $query->whereDoesntHave('incentiveRules', fn(Builder $rq) => $rq->where('is_active', true))
                ->whereDoesntHave('referrals', fn(Builder $refQ) => $refQ->where('commission_amount', '>', 0));
        } else {
            $commissionStatus = 'all';
        }

        $filters = [
            'search' => $search,
            'partner_type_id' => $typeId,
            'status' => $status,
            'commission_status' => $commissionStatus,
            'date_range' => $resolvedDate['preset'],
            'date_from' => $resolvedDate['date_from'],
            'date_to' => $resolvedDate['date_to'],
            'resolved_date' => $resolvedDate,
        ];

        return [$query, $filters, $sortBy, $sortDir];
    }

    protected function computePartnerMetricsAndKpis(Collection $allPartners, array $resolvedDate): array
    {
        $partnerIds = $allPartners->pluck('id')->all();
        $utcStart = $resolvedDate['utc_start'] ?? null;
        $utcEnd = $resolvedDate['utc_end'] ?? null;

        if (empty($partnerIds)) {
            return [
                'referringPartners' => 0,
                'patientsReferred' => 0,
                'totalTestAmount' => 0.0,
                'commissionAccrued' => 0.0,
                'settledPayouts' => 0.0,
                'outstandingCommission' => 0.0,
            ];
        }

        // 1. Period LabOrders attributed to matching partners (non-cancelled)
        $ordersQuery = LabOrder::where('status', '!=', 'cancelled')
            ->where(function (Builder $q) use ($partnerIds) {
                $q->whereIn('referral_partner_id', $partnerIds)
                    ->orWhereIn('secondary_referral_partner_id', $partnerIds);
            });
        if ($utcStart && $utcEnd) {
            $ordersQuery->whereBetween('created_at', [$utcStart, $utcEnd]);
        } elseif ($utcStart) {
            $ordersQuery->where('created_at', '>=', $utcStart);
        } elseif ($utcEnd) {
            $ordersQuery->where('created_at', '<=', $utcEnd);
        }
        $periodOrders = $ordersQuery->get(['id', 'patient_id', 'referral_partner_id', 'secondary_referral_partner_id', 'net_amount']);

        $partnerPatients = [];
        $partnerTestAmount = [];
        $referringPartnerIds = [];
        $globalPatients = [];

        foreach ($periodOrders as $o) {
            $globalPatients[$o->patient_id] = true;
            $pids = array_unique(array_filter([(int) $o->referral_partner_id, (int) $o->secondary_referral_partner_id]));
            foreach ($pids as $pid) {
                if (!in_array($pid, $partnerIds, true)) {
                    continue;
                }
                $referringPartnerIds[$pid] = true;
                $partnerPatients[$pid][$o->patient_id] = true;
                $partnerTestAmount[$pid] = ($partnerTestAmount[$pid] ?? 0.0) + (float) $o->net_amount;
            }
        }

        // 2. Period Accrued Commissions
        $periodRefQuery = Referral::where('settlement_status', '!=', 'cancelled')
            ->whereIn('partner_id', $partnerIds);
        if ($utcStart && $utcEnd) {
            $periodRefQuery->whereBetween('created_at', [$utcStart, $utcEnd]);
        } elseif ($utcStart) {
            $periodRefQuery->where('created_at', '>=', $utcStart);
        } elseif ($utcEnd) {
            $periodRefQuery->where('created_at', '<=', $utcEnd);
        }
        $periodAccruedByPartner = $periodRefQuery
            ->selectRaw('partner_id, SUM(commission_amount) as total')
            ->groupBy('partner_id')
            ->pluck('total', 'partner_id');

        // 3. Period Settled Payouts (posted)
        $periodSetQuery = ReferralSettlement::where('status', 'posted')
            ->whereIn('partner_id', $partnerIds);
        if ($utcStart && $utcEnd) {
            $periodSetQuery->whereBetween('created_at', [$utcStart, $utcEnd]);
        } elseif ($utcStart) {
            $periodSetQuery->where('created_at', '>=', $utcStart);
        } elseif ($utcEnd) {
            $periodSetQuery->where('created_at', '<=', $utcEnd);
        }
        $periodSettledByPartner = $periodSetQuery
            ->selectRaw('partner_id, SUM(amount) as total')
            ->groupBy('partner_id')
            ->pluck('total', 'partner_id');

        // 4. Cumulative Outstanding Liability as of Period End Date (includes opening balances)
        $cumRefQuery = Referral::where('settlement_status', '!=', 'cancelled')
            ->whereIn('partner_id', $partnerIds);
        if ($utcEnd) {
            $cumRefQuery->where('created_at', '<=', $utcEnd);
        }
        $cumAccruedByPartner = $cumRefQuery
            ->selectRaw('partner_id, SUM(commission_amount) as total')
            ->groupBy('partner_id')
            ->pluck('total', 'partner_id');

        $cumSetQuery = ReferralSettlement::where('status', 'posted')
            ->whereIn('partner_id', $partnerIds);
        if ($utcEnd) {
            $cumSetQuery->where('created_at', '<=', $utcEnd);
        }
        $cumSettledByPartner = $cumSetQuery
            ->selectRaw('partner_id, SUM(amount) as total')
            ->groupBy('partner_id')
            ->pluck('total', 'partner_id');

        $kpiAccrued = 0.0;
        $kpiSettled = 0.0;
        $kpiOutstanding = 0.0;

        foreach ($allPartners as $partner) {
            $pid = $partner->id;
            $accrued = round((float) ($periodAccruedByPartner[$pid] ?? 0), 2);
            $settled = round((float) ($periodSettledByPartner[$pid] ?? 0), 2);
            $cumAcc = round((float) ($cumAccruedByPartner[$pid] ?? 0), 2);
            $cumSet = round((float) ($cumSettledByPartner[$pid] ?? 0), 2);
            $outstanding = max(0.0, round($cumAcc - $cumSet, 2));

            $partner->period_metrics = [
                'patients_referred' => isset($partnerPatients[$pid]) ? count($partnerPatients[$pid]) : 0,
                'total_test_amount' => round((float) ($partnerTestAmount[$pid] ?? 0), 2),
                'commission_accrued' => $accrued,
                'settled_payouts' => $settled,
                'outstanding_due' => $outstanding,
            ];

            $kpiAccrued += $accrued;
            $kpiSettled += $settled;
            $kpiOutstanding += $outstanding;
        }

        return [
            'referringPartners' => count($referringPartnerIds),
            'patientsReferred' => count($globalPatients),
            'totalTestAmount' => round((float) $periodOrders->sum('net_amount'), 2),
            'commissionAccrued' => round($kpiAccrued, 2),
            'settledPayouts' => round($kpiSettled, 2),
            'outstandingCommission' => round($kpiOutstanding, 2),
        ];
    }

    protected function sortPartnerCollection(Collection $partners, string $sortBy, string $sortDir): Collection
    {
        $sorted = $partners->sortBy(function (ReferralPartner $p) use ($sortBy) {
            $m = $p->period_metrics ?? [];
            return match ($sortBy) {
                'partner_id' => strtolower((string) $p->partner_id),
                'name' => strtolower((string) $p->name),
                'patients_referred' => (int) ($m['patients_referred'] ?? 0),
                'total_test_amount' => (float) ($m['total_test_amount'] ?? 0),
                'commission_accrued' => (float) ($m['commission_accrued'] ?? 0),
                'settled_payouts' => (float) ($m['settled_payouts'] ?? 0),
                'outstanding_due' => (float) ($m['outstanding_due'] ?? 0),
                default => $p->created_at?->timestamp ?? 0,
            };
        }, SORT_REGULAR, $sortDir === 'desc');

        return $sorted->values();
    }

    protected function buildPartnerFilterSummary(array $filters, Collection $types): ?string
    {
        $parts = [];
        if (!empty($filters['resolved_date'])) {
            $parts[] = DateRangeFilter::summaryLabel($filters['resolved_date']);
        }
        if (($filters['partner_type_id'] ?? 'all') !== 'all') {
            $typeName = $types->firstWhere('id', (int) $filters['partner_type_id'])?->name ?? $filters['partner_type_id'];
            $parts[] = 'Type: ' . $typeName;
        }
        if (($filters['status'] ?? 'all') !== 'all') {
            $parts[] = 'Status: ' . ucfirst($filters['status']);
        }
        if (($filters['commission_status'] ?? 'all') !== 'all') {
            $parts[] = 'Commission: ' . ucfirst($filters['commission_status']);
        }
        if (!empty($filters['search'])) {
            $parts[] = 'Search: "' . $filters['search'] . '"';
        }

        return empty($parts) ? null : implode(' | ', $parts);
    }

    public function partnerIndex(Request $request)
    {
        $this->authorize('referrals.view');

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredPartnerQuery($request);
        $allPartners = $query->get();
        $kpis = $this->computePartnerMetricsAndKpis($allPartners, $filters['resolved_date']);
        $sortedPartners = $this->sortPartnerCollection($allPartners, $sortBy, $sortDir);

        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $pagedItems = $sortedPartners->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $partners = new LengthAwarePaginator(
            $pagedItems,
            $sortedPartners->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        if ($request->ajax() || $request->input('ajax') == 1) {
            $html = view('referrals.partials.partners_table', compact('partners', 'sortBy', 'sortDir', 'filters'))->render();
            return response()->json([
                'html' => $html,
                'kpis' => [
                    'referringPartners' => $kpis['referringPartners'],
                    'referringPartnersFormatted' => number_format($kpis['referringPartners']),
                    'patientsReferred' => $kpis['patientsReferred'],
                    'patientsReferredFormatted' => number_format($kpis['patientsReferred']),
                    'totalTestAmount' => $kpis['totalTestAmount'],
                    'totalTestAmountFormatted' => number_format($kpis['totalTestAmount'], 2),
                    'commissionAccrued' => $kpis['commissionAccrued'],
                    'commissionAccruedFormatted' => number_format($kpis['commissionAccrued'], 2),
                    'settledPayouts' => $kpis['settledPayouts'],
                    'settledPayoutsFormatted' => number_format($kpis['settledPayouts'], 2),
                    'outstandingCommission' => $kpis['outstandingCommission'],
                    'outstandingCommissionFormatted' => number_format($kpis['outstandingCommission'], 2),
                ],
                'totalCount' => $partners->total(),
            ]);
        }

        $types = ReferralPartnerType::where('is_active', true)->orderBy('name')->get();

        return view('referrals.partners_list', compact(
            'partners',
            'types',
            'kpis',
            'filters',
            'perPage',
            'sortBy',
            'sortDir'
        ));
    }

    public function exportPdf(Request $request)
    {
        $this->authorize('referrals.view');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredPartnerQuery($request);
        $allPartners = $query->get();
        $kpis = $this->computePartnerMetricsAndKpis($allPartners, $filters['resolved_date']);
        $partners = $this->sortPartnerCollection($allPartners, $sortBy, $sortDir);

        $types = ReferralPartnerType::where('is_active', true)->get();
        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildPartnerFilterSummary($filters, $types);

        $pdf = Pdf::loadView('referrals.exports.partners_pdf', compact(
            'partners',
            'kpis',
            'labName',
            'exportDate',
            'filterSummary'
        ))->setPaper('a4', 'landscape');

        $filename = 'Referral_Partners_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.pdf';
        return $pdf->download($filename);
    }

    public function exportExcel(Request $request)
    {
        $this->authorize('referrals.view');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredPartnerQuery($request);
        $allPartners = $query->get();
        $kpis = $this->computePartnerMetricsAndKpis($allPartners, $filters['resolved_date']);
        $partners = $this->sortPartnerCollection($allPartners, $sortBy, $sortDir);

        $types = ReferralPartnerType::where('is_active', true)->get();
        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildPartnerFilterSummary($filters, $types);

        $filename = 'Referral_Partners_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.xlsx';
        return Excel::download(
            new ReferralPartnersExport($partners, $kpis, $labName, $exportDate, '₹', $filterSummary),
            $filename
        );
    }

    public function partnerToggleStatus(Request $request, $id)
    {
        $this->authorize('referrals.manage');

        $partner = ReferralPartner::findOrFail($id);
        if ($partner->id === 1 || strtolower(trim($partner->name)) === 'self') {
            $msg = "System default referral partner 'Self' cannot be deactivated.";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->back()->with('error', $msg);
        }

        $partner->update(['is_active' => !$partner->is_active]);
        $stateLabel = $partner->is_active ? 'activated' : 'deactivated';

        if (function_exists('activity')) {
            activity('referrals')
                ->performedOn($partner)
                ->causedBy(Auth::user())
                ->log("Referral partner {$partner->name} ({$partner->partner_id}) {$stateLabel}");
        }

        $msg = "Referral partner '{$partner->name}' {$stateLabel} successfully.";
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg, 'is_active' => $partner->is_active]);
        }
        return redirect()->back()->with('success', $msg);
    }

    protected function buildPartnerHistoryQuery(Request $request, ReferralPartner $partner): array
    {
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status', 'all');

        $dateRangeInput = $request->input('date_range', DateRangeFilter::DEFAULT_PRESET);
        $dateFromInput = $request->input('date_from');
        $dateToInput = $request->input('date_to');

        $query = LabOrder::with([
            'patient',
            'orderTests.test',
            'referrals' => function ($q) use ($partner) {
                $q->where('partner_id', $partner->id)
                  ->with(['activeSettlementItems.settlement']);
            },
            'invoice',
        ])
        ->where(function ($q) use ($partner) {
            $q->where('referral_partner_id', $partner->id)
              ->orWhere('secondary_referral_partner_id', $partner->id);
        })
        ->where('status', '!=', 'cancelled');

        $resolvedDate = DateRangeFilter::apply($query, 'created_at', $dateRangeInput, $dateFromInput, $dateToInput);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhereHas('patient', function ($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%")
                         ->orWhere('patient_id', 'like', "%{$search}%")
                         ->orWhere('mobile', 'like', "%{$search}%");
                  })
                  ->orWhereHas('invoice', function ($iq) use ($search) {
                      $iq->where('invoice_number', 'like', "%{$search}%");
                  });
            });
        }

        if ($status && $status !== 'all') {
            if ($status === 'no_commission') {
                $query->whereDoesntHave('referrals', function ($rq) use ($partner) {
                    $rq->where('partner_id', $partner->id)->where('commission_amount', '>', 0);
                });
            } else {
                $query->whereHas('referrals', function ($rq) use ($partner, $status) {
                    $rq->where('partner_id', $partner->id)->where('settlement_status', $status);
                });
            }
        }

        $allowedSorts = ['created_at', 'net_amount'];
        $sortBy = in_array($request->input('sort_by'), $allowedSorts, true) ? $request->input('sort_by') : 'created_at';
        $sortDir = $request->input('sort_dir') === 'asc' ? 'asc' : 'desc';

        $filters = [
            'search' => $search,
            'status' => $status,
            'date_range' => $resolvedDate['preset'],
            'date_from' => $resolvedDate['date_from'],
            'date_to' => $resolvedDate['date_to'],
            'resolved_date' => $resolvedDate,
        ];

        return [$query, $filters, $sortBy, $sortDir];
    }

    protected function computePartnerHistoryKpis(Builder $filteredQuery, ReferralPartner $partner, array $resolvedDate): array
    {
        $patientsReferred = (clone $filteredQuery)->distinct('patient_id')->count('patient_id');
        $totalTestAmount = round((float) (clone $filteredQuery)->sum('net_amount'), 2);

        $orderIdsSubquery = (clone $filteredQuery)->select('id');
        $periodAccrued = round((float) Referral::where('partner_id', $partner->id)
            ->where('settlement_status', '!=', 'cancelled')
            ->whereIn('lab_order_id', $orderIdsSubquery)
            ->sum('commission_amount'), 2);

        $utcStart = $resolvedDate['utc_start'] ?? null;
        $utcEnd = $resolvedDate['utc_end'] ?? null;

        $periodSetQuery = ReferralSettlement::where('partner_id', $partner->id)
            ->where('status', 'posted');
        if ($utcStart && $utcEnd) {
            $periodSetQuery->whereBetween('created_at', [$utcStart, $utcEnd]);
        } elseif ($utcStart) {
            $periodSetQuery->where('created_at', '>=', $utcStart);
        } elseif ($utcEnd) {
            $periodSetQuery->where('created_at', '<=', $utcEnd);
        }
        $periodSettled = round((float) $periodSetQuery->sum('amount'), 2);

        $cumRefQuery = Referral::where('partner_id', $partner->id)
            ->where('settlement_status', '!=', 'cancelled');
        if ($utcEnd) {
            $cumRefQuery->where('created_at', '<=', $utcEnd);
        }
        $cumAccrued = round((float) $cumRefQuery->sum('commission_amount'), 2);

        $cumSetQuery = ReferralSettlement::where('partner_id', $partner->id)
            ->where('status', 'posted');
        if ($utcEnd) {
            $cumSetQuery->where('created_at', '<=', $utcEnd);
        }
        $cumSettled = round((float) $cumSetQuery->sum('amount'), 2);

        $outstandingDue = max(0.0, round($cumAccrued - $cumSettled, 2));
        $showFinancial = $partner->has_commission_configured
            || $periodAccrued > 0
            || $periodSettled > 0
            || $cumAccrued > 0
            || $cumSettled > 0;

        return [
            'patientsReferred' => (int) $patientsReferred,
            'totalTestAmount' => $totalTestAmount,
            'commissionAccrued' => $periodAccrued,
            'settledPayouts' => $periodSettled,
            'outstandingDue' => $outstandingDue,
            'showFinancial' => $showFinancial,
        ];
    }

    protected function buildPartnerHistoryFilterSummary(array $filters): string
    {
        $parts = [DateRangeFilter::summaryLabel($filters['resolved_date'])];

        if (($filters['status'] ?? 'all') !== 'all') {
            $parts[] = 'Settlement: ' . ucwords(str_replace('_', ' ', $filters['status']));
        }
        if (!empty($filters['search'])) {
            $parts[] = 'Search: "' . $filters['search'] . '"';
        }

        return implode(' | ', $parts);
    }

    public function partnerHistory(Request $request, $id)
    {
        $this->authorize('referrals.view');

        $partner = ReferralPartner::with(['type', 'activeIncentiveRule'])->findOrFail($id);

        [$query, $filters, $sortBy, $sortDir] = $this->buildPartnerHistoryQuery($request, $partner);
        $kpis = $this->computePartnerHistoryKpis($query, $partner, $filters['resolved_date']);

        $perPage = (int) $request->input('per_page', 20);
        if (!in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        $orders = $query->orderBy($sortBy, $sortDir)
            ->orderBy('id', $sortDir)
            ->paginate($perPage)
            ->withQueryString();

        if ($request->ajax()) {
            $html = view('referrals.partials.partner_history_table', compact('partner', 'orders', 'sortBy', 'sortDir'))->render();
            return response()->json([
                'html' => $html,
                'kpis' => $kpis,
                'totalCount' => $orders->total(),
            ]);
        }

        return view('referrals.partner_history', compact(
            'partner',
            'orders',
            'filters',
            'kpis',
            'sortBy',
            'sortDir'
        ));
    }

    public function partnerHistorySettlements(Request $request, $id)
    {
        $this->authorize('referrals.view');

        $partner = ReferralPartner::findOrFail($id);
        $settlements = ReferralSettlement::with([
            'items.referral.labOrder.patient',
            'creator',
            'voider',
        ])
        ->where('partner_id', $partner->id)
        ->latest()
        ->get();

        return view('referrals.partials.partner_history_settlements', compact('partner', 'settlements'));
    }

    public function partnerHistoryCommissions(Request $request, $id)
    {
        $this->authorize('referrals.view');

        $partner = ReferralPartner::findOrFail($id);
        $rules = $partner->incentiveRules()
            ->with('test')
            ->orderByDesc('is_active')
            ->orderByDesc('valid_from')
            ->orderByDesc('id')
            ->get();

        return view('referrals.partials.partner_history_commissions', compact('partner', 'rules'));
    }

    public function exportHistoryPdf(Request $request, $id)
    {
        $this->authorize('referrals.view');

        $partner = ReferralPartner::with(['type', 'activeIncentiveRule'])->findOrFail($id);
        [$query, $filters, $sortBy, $sortDir] = $this->buildPartnerHistoryQuery($request, $partner);
        $kpis = $this->computePartnerHistoryKpis($query, $partner, $filters['resolved_date']);
        $orders = $query->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir)->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildPartnerHistoryFilterSummary($filters);

        $pdf = Pdf::loadView('referrals.exports.partner_history_pdf', compact(
            'partner',
            'orders',
            'kpis',
            'labName',
            'exportDate',
            'filterSummary'
        ))->setPaper('a4', 'landscape');

        $sanitized = Str::slug($partner->name) ?: 'Partner';
        $filename = "Referral_History_{$sanitized}_" . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.pdf';

        return $pdf->download($filename);
    }

    public function exportHistoryExcel(Request $request, $id)
    {
        $this->authorize('referrals.view');

        $partner = ReferralPartner::with(['type', 'activeIncentiveRule'])->findOrFail($id);
        [$query, $filters, $sortBy, $sortDir] = $this->buildPartnerHistoryQuery($request, $partner);
        $kpis = $this->computePartnerHistoryKpis($query, $partner, $filters['resolved_date']);
        $orders = $query->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir)->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildPartnerHistoryFilterSummary($filters);

        $sanitized = Str::slug($partner->name) ?: 'Partner';
        $filename = "Referral_History_{$sanitized}_" . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new PartnerHistoryExport($partner, $orders, $kpis, $labName, $exportDate, '₹', $filterSummary),
            $filename
        );
    }

    public function partnerStatementPdf(Request $request, $id)
    {
        $this->authorize('referrals.view');

        $partner = ReferralPartner::with(['type', 'activeIncentiveRule'])->findOrFail($id);

        $dateRangeInput = $request->input('date_range');
        $dateFromInput = $request->input('date_from');
        $dateToInput = $request->input('date_to');

        $orderQuery = LabOrder::with([
            'patient',
            'orderTests.test',
            'referrals' => function ($q) use ($partner) {
                $q->where('partner_id', $partner->id);
            },
            'invoice',
        ])
        ->where(function ($q) use ($partner) {
            $q->where('referral_partner_id', $partner->id)
              ->orWhere('secondary_referral_partner_id', $partner->id);
        })
        ->where('status', '!=', 'cancelled')
        ->orderBy('created_at', 'asc');

        if ($dateRangeInput) {
            $resolvedDate = DateRangeFilter::apply($orderQuery, 'created_at', $dateRangeInput, $dateFromInput, $dateToInput);
        } elseif ($dateFromInput || $dateToInput) {
            $resolvedDate = DateRangeFilter::apply($orderQuery, 'created_at', 'custom', $dateFromInput, $dateToInput);
        } else {
            $resolvedDate = DateRangeFilter::apply($orderQuery, 'created_at', DateRangeFilter::DEFAULT_PRESET, null, null);
        }

        $dateFrom = $resolvedDate['date_from'] ?: now(PaymentService::getTimezone())->startOfMonth()->toDateString();
        $dateTo = $resolvedDate['date_to'] ?: now(PaymentService::getTimezone())->toDateString();

        $orders = $orderQuery->get();

        $uniquePatientsCount = $orders->pluck('patient_id')->unique()->count();
        $totalTestAmount = (float) $orders->sum('net_amount');

        $totalIncentiveEarned = (float) $orders->sum(function ($o) use ($partner) {
            $ref = $o->referrals->firstWhere('partner_id', $partner->id);
            return $ref ? (float) $ref->commission_amount : 0.0;
        });

        $utcStart = $resolvedDate['utc_start'] ?? null;
        $utcEnd = $resolvedDate['utc_end'] ?? null;

        $periodSetQuery = ReferralSettlement::where('partner_id', $partner->id)
            ->where('status', 'posted');
        if ($utcStart && $utcEnd) {
            $periodSetQuery->whereBetween('created_at', [$utcStart, $utcEnd]);
        } elseif ($utcStart) {
            $periodSetQuery->where('created_at', '>=', $utcStart);
        } elseif ($utcEnd) {
            $periodSetQuery->where('created_at', '<=', $utcEnd);
        }
        $previouslySettled = (float) $periodSetQuery->sum('amount');

        $cumRefQuery = Referral::where('partner_id', $partner->id)
            ->where('settlement_status', '!=', 'cancelled');
        if ($utcEnd) {
            $cumRefQuery->where('created_at', '<=', $utcEnd);
        }
        $cumAccrued = (float) $cumRefQuery->sum('commission_amount');

        $cumSetQuery = ReferralSettlement::where('partner_id', $partner->id)
            ->where('status', 'posted');
        if ($utcEnd) {
            $cumSetQuery->where('created_at', '<=', $utcEnd);
        }
        $cumSettled = (float) $cumSetQuery->sum('amount');

        $hasCommission = $partner->has_commission_configured || $totalIncentiveEarned > 0 || $cumAccrued > 0 || $cumSettled > 0;
        $outstandingIncentive = $hasCommission ? max(0.0, round($cumAccrued - $cumSettled, 2)) : 0.0;

        $formattedPeriod = ($resolvedDate['preset'] ?? '') === 'all'
            ? 'All Time (up to ' . Carbon::parse($dateTo)->format('d-M-Y') . ')'
            : date('d-M-Y', strtotime($dateFrom)) . ' to ' . date('d-M-Y', strtotime($dateTo));

        $pdf = Pdf::loadView('pdf.referral_statement', compact(
            'partner',
            'orders',
            'dateFrom',
            'dateTo',
            'formattedPeriod',
            'uniquePatientsCount',
            'totalTestAmount',
            'hasCommission',
            'totalIncentiveEarned',
            'previouslySettled',
            'outstandingIncentive'
        ))->setPaper('a4', 'portrait');

        $sanitizedName = Str::slug($partner->name) ?: 'Partner';
        $fromStr = date('d-M-Y', strtotime($dateFrom));
        $toStr = date('d-M-Y', strtotime($dateTo));
        $filename = "Referral-Incentive-Statement-{$sanitizedName}-{$fromStr}-to-{$toStr}.pdf";

        return $pdf->stream($filename);
    }

    public function partnerCreate()
    {
        $this->authorize('referrals.manage');
        return redirect()->route('partners.index', ['register' => 1]);
    }

    public function partnerStore(Request $request)
    {
        $this->authorize('referrals.manage');

        $validated = $request->validate([
            'partner_type_id' => 'required|exists:referral_partner_types,id',
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'mobile' => 'required|string|max:15',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
        ]);

        $normalizedName = mb_strtolower(trim($validated['name']));
        $trimmedMobile = trim($validated['mobile']);

        // Smart duplicate check: warn only when name matches along with type or mobile;
        // do not block distinct partners sharing a clinic/hospital phone or email.
        if (!$request->boolean('confirm_duplicate')) {
            $existing = ReferralPartner::whereRaw('LOWER(TRIM(name)) = ?', [$normalizedName])
                ->where(function ($q) use ($validated, $trimmedMobile) {
                    $q->where('partner_type_id', $validated['partner_type_id'])
                      ->orWhere('mobile', $trimmedMobile);
                })
                ->first();

            if ($existing && ($request->expectsJson() || $request->ajax())) {
                return response()->json([
                    'duplicate_warning' => true,
                    'message' => "{$existing->name} ({$existing->partner_id}) is already registered.",
                    'existing_partner' => [
                        'id' => $existing->id,
                        'partner_id' => $existing->partner_id,
                        'name' => $existing->name,
                    ],
                ], 409);
            }
        }

        $partnerId = ReferralPartnerSequence::generateNext();

        $partner = ReferralPartner::create([
            'partner_id' => $partnerId,
            'partner_type_id' => $validated['partner_type_id'],
            'name' => trim($validated['name']),
            'contact_person' => $validated['contact_person'] ?? null,
            'mobile' => $trimmedMobile,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => true,
        ]);

        $partner->load('type');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Referral Partner registered successfully with ID: ' . $partnerId,
                'partner' => $partner,
            ], 201);
        }

        return redirect()->route('partners.index')->with('success', 'Referral Partner registered successfully with ID: ' . $partnerId);
    }

    public function partnerEdit($id)
    {
        $this->authorize('referrals.manage');

        $partner = ReferralPartner::with(['type', 'activeIncentiveRule'])->findOrFail($id);
        $types = ReferralPartnerType::where('is_active', true)->get();

        return view('referrals.partner_edit', compact('partner', 'types'));
    }

    public function partnerUpdate(Request $request, $id)
    {
        $this->authorize('referrals.manage');

        $partner = ReferralPartner::findOrFail($id);

        $request->validate([
            'partner_type_id' => 'required|exists:referral_partner_types,id',
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'mobile' => 'required|string|max:15',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'is_active' => 'required|boolean',
            'commission_enabled' => 'nullable|boolean',
            'incentive_type' => 'required_if:commission_enabled,1|in:percentage,flat',
            'incentive_value' => 'required_if:commission_enabled,1|nullable|numeric|min:0.01',
            'valid_from' => 'required_if:commission_enabled,1|nullable|date',
        ]);

        $partner->update([
            'partner_type_id' => $request->partner_type_id,
            'name' => $request->name,
            'contact_person' => $request->contact_person,
            'mobile' => $request->mobile,
            'email' => $request->email,
            'address' => $request->address,
            'is_active' => $request->boolean('is_active'),
        ]);

        // Handle commission configuration safely without retroactive recalculation
        if ($request->boolean('commission_enabled')) {
            $effectiveDate = $request->input('valid_from', date('Y-m-d'));
            
            // Deactivate previous active rules with valid_to set before the new effective date
            $partner->incentiveRules()->where('is_active', true)->update([
                'is_active' => false,
                'valid_to' => \Carbon\Carbon::parse($effectiveDate)->subDay()->toDateString(),
            ]);

            // Create new effective incentive rule
            \App\Models\IncentiveRule::create([
                'partner_id' => $partner->id,
                'test_id' => null,
                'incentive_type' => $request->incentive_type,
                'incentive_value' => $request->incentive_value,
                'valid_from' => $effectiveDate,
                'is_active' => true,
            ]);
        } else {
            // Disable commission configuration moving forward
            $partner->incentiveRules()->where('is_active', true)->update([
                'is_active' => false,
                'valid_to' => date('Y-m-d'),
            ]);
        }

        return redirect()->route('partners.index')->with('success', 'Referral Partner details and commission configuration updated successfully.');
    }

    public function partnerDestroy(Request $request, $id)
    {
        $this->authorize('referrals.manage');

        $partner = ReferralPartner::findOrFail($id);

        // System master walk-in partner protection
        if ($partner->id === 1 || strtolower(trim($partner->name)) === 'self') {
            $msg = "System default referral partner 'Self' is required for internal operations and cannot be deleted.";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->route('partners.index')->with('error', $msg);
        }

        // Check referential integrity with lab orders, referrals, and settlements
        $hasOrders = \App\Models\LabOrder::where('referral_partner_id', $partner->id)
            ->orWhere('secondary_referral_partner_id', $partner->id)
            ->exists();
        $hasReferrals = $partner->referrals()->exists();
        $hasSettlements = $partner->settlements()->exists();

        if ($hasOrders || $hasReferrals || $hasSettlements) {
            $dependencies = [];
            if ($hasOrders) $dependencies[] = 'associated patient lab orders';
            if ($hasReferrals) $dependencies[] = 'commission referral records';
            if ($hasSettlements) $dependencies[] = 'payout settlements';

            $msg = "Cannot delete referral partner '{$partner->name}' because they have linked historical records (" . implode(', ', $dependencies) . "). Please deactivate the partner instead.";

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->route('partners.index')->with('error', $msg);
        }

        $partnerName = $partner->name;
        $partnerId = $partner->partner_id;

        DB::transaction(function () use ($partner) {
            $partner->incentiveRules()->delete();
            $partner->delete();
        });

        if (function_exists('activity')) {
            activity('referrals')
                ->causedBy(Auth::user())
                ->withProperties(['partner_id' => $partnerId, 'name' => $partnerName])
                ->log("Administrator deleted unreferenced referral partner {$partnerName} ({$partnerId})");
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => "Referral partner '{$partnerName}' deleted successfully."]);
        }

        return redirect()->route('partners.index')->with('success', "Referral partner '{$partnerName}' deleted successfully.");
    }

    protected function buildFilteredSettlementQuery(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));
        $partnerId = $request->input('partner_id', 'all');
        $paymentMethod = $request->input('payment_method', 'all');
        $status = $request->input('status', 'all');

        $dateRangeInput = $request->input('date_range', DateRangeFilter::DEFAULT_PRESET);
        $dateFromInput = $request->input('date_from');
        $dateToInput = $request->input('date_to');

        $query = ReferralSettlement::with([
            'partner.type',
            'creator',
            'voider',
            'items.referral.labOrder.patient',
        ]);

        $resolvedDate = DateRangeFilter::apply($query, 'created_at', $dateRangeInput, $dateFromInput, $dateToInput);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('settlement_number', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhereHas('partner', function ($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%")
                         ->orWhere('partner_id', 'like', "%{$search}%");
                  });
            });
        }

        if ($partnerId && $partnerId !== 'all') {
            $query->where('partner_id', $partnerId);
        }

        if ($paymentMethod && $paymentMethod !== 'all') {
            $query->where('payment_method', $paymentMethod);
        }

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        $allowedSorts = ['created_at', 'amount', 'settlement_number'];
        $sortBy = in_array($request->input('sort_by'), $allowedSorts, true) ? $request->input('sort_by') : 'created_at';
        $sortDir = $request->input('sort_dir') === 'asc' ? 'asc' : 'desc';

        $filters = [
            'search' => $search,
            'partner_id' => $partnerId,
            'payment_method' => $paymentMethod,
            'status' => $status,
            'date_range' => $resolvedDate['preset'],
            'date_from' => $resolvedDate['date_from'],
            'date_to' => $resolvedDate['date_to'],
            'resolved_date' => $resolvedDate,
        ];

        return [$query, $filters, $sortBy, $sortDir];
    }

    protected function computeOutstandingDuesData(array $resolvedDate, array $filters): array
    {
        $utcEnd = $resolvedDate['utc_end'] ?? null;
        $partnerFilter = ($filters['partner_id'] ?? 'all') !== 'all' ? (int) $filters['partner_id'] : null;
        $search = trim((string) ($filters['search'] ?? ''));

        $accQuery = Referral::where('settlement_status', '!=', 'cancelled');
        if ($utcEnd) {
            $accQuery->where('created_at', '<=', $utcEnd);
        }
        if ($partnerFilter) {
            $accQuery->where('partner_id', $partnerFilter);
        }
        $accByPartner = $accQuery->selectRaw('partner_id, SUM(commission_amount) as total')
            ->groupBy('partner_id')
            ->pluck('total', 'partner_id');

        $setQuery = ReferralSettlement::where('status', 'posted');
        if ($utcEnd) {
            $setQuery->where('created_at', '<=', $utcEnd);
        }
        if ($partnerFilter) {
            $setQuery->where('partner_id', $partnerFilter);
        }
        $setByPartner = $setQuery->selectRaw('partner_id, SUM(amount) as total')
            ->groupBy('partner_id')
            ->pluck('total', 'partner_id');

        $partnerIds = $accByPartner->keys()->merge($setByPartner->keys())->unique()->values();
        if ($partnerIds->isEmpty()) {
            return [
                'outstandingCommission' => 0.0,
                'partnersWithDues' => 0,
                'partners' => collect(),
            ];
        }

        $partnersQuery = ReferralPartner::with('type')->whereIn('id', $partnerIds);
        if ($search !== '') {
            $partnersQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('partner_id', 'like', "%{$search}%");
            });
        }
        $partners = $partnersQuery->get();

        $totalOutstanding = 0.0;
        $partnersWithDuesCount = 0;
        $duePartners = collect();

        foreach ($partners as $p) {
            $acc = round((float) ($accByPartner[$p->id] ?? 0), 2);
            $set = round((float) ($setByPartner[$p->id] ?? 0), 2);
            $due = max(0.0, round($acc - $set, 2));
            if ($due > 0.005) {
                $p->due_metrics = [
                    'commission_accrued' => $acc,
                    'settled_amount' => $set,
                    'outstanding_due' => $due,
                ];
                $duePartners->push($p);
                $totalOutstanding += $due;
                $partnersWithDuesCount++;
            }
        }

        $duePartners = $duePartners->sortByDesc(fn($p) => $p->due_metrics['outstanding_due'])->values();

        return [
            'outstandingCommission' => round($totalOutstanding, 2),
            'partnersWithDues' => $partnersWithDuesCount,
            'partners' => $duePartners,
        ];
    }

    protected function computeSettlementDashboardKpis(Builder $filteredQuery, array $resolvedDate, array $filters): array
    {
        $totalSettled = round((float) (clone $filteredQuery)->where('status', 'posted')->sum('amount'), 2);
        $settlementTransactions = (int) (clone $filteredQuery)->count();
        $duesData = $this->computeOutstandingDuesData($resolvedDate, $filters);

        return [
            'totalSettled' => $totalSettled,
            'outstandingCommission' => $duesData['outstandingCommission'],
            'settlementTransactions' => $settlementTransactions,
            'partnersWithDues' => $duesData['partnersWithDues'],
            'duePartners' => $duesData['partners'],
        ];
    }

    protected function buildSettlementFilterSummary(array $filters): string
    {
        $parts = [DateRangeFilter::summaryLabel($filters['resolved_date'])];
        if (($filters['payment_method'] ?? 'all') !== 'all') {
            $parts[] = 'Mode: ' . ucwords(str_replace('_', ' ', $filters['payment_method']));
        }
        if (($filters['status'] ?? 'all') !== 'all') {
            $parts[] = 'Status: ' . ucfirst($filters['status']);
        }
        if (!empty($filters['search'])) {
            $parts[] = 'Search: "' . $filters['search'] . '"';
        }
        return implode(' | ', $parts);
    }

    public function settlementIndex(Request $request)
    {
        $this->authorize('referrals.view');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredSettlementQuery($request);
        $kpiResult = $this->computeSettlementDashboardKpis($query, $filters['resolved_date'], $filters);

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 20, 50, 100], true)) {
            $perPage = 15;
        }

        $settlements = $query->orderBy($sortBy, $sortDir)
            ->orderBy('id', $sortDir)
            ->paginate($perPage)
            ->withQueryString();

        $duePartners = $kpiResult['duePartners'];
        $kpis = [
            'totalSettled' => $kpiResult['totalSettled'],
            'outstandingCommission' => $kpiResult['outstandingCommission'],
            'settlementTransactions' => $kpiResult['settlementTransactions'],
            'partnersWithDues' => $kpiResult['partnersWithDues'],
        ];

        if ($request->ajax() || $request->input('ajax') == 1) {
            $html = view('referrals.partials.settlements_table', compact('settlements', 'sortBy', 'sortDir'))->render();
            $outstandingHtml = view('referrals.partials.settlements_outstanding_table', compact('duePartners'))->render();

            return response()->json([
                'html' => $html,
                'outstandingHtml' => $outstandingHtml,
                'kpis' => $kpis,
                'totalCount' => $settlements->total(),
                'outstandingCount' => $duePartners->count(),
            ]);
        }

        $partners = ReferralPartner::where('is_active', true)->orderBy('name')->get();

        return view('referrals.settlements_list', compact(
            'settlements',
            'duePartners',
            'partners',
            'kpis',
            'filters',
            'perPage',
            'sortBy',
            'sortDir'
        ));
    }

    public function settlementPartnerSearch(Request $request)
    {
        $this->authorize('referrals.manage');

        $term = trim((string) $request->input('q', ''));
        $query = ReferralPartner::with('type')->where('is_active', true);

        if ($term !== '') {
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('partner_id', 'like', "%{$term}%")
                  ->orWhere('mobile', 'like', "%{$term}%");
            });
        }

        $partners = $query->orderBy('name')->limit(25)->get();

        $results = $partners->map(function (ReferralPartner $p) {
            $due = round((float) $p->total_outstanding_due, 2);
            return [
                'id' => $p->id,
                'text' => "{$p->name} ({$p->partner_id}) — Due: ₹" . number_format($due, 2),
                'name' => $p->name,
                'partner_id' => $p->partner_id,
                'type' => $p->type?->name ?? 'Partner',
                'outstanding_due' => $due,
            ];
        })->values();

        return response()->json(['results' => $results]);
    }

    public function settlementPartnerSummary(Request $request, $partnerId)
    {
        $this->authorize('referrals.manage');

        $partner = ReferralPartner::with('type')->findOrFail($partnerId);

        $accrued = round((float) Referral::where('partner_id', $partner->id)
            ->where('settlement_status', '!=', 'cancelled')
            ->sum('commission_amount'), 2);

        $settled = round((float) ReferralSettlement::where('partner_id', $partner->id)
            ->where('status', 'posted')
            ->sum('amount'), 2);

        $outstanding = max(0.0, round($accrued - $settled, 2));

        $eligibleCount = Referral::where('partner_id', $partner->id)
            ->whereIn('settlement_status', ['pending', 'partially_settled'])
            ->count();

        return response()->json([
            'partner' => [
                'id' => $partner->id,
                'partner_id' => $partner->partner_id,
                'name' => $partner->name,
                'type' => $partner->type?->name ?? 'Partner',
            ],
            'accrued_commission' => $accrued,
            'settled_amount' => $settled,
            'outstanding_due' => $outstanding,
            'eligible_referrals_count' => $eligibleCount,
        ]);
    }

    public function settlementPreviewFifo(Request $request, $partnerId)
    {
        $this->authorize('referrals.manage');

        $partner = ReferralPartner::findOrFail($partnerId);
        $amount = round((float) $request->input('amount', 0), 2);
        $tz = PaymentService::getTimezone();

        $eligibleReferrals = Referral::with(['labOrder.patient', 'activeSettlementItems'])
            ->where('partner_id', $partner->id)
            ->whereIn('settlement_status', ['pending', 'partially_settled'])
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $totalPayable = 0.0;
        $balances = [];
        foreach ($eligibleReferrals as $ref) {
            $unpaid = round((float) $ref->remaining_amount, 2);
            if ($unpaid > 0) {
                $totalPayable += $unpaid;
                $balances[$ref->id] = $unpaid;
            }
        }
        $totalPayable = round($totalPayable, 2);

        $allocations = [];
        $remainingDisbursement = $amount > 0 ? min($amount, $totalPayable) : 0.0;

        foreach ($eligibleReferrals as $ref) {
            if ($remainingDisbursement <= 0.0001) {
                break;
            }
            $unpaid = $balances[$ref->id] ?? 0.0;
            if ($unpaid <= 0.0001) {
                continue;
            }
            $allocated = round(min($remainingDisbursement, $unpaid), 2);
            $postRemaining = max(0.0, round($unpaid - $allocated, 2));
            $remainingDisbursement = round($remainingDisbursement - $allocated, 2);

            $allocations[] = [
                'referral_id' => $ref->id,
                'order_number' => $ref->labOrder?->order_number ?? ('REF-' . $ref->id),
                'patient_name' => $ref->labOrder?->patient?->name ?? '—',
                'order_date' => $ref->labOrder?->created_at?->copy()->timezone($tz)->format('d M Y') ?? '—',
                'commission_amount' => round((float) $ref->commission_amount, 2),
                'current_due' => $unpaid,
                'allocated_amount' => $allocated,
                'remaining_after' => $postRemaining,
            ];
        }

        return response()->json([
            'total_outstanding' => $totalPayable,
            'proposed_amount' => $amount,
            'exceeds_due' => $amount > $totalPayable,
            'remaining_after_payout' => max(0.0, round($totalPayable - min($amount, $totalPayable), 2)),
            'allocations' => $allocations,
        ]);
    }

    public function settlementDetails(Request $request, $id)
    {
        $this->authorize('referrals.view');

        $settlement = ReferralSettlement::with([
            'partner.type',
            'creator',
            'voider',
            'items.referral.labOrder.patient',
        ])->findOrFail($id);

        $tz = PaymentService::getTimezone();

        $items = $settlement->items->map(function ($item) use ($tz) {
            $ref = $item->referral;
            $order = $ref?->labOrder;
            return [
                'order_number' => $order?->order_number ?? '—',
                'patient_name' => $order?->patient?->name ?? '—',
                'patient_id' => $order?->patient?->patient_id ?? '—',
                'order_date' => $order?->created_at?->copy()->timezone($tz)->format('d M Y') ?? '—',
                'commission_amount' => round((float) ($ref?->commission_amount ?? 0), 2),
                'allocated_amount' => round((float) $item->allocated_amount, 2),
                'remaining_balance' => round((float) ($ref?->remaining_amount ?? 0), 2),
            ];
        })->values();

        return response()->json([
            'id' => $settlement->id,
            'settlement_number' => $settlement->settlement_number ?? ('SET-' . str_pad((string) $settlement->id, 6, '0', STR_PAD_LEFT)),
            'status' => $settlement->status,
            'amount' => round((float) $settlement->amount, 2),
            'payment_method' => ucwords(str_replace('_', ' ', (string) $settlement->payment_method)),
            'reference_number' => $settlement->reference_number ?: '—',
            'transaction_date' => $settlement->created_at->copy()->timezone($tz)->format('d M Y, h:i A'),
            'processed_by' => $settlement->creator?->name ?? 'System',
            'notes' => $settlement->notes ?: '—',
            'void_reason' => $settlement->void_reason,
            'voided_by' => $settlement->voider?->name,
            'voided_at' => $settlement->voided_at?->copy()->timezone($tz)->format('d M Y, h:i A'),
            'partner' => [
                'id' => $settlement->partner?->id,
                'name' => $settlement->partner?->name ?? '—',
                'partner_id' => $settlement->partner?->partner_id ?? '—',
                'type' => $settlement->partner?->type?->name ?? 'Partner',
            ],
            'items' => $items,
            'voucher_url' => route('settlements.voucher', $settlement->id),
            'download_url' => route('settlements.voucher', [$settlement->id, 'download' => 1]),
        ]);
    }

    public function settlementVoucherPdf(Request $request, $id)
    {
        $this->authorize('referrals.view');

        $settlement = ReferralSettlement::with([
            'partner.type',
            'creator',
            'voider',
            'items.referral.labOrder.patient',
        ])->findOrFail($id);

        $pdf = Pdf::loadView('pdf.settlement_voucher', compact('settlement'))->setPaper('a4', 'portrait');
        $number = $settlement->settlement_number ?? ('SET-' . str_pad((string) $settlement->id, 6, '0', STR_PAD_LEFT));
        $filename = "Settlement-Voucher-{$number}.pdf";

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    public function exportSettlementsPdf(Request $request)
    {
        $this->authorize('referrals.view');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredSettlementQuery($request);
        $kpiResult = $this->computeSettlementDashboardKpis($query, $filters['resolved_date'], $filters);
        $settlements = $query->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir)->get();
        $kpis = [
            'totalSettled' => $kpiResult['totalSettled'],
            'outstandingCommission' => $kpiResult['outstandingCommission'],
            'settlementTransactions' => $kpiResult['settlementTransactions'],
            'partnersWithDues' => $kpiResult['partnersWithDues'],
        ];

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildSettlementFilterSummary($filters);

        $pdf = Pdf::loadView('referrals.exports.settlements_pdf', compact(
            'settlements',
            'kpis',
            'labName',
            'exportDate',
            'filterSummary'
        ))->setPaper('a4', 'landscape');

        $filename = 'Referral_Settlements_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.pdf';
        return $pdf->download($filename);
    }

    public function exportSettlementsExcel(Request $request)
    {
        $this->authorize('referrals.view');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredSettlementQuery($request);
        $kpiResult = $this->computeSettlementDashboardKpis($query, $filters['resolved_date'], $filters);
        $settlements = $query->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir)->get();
        $kpis = [
            'totalSettled' => $kpiResult['totalSettled'],
            'outstandingCommission' => $kpiResult['outstandingCommission'],
            'settlementTransactions' => $kpiResult['settlementTransactions'],
            'partnersWithDues' => $kpiResult['partnersWithDues'],
        ];

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildSettlementFilterSummary($filters);

        $filename = 'Referral_Settlements_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.xlsx';
        return Excel::download(
            new ReferralSettlementsExport($settlements, $kpis, $labName, $exportDate, '₹', $filterSummary),
            $filename
        );
    }

    public function settlementStore(Request $request)
    {
        $this->authorize('referrals.manage');

        $validated = $request->validate([
            'partner_id' => 'required|exists:referral_partners,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,bank_transfer,UPI,cheque',
            'reference_number' => 'required_if:payment_method,bank_transfer,UPI,cheque|nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
            'idempotency_key' => 'nullable|string|max:100',
        ], [
            'reference_number.required_if' => 'Transaction reference or cheque number is required for this payment mode.',
        ]);

        $partner = ReferralPartner::findOrFail($validated['partner_id']);
        $idemKey = trim((string) ($validated['idempotency_key'] ?? ''));

        if ($idemKey !== '' && !Cache::add("settlement_idem:{$partner->id}:{$idemKey}", 1, 60)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Duplicate payout request detected. Please wait or refresh to verify the recorded settlement.',
                ], 409);
            }
            return redirect()->route('settlements.index')->with('error', 'Duplicate payout request detected.');
        }

        try {
            $settlement = \App\Services\ReferralSettlementService::settlePartner(
                $partner,
                (float) $validated['amount'],
                $validated['payment_method'],
                $validated['reference_number'] ?? null,
                $validated['notes'] ?? null,
                Auth::id()
            );

            $settlement->load(['partner', 'creator']);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Referral payout settlement recorded: ' . $settlement->settlement_number,
                    'settlement' => $settlement,
                ], 201);
            }

            return redirect()->route('settlements.index')->with('success', 'Referral payout settlement logged successfully with ID: ' . $settlement->settlement_number);
        } catch (\InvalidArgumentException $e) {
            if ($idemKey !== '') {
                Cache::forget("settlement_idem:{$partner->id}:{$idemKey}");
            }
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => ['amount' => [$e->getMessage()]],
                ], 422);
            }
            return redirect()->route('settlements.index')->with('error', $e->getMessage());
        } catch (\Exception $e) {
            if ($idemKey !== '') {
                Cache::forget("settlement_idem:{$partner->id}:{$idemKey}");
            }
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Unable to process settlement: ' . $e->getMessage(),
                ], 500);
            }
            return redirect()->route('settlements.index')->with('error', 'Unable to process settlement: ' . $e->getMessage());
        }
    }

    public function settlementVoid(Request $request, $id)
    {
        $this->authorize('referrals.manage');

        $request->validate([
            'void_reason' => 'required|string|max:500',
        ]);

        $settlement = ReferralSettlement::findOrFail($id);

        try {
            \App\Services\ReferralSettlementService::voidSettlement(
                $settlement,
                $request->void_reason,
                Auth::id()
            );

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Settlement #' . $settlement->settlement_number . ' has been voided successfully.',
                ]);
            }

            return redirect()->route('settlements.index')->with('success', 'Settlement #' . $settlement->settlement_number . ' has been voided successfully.');
        } catch (\InvalidArgumentException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
            return redirect()->route('settlements.index')->with('error', $e->getMessage());
        } catch (\Exception $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Unable to void settlement: ' . $e->getMessage()], 500);
            }
            return redirect()->route('settlements.index')->with('error', 'Unable to void settlement: ' . $e->getMessage());
        }
    }

    public function quickAdd(Request $request)
    {
        $this->authorize('referrals.manage');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'partner_type_id' => 'required|exists:referral_partner_types,id',
            'contact_person' => 'nullable|string|max:255',
            'mobile' => 'nullable|string|max:15',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
        ]);

        $partnerId = ReferralPartnerSequence::generateNext();

        $partner = ReferralPartner::firstOrCreate(
            ['name' => trim($validated['name'])],
            [
                'partner_id' => $partnerId,
                'partner_type_id' => $validated['partner_type_id'],
                'contact_person' => $validated['contact_person'] ?? null,
                'mobile' => $validated['mobile'] ?? null,
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'] ?? null,
                'is_active' => true,
            ]
        );

        $partner->load('type');

        return response()->json([
            'success' => true,
            'message' => 'Referral Partner added successfully.',
            'partner' => $partner,
        ]);
    }
}
