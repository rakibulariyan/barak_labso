<?php

namespace App\Http\Controllers;

use App\Models\CollectionCentre;
use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CollectionCentreController extends Controller
{
    private function manage(): void { abort_unless(auth()->user()->hasPermission('collection_centres.manage'), 403); }
    public function dashboard(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('collection_centres.view'), 403);
        [$from, $to] = $this->dates($request);
        $orders = LabOrder::query()->whereBetween(DB::raw('COALESCE(lab_orders.registered_at, lab_orders.created_at)'), [$from, $to]);
        $this->scope($orders);
        $centreId = $request->integer('collection_centre_id') ?: null;
        if ($centreId) {
            \App\Services\CollectionCentreAccess::assertCentre($centreId);
            $orders->where('collection_centre_id', $centreId);
        }

        $isCc = \App\Services\CollectionCentreAccess::isCcUser();
        $ccId = \App\Services\CollectionCentreAccess::id();

        $centresQuery = CollectionCentre::where('is_active', true)->orderBy('name');
        if ($isCc) {
            $centresQuery->where('id', $ccId);
        }
        $centres = $centresQuery->get();

        $activeOrders = (clone $orders)->where('lab_orders.status', '!=', 'cancelled');

        return view('collection_centres.dashboard', [
            'centres' => $centres,
            'selectedCentre' => $centreId,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'totalCentres' => $isCc ? ($ccId ? 1 : 0) : CollectionCentre::count(),
            'activeCentres' => $isCc ? ($centres->count()) : CollectionCentre::where('is_active', true)->count(),
            'registrations' => (clone $orders)->count(),
            'orders' => (clone $orders)->count(),
            'pending' => (clone $orders)->whereNotIn('status', ['released', 'cancelled'])->count(),
            'released' => (clone $orders)->where('status', 'released')->count(),
            'billing' => round((float) (clone $activeOrders)->sum('net_amount'), 2),
            'outstanding' => round((float) (clone $activeOrders)
                ->join('invoices', 'invoices.lab_order_id', '=', 'lab_orders.id')
                ->sum('invoices.amount_due'), 2),
            'byCentre' => (clone $orders)->select('collection_centre_id', DB::raw('count(*) as total'))->groupBy('collection_centre_id')->with('collectionCentre')->get(),
        ]);
    }
    public function index(Request $request)
    {
        $this->manage();
        $query = CollectionCentre::withCount(['labOrders', 'users'])->withTrashed();
        if ($request->filled('q')) $query->where(fn($q) => $q->where('name', 'like', '%'.$request->q.'%')->orWhere('code', 'like', '%'.$request->q.'%')->orWhere('mobile', 'like', '%'.$request->q.'%'));
        if ($request->status === 'active') $query->where('is_active', true)->whereNull('deleted_at');
        if ($request->status === 'inactive') $query->where('is_active', false)->whereNull('deleted_at');
        return view('collection_centres.index', ['centres' => $query->latest()->paginate(15)->withQueryString(), 'total' => CollectionCentre::count(), 'active' => CollectionCentre::where('is_active', true)->count(), 'inactive' => CollectionCentre::where('is_active', false)->count(), 'users' => User::where('account_type', 'collection_centre')->count()]);
    }
    public function store(Request $request)
    {
        $this->manage();
        $data = $this->validated($request); $centre = CollectionCentre::create($data);
        return $request->expectsJson() ? response()->json(['success' => true, 'centre' => $centre]) : back()->with('success', 'Collection centre created.');
    }
    public function update(Request $request, CollectionCentre $collectionCentre)
    {
        $this->manage(); $collectionCentre->update($this->validated($request, $collectionCentre));
        return back()->with('success', 'Collection centre updated.');
    }
    public function show(CollectionCentre $collectionCentre)
    {
        abort_unless(auth()->user()->hasPermission('collection_centres.view'), 403);
        \App\Services\CollectionCentreAccess::assertCentre($collectionCentre->id);
        $collectionCentre->load(['users' => fn($q) => $q->where('account_type', 'collection_centre')]);
        $orders = $collectionCentre->labOrders()->with('invoice')->latest()->paginate(10);
        return view('collection_centres.show', compact('collectionCentre', 'orders'));
    }
    public function toggle(CollectionCentre $collectionCentre) { $this->manage(); $collectionCentre->update(['is_active' => !$collectionCentre->is_active]); return back()->with('success', 'Centre status updated.'); }
    public function destroy(CollectionCentre $collectionCentre) { $this->manage(); if ($collectionCentre->labOrders()->exists() || $collectionCentre->users()->exists()) return back()->with('error', 'This centre has linked orders or users. Deactivate it instead.'); $collectionCentre->delete(); return back()->with('success', 'Collection centre archived.'); }
    private function validated(Request $request, ?CollectionCentre $centre = null): array { return $request->validate(['name' => 'required|string|max:255', 'contact_person' => 'nullable|string|max:255', 'mobile' => 'nullable|string|max:30', 'alternative_mobile' => 'nullable|string|max:30', 'email' => 'nullable|email|max:255', 'state' => 'nullable|string|max:100', 'district' => 'nullable|string|max:100', 'police_station' => 'nullable|string|max:100', 'pincode' => 'nullable|string|max:20', 'address' => 'nullable|string', 'is_active' => 'sometimes|boolean']); }
    private function dates(Request $r): array
    {
        $tz = \App\Services\PaymentService::getTimezone();
        $today = \Carbon\Carbon::now($tz)->toDateString();
        $from = \Carbon\Carbon::parse($r->input('from', $today), $tz)->startOfDay()->utc();
        $to = \Carbon\Carbon::parse($r->input('to', $today), $tz)->endOfDay()->utc();
        return [$from, $to];
    }
    private function scope($query): void { if (\App\Services\CollectionCentreAccess::isCcUser()) $query->where('collection_centre_id', \App\Services\CollectionCentreAccess::id()); }
}
