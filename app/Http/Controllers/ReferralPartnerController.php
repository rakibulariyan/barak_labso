<?php

namespace App\Http\Controllers;

use App\Models\DocumentSequence;
use App\Models\ReferralPartner;
use App\Models\ReferralPartnerSequence;
use App\Models\ReferralPartnerType;
use App\Models\ReferralSettlement;
use App\Models\Referral;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReferralPartnerController extends Controller
{
    public function partnerIndex(Request $request)
    {
        $this->authorize('referrals.view');

        $query = ReferralPartner::with(['type']);

        // 1. Search Query (Partner ID, Name, Contact Person, Mobile, Email)
        $search = $request->input('search');
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('partner_id', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%")
                  ->orWhere('mobile', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // 2. Partner Type Filter
        $typeId = $request->input('partner_type_id', 'all');
        if ($typeId && $typeId !== 'all') {
            $query->where('partner_type_id', $typeId);
        }

        // 3. Status Filter (is_active)
        $status = $request->input('status', 'all');
        if ($status && $status !== 'all') {
            $query->where('is_active', $status === 'active');
        }

        $perPage = (int)$request->input('per_page', 15);
        if (!in_array($perPage, [15, 25, 50, 100])) {
            $perPage = 15;
        }

        $partners = $query->with(['type', 'activeIncentiveRule'])->latest()->paginate($perPage)->withQueryString();
        $types = ReferralPartnerType::where('is_active', true)->get();

        return view('referrals.partners_list', compact('partners', 'types', 'search', 'typeId', 'status'));
    }

    public function partnerHistory(Request $request, $id)
    {
        $this->authorize('referrals.view');

        $partner = ReferralPartner::with(['type', 'activeIncentiveRule'])->findOrFail($id);

        $orderQuery = \App\Models\LabOrder::with([
            'patient',
            'orderTests.test',
            'referrals' => function ($q) use ($partner) {
                $q->where('partner_id', $partner->id);
            },
            'invoice'
        ])
        ->where(function ($q) use ($partner) {
            $q->where('referral_partner_id', $partner->id)
              ->orWhere('secondary_referral_partner_id', $partner->id);
        })
        ->where('status', '!=', 'cancelled');

        // Filter: Date Range
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        if ($dateFrom) {
            $orderQuery->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $orderQuery->whereDate('created_at', '<=', $dateTo);
        }

        // Filter: Search Patient or Order Number
        $search = $request->input('search');
        if ($search) {
            $orderQuery->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhereHas('patient', function ($pq) use ($search) {
                      $pq->where('name', 'like', "%{$search}%")
                         ->orWhere('patient_id', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        // Filter: Settlement status
        $status = $request->input('status', 'all');
        if ($status && $status !== 'all') {
            $orderQuery->whereHas('referrals', function ($rq) use ($partner, $status) {
                $rq->where('partner_id', $partner->id)->where('settlement_status', $status);
            });
        }

        $perPage = (int)$request->input('per_page', 20);
        $orders = $orderQuery->latest()->paginate($perPage)->withQueryString();

        return view('referrals.partner_history', compact('partner', 'orders', 'dateFrom', 'dateTo', 'search', 'status'));
    }

    public function partnerStatementPdf(Request $request, $id)
    {
        $this->authorize('referrals.view');

        $partner = ReferralPartner::with(['type', 'activeIncentiveRule'])->findOrFail($id);

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        // If not specified, default to start of current month to today
        if (!$dateFrom) {
            $dateFrom = now()->startOfMonth()->toDateString();
        }
        if (!$dateTo) {
            $dateTo = now()->toDateString();
        }

        $orderQuery = \App\Models\LabOrder::with([
            'patient',
            'orderTests.test',
            'referrals' => function ($q) use ($partner) {
                $q->where('partner_id', $partner->id);
            },
            'invoice'
        ])
        ->where(function ($q) use ($partner) {
            $q->where('referral_partner_id', $partner->id)
              ->orWhere('secondary_referral_partner_id', $partner->id);
        })
        ->where('status', '!=', 'cancelled')
        ->whereDate('created_at', '>=', $dateFrom)
        ->whereDate('created_at', '<=', $dateTo)
        ->orderBy('created_at', 'asc');

        $orders = $orderQuery->get();

        $uniquePatientsCount = $orders->pluck('patient_id')->unique()->count();
        $totalTestAmount = (float) $orders->sum('net_amount');
        $hasCommission = $partner->has_commission_configured;

        $totalIncentiveEarned = 0.0;
        $previouslySettled = 0.0;
        $outstandingIncentive = 0.0;

        if ($hasCommission) {
            $totalIncentiveEarned = (float) $orders->sum(function ($o) use ($partner) {
                $ref = $o->referrals->firstWhere('partner_id', $partner->id);
                return $ref ? (float) $ref->commission_amount : 0.0;
            });

            $referralIds = $orders->pluck('referrals')->flatten()->where('partner_id', $partner->id)->pluck('id');
            $previouslySettled = (float) \App\Models\ReferralSettlementItem::whereIn('referral_id', $referralIds)
                ->whereHas('settlement', fn($q) => $q->where('status', 'posted'))
                ->sum('allocated_amount');

            $outstandingIncentive = max(0, $totalIncentiveEarned - $previouslySettled);
        }

        $formattedPeriod = date('d-M-Y', strtotime($dateFrom)) . ' to ' . date('d-M-Y', strtotime($dateTo));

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
        $types = ReferralPartnerType::where('is_active', true)->get();
        return view('referrals.partner_create', compact('types'));
    }

    public function partnerStore(Request $request)
    {
        $this->authorize('referrals.manage');

        $request->validate([
            'partner_type_id' => 'required|exists:referral_partner_types,id',
            'name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'mobile' => 'required|string|max:15',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'commission_enabled' => 'nullable|boolean',
            'incentive_type' => 'nullable|in:percentage,flat',
            'incentive_value' => 'nullable|numeric|min:0.01',
            'valid_from' => 'nullable|date',
        ]);

        $partnerId = ReferralPartnerSequence::generateNext();

        $partner = ReferralPartner::create([
            'partner_id' => $partnerId,
            'partner_type_id' => $request->partner_type_id,
            'name' => $request->name,
            'contact_person' => $request->contact_person,
            'mobile' => $request->mobile,
            'email' => $request->email,
            'address' => $request->address,
            'is_active' => true,
        ]);

        // Optional initial commission configuration
        if ($request->filled('commission_enabled') && $request->boolean('commission_enabled') && $request->filled('incentive_value')) {
            \App\Models\IncentiveRule::create([
                'partner_id' => $partner->id,
                'test_id' => null,
                'incentive_type' => $request->input('incentive_type', 'percentage'),
                'incentive_value' => $request->input('incentive_value'),
                'valid_from' => $request->input('valid_from', date('Y-m-d')),
                'is_active' => true,
            ]);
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

    public function settlementIndex()
    {
        $this->authorize('referrals.view');
        $partners = ReferralPartner::where('is_active', true)->get();
        $settlements = ReferralSettlement::with([
            'partner',
            'creator',
            'voider',
            'items.referral.labOrder.patient',
        ])->latest()->get();
        return view('referrals.settlements_list', compact('settlements', 'partners'));
    }

    public function settlementStore(Request $request)
    {
        $this->authorize('referrals.manage');

        $request->validate([
            'partner_id' => 'required|exists:referral_partners,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string|max:50',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $partner = ReferralPartner::findOrFail($request->partner_id);

        try {
            $settlement = \App\Services\ReferralSettlementService::settlePartner(
                $partner,
                (float) $request->amount,
                $request->payment_method,
                $request->reference_number,
                $request->notes,
                Auth::id()
            );

            return redirect()->route('settlements.index')->with('success', 'Referral payout settlement logged successfully with ID: ' . $settlement->settlement_number);
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('settlements.index')->with('error', $e->getMessage());
        } catch (\Exception $e) {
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

            return redirect()->route('settlements.index')->with('success', 'Settlement #' . $settlement->settlement_number . ' has been voided successfully.');
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('settlements.index')->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return redirect()->route('settlements.index')->with('error', 'Unable to void settlement: ' . $e->getMessage());
        }
    }

    public function quickAdd(Request $request)
    {
        $this->authorize('referrals.manage');

        $request->validate([
            'name' => 'required|string|max:255',
            'partner_type_id' => 'required|exists:referral_partner_types,id',
        ]);

        $partnerId = ReferralPartnerSequence::generateNext();

        $partner = ReferralPartner::firstOrCreate(
            ['name' => $request->name],
            [
                'partner_id' => $partnerId,
                'partner_type_id' => $request->partner_type_id,
                'is_active' => true,
            ]
        );

        $partner->load('type');

        return response()->json([
            'success' => true,
            'partner' => $partner,
        ]);
    }
}
