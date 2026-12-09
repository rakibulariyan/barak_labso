<?php

namespace App\Http\Controllers;

use App\Exports\SupplierHistoryExport;
use App\Exports\SuppliersExport;
use App\Models\InventoryBatch;
use App\Models\InventoryCategory;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\PaymentService;
use App\Support\DateRangeFilter;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class SupplierController extends Controller
{
    /**
     * Centralized supplier creation helper shared by Suppliers Directory and Quick Add Supplier.
     */
    public static function registerSupplierRecord(array $data): Supplier
    {
        $name = trim((string) ($data['name'] ?? ''));
        $gstin = isset($data['gstin']) && trim((string) $data['gstin']) !== ''
            ? strtoupper(trim((string) $data['gstin']))
            : null;

        if (Supplier::whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])->exists()) {
            throw ValidationException::withMessages([
                'name' => ['A supplier with this name already exists.'],
            ]);
        }

        if ($gstin && Supplier::whereRaw('UPPER(TRIM(gstin)) = ?', [$gstin])->exists()) {
            throw ValidationException::withMessages([
                'gstin' => ['A supplier with this GSTIN is already registered.'],
            ]);
        }

        $categories = [];
        if (! empty($data['categories']) && is_array($data['categories'])) {
            $categories = array_values(array_unique(array_filter(array_map('trim', $data['categories']))));
        } elseif (! empty($data['supplier_category'])) {
            $categories = [trim((string) $data['supplier_category'])];
        }

        $primaryCategory = $categories[0] ?? null;
        $addressParts = array_filter([
            trim((string) ($data['street_address'] ?? '')),
            trim((string) ($data['city'] ?? '')),
            trim((string) ($data['district'] ?? '')),
            trim((string) ($data['state'] ?? '')),
            trim((string) ($data['pin_code'] ?? '')),
        ]);
        $formattedAddress = ! empty($addressParts)
            ? implode(', ', $addressParts)
            : (isset($data['address']) ? trim((string) $data['address']) : null);

        $supplier = Supplier::create([
            'supplier_code' => Supplier::generateNextCode(),
            'name' => $name,
            'supplier_category' => $primaryCategory,
            'categories' => ! empty($categories) ? $categories : null,
            'contact_person' => isset($data['contact_person']) ? trim((string) $data['contact_person']) ?: null : null,
            'mobile' => isset($data['mobile']) ? trim((string) $data['mobile']) ?: null : null,
            'alternate_mobile' => isset($data['alternate_mobile']) ? trim((string) $data['alternate_mobile']) ?: null : null,
            'email' => isset($data['email']) ? trim((string) $data['email']) ?: null : null,
            'street_address' => isset($data['street_address']) ? trim((string) $data['street_address']) ?: null : null,
            'state' => isset($data['state']) ? trim((string) $data['state']) ?: null : null,
            'district' => isset($data['district']) ? trim((string) $data['district']) ?: null : null,
            'city' => isset($data['city']) ? trim((string) $data['city']) ?: null : null,
            'pin_code' => isset($data['pin_code']) ? trim((string) $data['pin_code']) ?: null : null,
            'address' => $formattedAddress ?: null,
            'gstin' => $gstin,
            'notes' => isset($data['notes']) ? trim((string) $data['notes']) ?: null : null,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
        ]);

        if (function_exists('activity') && Auth::check()) {
            activity('inventory')->performedOn($supplier)->causedBy(Auth::user())->log('Registered supplier ' . $supplier->supplier_code . ' (' . $supplier->name . ')');
        }

        return $supplier;
    }

    protected function buildFilteredSupplierQuery(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));
        $category = trim((string) $request->input('category', 'all'));
        $status = trim((string) $request->input('status', 'all'));
        $city = trim((string) $request->input('city', 'all'));

        $query = Supplier::query()
            ->withCount('purchases')
            ->withSum('purchases as lifetime_purchase_value', 'total_cost')
            ->withMax('purchases as last_purchase_date', 'purchase_date');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('supplier_code', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('alternate_mobile', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('gstin', 'like', "%{$search}%");
            });
        }

        if ($category !== '' && $category !== 'all') {
            $query->where(function ($q) use ($category) {
                $q->where('supplier_category', $category)
                    ->orWhereJsonContains('categories', $category);
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($city !== '' && $city !== 'all') {
            $query->where('city', $city);
        }

        $allowedSorts = ['name', 'supplier_code', 'purchases_count', 'lifetime_purchase_value', 'last_purchase_date', 'is_active'];
        $sortBy = in_array($request->input('sort_by'), $allowedSorts, true) ? $request->input('sort_by') : 'name';
        $sortDir = $request->input('sort_dir') === 'desc' ? 'desc' : 'asc';

        $filters = [
            'search' => $search,
            'category' => $category,
            'status' => $status,
            'city' => $city,
        ];

        return [$query, $filters, $sortBy, $sortDir];
    }

    protected function computeSupplierKpis($filteredQuery): array
    {
        $totalSuppliers = (int) (clone $filteredQuery)->count();
        $activeSuppliers = (int) (clone $filteredQuery)->where('is_active', true)->count();
        $inactiveSuppliers = (int) (clone $filteredQuery)->where('is_active', false)->count();

        $supplierIds = (clone $filteredQuery)->select('suppliers.id');
        $totalPurchaseValue = round((float) Purchase::whereIn('supplier_id', $supplierIds)->sum('total_cost'), 2);

        return [
            'totalSuppliers' => $totalSuppliers,
            'activeSuppliers' => $activeSuppliers,
            'inactiveSuppliers' => $inactiveSuppliers,
            'totalPurchaseValue' => $totalPurchaseValue,
        ];
    }

    protected function buildSupplierFilterSummary(array $filters): string
    {
        $parts = [];
        if (($filters['category'] ?? 'all') !== 'all') {
            $parts[] = 'Category: ' . $filters['category'];
        }
        if (($filters['status'] ?? 'all') !== 'all') {
            $parts[] = 'Status: ' . ucfirst($filters['status']);
        }
        if (($filters['city'] ?? 'all') !== 'all') {
            $parts[] = 'City: ' . $filters['city'];
        }
        if (! empty($filters['search'])) {
            $parts[] = 'Search: "' . $filters['search'] . '"';
        }

        return implode(' | ', $parts);
    }

    public function index(Request $request)
    {
        $this->authorize('inventory.view');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredSupplierQuery($request);
        $kpis = $this->computeSupplierKpis($query);

        $perPage = (int) $request->input('per_page', 15);
        if (! in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $suppliers = $query->orderBy($sortBy, $sortDir)
            ->orderBy('id', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        if ($request->ajax() || $request->input('ajax') == 1) {
            return response()->json([
                'html' => view('inventory.partials.suppliers_table', compact('suppliers', 'sortBy', 'sortDir'))->render(),
                'kpis' => $kpis,
                'totalCount' => $suppliers->total(),
            ]);
        }

        $categories = Supplier::CATEGORIES;
        $cities = Supplier::whereNotNull('city')->where('city', '!=', '')->distinct()->orderBy('city')->pluck('city');

        return view('inventory.suppliers_list', compact(
            'suppliers',
            'categories',
            'cities',
            'kpis',
            'filters',
            'perPage',
            'sortBy',
            'sortDir'
        ));
    }

    public function search(Request $request)
    {
        $this->authorize('inventory.purchase');

        $term = trim((string) $request->input('q', ''));
        $query = Supplier::active();

        if ($term !== '') {
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('supplier_code', 'like', "%{$term}%")
                    ->orWhere('mobile', 'like', "%{$term}%")
                    ->orWhere('city', 'like', "%{$term}%");
            });
        }

        $results = $query->orderBy('name')->limit(30)->get()->map(fn (Supplier $s) => [
            'id' => $s->id,
            'text' => $s->supplier_code ? "{$s->name} ({$s->supplier_code})" : $s->name,
            'name' => $s->name,
            'supplier_code' => $s->supplier_code,
        ])->values();

        return response()->json(['results' => $results]);
    }

    public function store(Request $request)
    {
        $this->authorize('inventory.purchase');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'supplier_category' => 'nullable|string|max:120',
            'categories' => 'nullable|array',
            'categories.*' => 'string|max:100',
            'gstin' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/i'],
            'contact_person' => 'nullable|string|max:255',
            'mobile' => ['required', 'string', 'max:15', 'regex:/^[0-9+\-\s]{7,15}$/'],
            'alternate_mobile' => ['nullable', 'string', 'max:15', 'regex:/^[0-9+\-\s]{7,15}$/'],
            'email' => 'nullable|email|max:255',
            'street_address' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'pin_code' => ['nullable', 'string', 'max:10', 'regex:/^[0-9]{6}$/'],
            'notes' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ], [
            'gstin.regex' => 'Enter a valid 15-character GSTIN (e.g., 18AABCU9603R1ZM).',
            'mobile.regex' => 'Enter a valid mobile number (7–15 digits).',
            'alternate_mobile.regex' => 'Enter a valid alternate mobile number (7–15 digits).',
            'pin_code.regex' => 'Enter a valid 6-digit PIN code.',
        ]);

        $supplier = self::registerSupplierRecord($validated);

        return response()->json([
            'success' => true,
            'message' => 'Supplier registered successfully (' . $supplier->supplier_code . ').',
            'supplier' => $supplier,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $this->authorize('inventory.purchase');

        $supplier = Supplier::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'supplier_category' => 'nullable|string|max:120',
            'categories' => 'nullable|array',
            'categories.*' => 'string|max:100',
            'gstin' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/i'],
            'contact_person' => 'nullable|string|max:255',
            'mobile' => ['required', 'string', 'max:15', 'regex:/^[0-9+\-\s]{7,15}$/'],
            'alternate_mobile' => ['nullable', 'string', 'max:15', 'regex:/^[0-9+\-\s]{7,15}$/'],
            'email' => 'nullable|email|max:255',
            'street_address' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'pin_code' => ['nullable', 'string', 'max:10', 'regex:/^[0-9]{6}$/'],
            'notes' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ], [
            'gstin.regex' => 'Enter a valid 15-character GSTIN (e.g., 18AABCU9603R1ZM).',
            'mobile.regex' => 'Enter a valid mobile number (7–15 digits).',
            'alternate_mobile.regex' => 'Enter a valid alternate mobile number (7–15 digits).',
            'pin_code.regex' => 'Enter a valid 6-digit PIN code.',
        ]);

        $name = trim($validated['name']);
        if (Supplier::where('id', '!=', $supplier->id)->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])->exists()) {
            throw ValidationException::withMessages(['name' => ['Another supplier with this name already exists.']]);
        }

        $gstin = ! empty($validated['gstin']) ? strtoupper(trim($validated['gstin'])) : null;
        if ($gstin && Supplier::where('id', '!=', $supplier->id)->whereRaw('UPPER(TRIM(gstin)) = ?', [$gstin])->exists()) {
            throw ValidationException::withMessages(['gstin' => ['Another supplier with this GSTIN is already registered.']]);
        }

        $categories = [];
        if (! empty($validated['categories']) && is_array($validated['categories'])) {
            $categories = array_values(array_unique(array_filter(array_map('trim', $validated['categories']))));
        } elseif (! empty($validated['supplier_category'])) {
            $categories = [trim((string) $validated['supplier_category'])];
        }

        $addressParts = array_filter([
            trim((string) ($validated['street_address'] ?? '')),
            trim((string) ($validated['city'] ?? '')),
            trim((string) ($validated['district'] ?? '')),
            trim((string) ($validated['state'] ?? '')),
            trim((string) ($validated['pin_code'] ?? '')),
        ]);

        $supplier->update([
            'name' => $name,
            'supplier_category' => $categories[0] ?? null,
            'categories' => ! empty($categories) ? $categories : null,
            'contact_person' => trim((string) ($validated['contact_person'] ?? '')) ?: null,
            'mobile' => trim($validated['mobile']),
            'alternate_mobile' => trim((string) ($validated['alternate_mobile'] ?? '')) ?: null,
            'email' => trim((string) ($validated['email'] ?? '')) ?: null,
            'street_address' => trim((string) ($validated['street_address'] ?? '')) ?: null,
            'state' => trim((string) ($validated['state'] ?? '')) ?: null,
            'district' => trim((string) ($validated['district'] ?? '')) ?: null,
            'city' => trim((string) ($validated['city'] ?? '')) ?: null,
            'pin_code' => trim((string) ($validated['pin_code'] ?? '')) ?: null,
            'address' => ! empty($addressParts) ? implode(', ', $addressParts) : $supplier->address,
            'gstin' => $gstin,
            'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $supplier->is_active,
        ]);

        if (function_exists('activity')) {
            activity('inventory')->performedOn($supplier)->causedBy(Auth::user())->log('Updated supplier ' . $supplier->supplier_code);
        }

        return response()->json([
            'success' => true,
            'message' => 'Supplier updated successfully.',
            'supplier' => $supplier->fresh(),
        ]);
    }

    public function details($id)
    {
        $this->authorize('inventory.view');

        $supplier = Supplier::withCount('purchases')
            ->withSum('purchases as lifetime_purchase_value', 'total_cost')
            ->withMax('purchases as last_purchase_date', 'purchase_date')
            ->findOrFail($id);

        $recentPurchases = Purchase::withCount('items')
            ->where('supplier_id', $supplier->id)
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'purchase_number' => $p->purchase_number,
                'invoice_number' => $p->invoice_number ?: '—',
                'purchase_date' => $p->purchase_date?->format('d M Y') ?? '—',
                'items_count' => (int) $p->items_count,
                'total_cost' => round((float) $p->total_cost, 2),
            ]);

        $batches = InventoryBatch::with('inventoryItem')
            ->where('supplier_id', $supplier->id)
            ->where('quantity', '>', 0)
            ->orderBy('expiry_date')
            ->limit(8)
            ->get()
            ->map(fn ($b) => [
                'item_name' => $b->inventoryItem?->name ?? '—',
                'batch_number' => $b->batch_number,
                'quantity' => (int) $b->quantity,
                'unit' => $b->inventoryItem?->unit ?? '',
                'expiry_date' => $b->expiry_date?->format('d M Y') ?? 'Not applicable',
            ]);

        return response()->json([
            'id' => $supplier->id,
            'supplier_code' => $supplier->supplier_code ?? ('SUP-' . str_pad((string) $supplier->id, 4, '0', STR_PAD_LEFT)),
            'name' => $supplier->name,
            'categories' => $supplier->category_list,
            'supplier_category' => $supplier->supplier_category,
            'gstin' => $supplier->gstin,
            'contact_person' => $supplier->contact_person,
            'mobile' => $supplier->mobile,
            'alternate_mobile' => $supplier->alternate_mobile,
            'email' => $supplier->email,
            'street_address' => $supplier->street_address,
            'city' => $supplier->city,
            'district' => $supplier->district,
            'state' => $supplier->state,
            'pin_code' => $supplier->pin_code,
            'address' => $supplier->address,
            'notes' => $supplier->notes,
            'is_active' => (bool) $supplier->is_active,
            'purchases_count' => (int) ($supplier->purchases_count ?? 0),
            'lifetime_purchase_value' => round((float) ($supplier->lifetime_purchase_value ?? 0), 2),
            'last_purchase_date' => $supplier->last_purchase_date ? Carbon::parse($supplier->last_purchase_date)->format('d M Y') : '—',
            'recent_purchases' => $recentPurchases,
            'batches' => $batches,
            'history_url' => route('inventory.suppliers.history', $supplier->id),
        ]);
    }

    public function toggleStatus($id)
    {
        $this->authorize('inventory.purchase');

        $supplier = Supplier::findOrFail($id);
        $supplier->is_active = ! $supplier->is_active;
        $supplier->save();

        if (function_exists('activity')) {
            activity('inventory')->performedOn($supplier)->causedBy(Auth::user())->log(($supplier->is_active ? 'Activated' : 'Deactivated') . ' supplier ' . $supplier->supplier_code);
        }

        return response()->json([
            'success' => true,
            'is_active' => $supplier->is_active,
            'message' => 'Supplier marked as ' . ($supplier->is_active ? 'Active' : 'Inactive') . '.',
        ]);
    }

    public function destroy($id)
    {
        $this->authorize('inventory.purchase');

        $supplier = Supplier::findOrFail($id);

        if ($supplier->purchases()->exists() || $supplier->batches()->exists()) {
            return response()->json([
                'message' => 'Cannot delete supplier with historical purchases or stock batches. Deactivate instead.',
            ], 422);
        }

        $code = $supplier->supplier_code;
        $supplier->delete();

        if (function_exists('activity')) {
            activity('inventory')->performedOn($supplier)->causedBy(Auth::user())->log('Archived supplier ' . $code);
        }

        return response()->json([
            'success' => true,
            'message' => 'Supplier archived successfully.',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $this->authorize('inventory.view');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredSupplierQuery($request);
        $kpis = $this->computeSupplierKpis($query);
        $suppliers = $query->orderBy($sortBy, $sortDir)->orderBy('id', 'asc')->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildSupplierFilterSummary($filters);

        $pdf = Pdf::loadView('inventory.exports.suppliers_pdf', compact(
            'suppliers',
            'kpis',
            'labName',
            'exportDate',
            'filterSummary'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('Suppliers_Directory_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.pdf');
    }

    public function exportExcel(Request $request)
    {
        $this->authorize('inventory.view');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredSupplierQuery($request);
        $kpis = $this->computeSupplierKpis($query);
        $suppliers = $query->orderBy($sortBy, $sortDir)->orderBy('id', 'asc')->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildSupplierFilterSummary($filters);

        return Excel::download(
            new SuppliersExport($suppliers, $kpis, $labName, $exportDate, '₹', $filterSummary),
            'Suppliers_Directory_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.xlsx'
        );
    }

    protected function buildSupplierHistoryQuery(Request $request, Supplier $supplier): array
    {
        $search = trim((string) $request->input('search', ''));
        $categoryId = $request->input('category_id', 'all');

        $dateRangeInput = $request->input('date_range', 'all');
        $dateFromInput = $request->input('date_from');
        $dateToInput = $request->input('date_to');
        $resolvedDate = DateRangeFilter::resolve($dateRangeInput, $dateFromInput, $dateToInput);

        $query = Purchase::with(['creator'])->withCount('items')
            ->where('supplier_id', $supplier->id);

        if (! empty($resolvedDate['date_from'])) {
            $query->whereDate('purchase_date', '>=', $resolvedDate['date_from']);
        }
        if (! empty($resolvedDate['date_to'])) {
            $query->whereDate('purchase_date', '<=', $resolvedDate['date_to']);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('purchase_number', 'like', "%{$search}%")
                    ->orWhere('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('items.inventoryItem', fn ($iq) => $iq->where('name', 'like', "%{$search}%")->orWhere('item_code', 'like', "%{$search}%"));
            });
        }

        if ($categoryId && $categoryId !== 'all') {
            $query->whereHas('items.inventoryItem', fn ($iq) => $iq->where('inventory_category_id', (int) $categoryId));
        }

        $allowedSorts = ['purchase_date', 'purchase_number', 'total_cost'];
        $sortBy = in_array($request->input('sort_by'), $allowedSorts, true) ? $request->input('sort_by') : 'purchase_date';
        $sortDir = $request->input('sort_dir') === 'asc' ? 'asc' : 'desc';

        $filters = [
            'search' => $search,
            'category_id' => $categoryId,
            'date_range' => $resolvedDate['preset'],
            'date_from' => $resolvedDate['date_from'],
            'date_to' => $resolvedDate['date_to'],
            'resolved_date' => $resolvedDate,
        ];

        return [$query, $filters, $sortBy, $sortDir];
    }

    protected function computeSupplierHistoryKpis($filteredQuery, array $filters): array
    {
        $totalPurchases = (int) (clone $filteredQuery)->count();
        $lastDate = (clone $filteredQuery)->max('purchase_date');
        $purchaseIdsSub = (clone $filteredQuery)->select('id');
        $isCat = ($filters['category_id'] ?? 'all') !== 'all';

        $itemsSub = PurchaseItem::whereIn('purchase_id', $purchaseIdsSub);
        if ($isCat) {
            $itemsSub->whereHas('inventoryItem', fn ($iq) => $iq->where('inventory_category_id', (int) $filters['category_id']));
        }

        $distinctItemsPurchased = (int) (clone $itemsSub)->distinct('inventory_item_id')->count('inventory_item_id');
        $totalPurchaseValue = $isCat
            ? round((float) (clone $itemsSub)->sum('total_cost'), 2)
            : round((float) (clone $filteredQuery)->sum('total_cost'), 2);

        return [
            'totalPurchases' => $totalPurchases,
            'totalPurchaseValue' => $totalPurchaseValue,
            'distinctItemsPurchased' => $distinctItemsPurchased,
            'lastPurchaseDate' => $lastDate ? Carbon::parse($lastDate)->format('d M Y') : '—',
            'isCategoryFiltered' => $isCat,
        ];
    }

    public function history(Request $request, $id)
    {
        $this->authorize('inventory.view');

        $supplier = Supplier::findOrFail($id);
        [$query, $filters, $sortBy, $sortDir] = $this->buildSupplierHistoryQuery($request, $supplier);
        $kpis = $this->computeSupplierHistoryKpis($query, $filters);

        $perPage = (int) $request->input('per_page', 15);
        if (! in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 15;
        }

        $purchases = $query->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir)->paginate($perPage)->withQueryString();

        if ($request->ajax() || $request->input('ajax') == 1) {
            return response()->json([
                'html' => view('inventory.partials.supplier_history_table', compact('purchases', 'sortBy', 'sortDir'))->render(),
                'kpis' => $kpis,
                'totalCount' => $purchases->total(),
            ]);
        }

        $categories = InventoryCategory::where('is_active', true)->orderBy('name')->get();

        return view('inventory.supplier_history', compact(
            'supplier',
            'purchases',
            'categories',
            'kpis',
            'filters',
            'perPage',
            'sortBy',
            'sortDir'
        ));
    }

    public function historyExportPdf(Request $request, $id)
    {
        $this->authorize('inventory.view');

        $supplier = Supplier::findOrFail($id);
        [$query, $filters, $sortBy, $sortDir] = $this->buildSupplierHistoryQuery($request, $supplier);
        $kpis = $this->computeSupplierHistoryKpis($query, $filters);
        $purchases = $query->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir)->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = DateRangeFilter::summaryLabel($filters['resolved_date']);

        $pdf = Pdf::loadView('inventory.exports.supplier_history_pdf', compact(
            'supplier',
            'purchases',
            'kpis',
            'labName',
            'exportDate',
            'filterSummary'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('Supplier_History_' . ($supplier->supplier_code ?? $supplier->id) . '_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.pdf');
    }

    public function historyExportExcel(Request $request, $id)
    {
        $this->authorize('inventory.view');

        $supplier = Supplier::findOrFail($id);
        [$query, $filters, $sortBy, $sortDir] = $this->buildSupplierHistoryQuery($request, $supplier);
        $kpis = $this->computeSupplierHistoryKpis($query, $filters);
        $purchases = $query->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir)->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = DateRangeFilter::summaryLabel($filters['resolved_date']);

        return Excel::download(
            new SupplierHistoryExport($supplier, $purchases, $kpis, $labName, $exportDate, '₹', $filterSummary),
            'Supplier_History_' . ($supplier->supplier_code ?? $supplier->id) . '_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.xlsx'
        );
    }
}
