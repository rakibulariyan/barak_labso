<?php

namespace App\Http\Controllers;

use App\Models\DocumentSequence;
use App\Models\ReferralPartner;
use App\Models\ReferralPartnerType;
use App\Models\ReferralSettlement;
use App\Models\Referral;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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

        $partners = $query->latest()->paginate($perPage)->withQueryString();
        $types = ReferralPartnerType::where('is_active', true)->get();

        return view('referrals.partners_list', compact('partners', 'types', 'search', 'typeId', 'status'));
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
        ]);

        $partnerId = DocumentSequence::generateNext('partner', 'REF');

        ReferralPartner::create([
            'partner_id' => $partnerId,
            'partner_type_id' => $request->partner_type_id,
            'name' => $request->name,
            'contact_person' => $request->contact_person,
            'mobile' => $request->mobile,
            'email' => $request->email,
            'address' => $request->address,
            'is_active' => true,
        ]);

        return redirect()->route('partners.index')->with('success', 'Referral Partner registered successfully with ID: ' . $partnerId);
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

        $partnerId = DocumentSequence::generateNext('partner', 'REF');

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
