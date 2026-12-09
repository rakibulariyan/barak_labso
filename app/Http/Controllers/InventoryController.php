<?php

namespace App\Http\Controllers;

use App\Exports\ConsumptionsExport;
use App\Exports\InventoryItemsExport;
use App\Exports\PurchasesExport;
use App\Models\Department;
use App\Models\DocumentSequence;
use App\Models\InAppNotification;
use App\Models\InventoryBatch;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Setting;
use App\Models\StockConsumption;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PaymentService;
use App\Support\DateRangeFilter;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class InventoryController extends Controller
{
    public function itemIndex(Request $request)
    {
        $this->authorize('inventory.view');

        [$query, $filters, $sortBy, $sortDir] = $this->filteredItemQuery($request);
        $perPage = $this->perPage($request);

        // KPIs deliberately use the complete filtered query, not the current page.
        $kpis = [
            'total' => (clone $query)->count(),
            'active' => (clone $query)->where('inventory_items.is_active', true)->count(),
            'low' => (clone $query)->whereRaw($this->stockExpression().' > 0')
                ->where('inventory_items.minimum_stock', '>', 0)
                ->where(fn ($q) => $q->where('inventory_items.maximum_stock', 0)->orWhereColumn('inventory_items.maximum_stock', '>=', 'inventory_items.minimum_stock'))
                ->whereRaw($this->stockExpression().' < inventory_items.minimum_stock')->count(),
            'out' => (clone $query)->whereRaw($this->stockExpression().' = 0')->count(),
        ];

        $items = $query->paginate($perPage)->withQueryString();
        $categories = InventoryCategory::where('is_active', true)->orderBy('name')->get();

        if ($request->ajax() || $request->input('ajax') == 1) {
            return response()->json([
                'html' => view('inventory.partials.items_table', compact('items', 'sortBy', 'sortDir'))->render(),
                'kpis' => $kpis,
                'totalCount' => $items->total(),
            ]);
        }

        return view('inventory.items_list', compact('items', 'categories', 'filters', 'kpis', 'sortBy', 'sortDir'));
    }

    protected function perPage(Request $request): int
    {
        $perPage = (int) $request->input('per_page', 15);

        return in_array($perPage, [15, 25, 50, 100], true) ? $perPage : 15;
    }

    /** The inventory_batches quantity is the established available-stock ledger. */
    protected function stockExpression(): string
    {
        $query = InventoryBatch::usableStockQuery();

        return '('.$query->toRawSql().')';
    }

    protected function filteredItemQuery(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));
        $category = $request->input('category', 'all');
        $stockHealth = $request->input('stock_health', 'all');
        $status = $request->input('status', 'all');
        $sortBy = $request->input('sort_by', 'name');
        $sortDir = strtolower((string) $request->input('sort_dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $allowedSorts = ['item_code', 'name', 'unit', 'minimum_stock', 'maximum_stock', 'is_active', 'available_stock'];
        $sortBy = in_array($sortBy, $allowedSorts, true) ? $sortBy : 'name';
        $stock = $this->stockExpression();

        $query = InventoryItem::query()->with('category')
            ->select('inventory_items.*')
            ->selectRaw($stock.' as available_stock');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('inventory_items.name', 'like', "%{$search}%")
                    ->orWhere('inventory_items.item_code', 'like', "%{$search}%")
                    ->orWhere('inventory_items.unit', 'like', "%{$search}%");
            });
        }
        if ($category !== 'all' && ctype_digit((string) $category)) {
            $query->where('inventory_items.inventory_category_id', (int) $category);
        } else {
            $category = 'all';
        }
        if (in_array($status, ['active', 'inactive'], true)) {
            $query->where('inventory_items.is_active', $status === 'active');
        } else {
            $status = 'all';
        }
        if ($stockHealth === 'in_stock') {
            $query->whereRaw($stock.' > 0')->where(function ($q) use ($stock) {
                $q->where('inventory_items.minimum_stock', '<=', 0)->orWhereRaw($stock.' >= inventory_items.minimum_stock');
            })->where(function ($q) use ($stock) {
                $q->where('inventory_items.maximum_stock', '<=', 0)->orWhereRaw($stock.' <= inventory_items.maximum_stock');
            });
        } elseif ($stockHealth === 'low_stock') {
            $query->where(fn ($q) => $q->where('inventory_items.maximum_stock', 0)->orWhereColumn('inventory_items.maximum_stock', '>=', 'inventory_items.minimum_stock'));
            $query->where('inventory_items.minimum_stock', '>', 0)->whereRaw($stock.' > 0')->whereRaw($stock.' < inventory_items.minimum_stock');
        } elseif ($stockHealth === 'out_of_stock') {
            $query->whereRaw($stock.' = 0');
        } elseif ($stockHealth === 'overstock') {
            $query->where('inventory_items.maximum_stock', '>', 0)->whereRaw($stock.' > inventory_items.maximum_stock');
        } else {
            $stockHealth = 'all';
        }

        $sortBy === 'available_stock' ? $query->orderByRaw($stock.' '.$sortDir) : $query->orderBy('inventory_items.'.$sortBy, $sortDir);
        $query->orderBy('inventory_items.id');

        return [$query, compact('search', 'category', 'stockHealth', 'status'), $sortBy, $sortDir];
    }

    protected function validateItem(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'inventory_category_id' => 'required|exists:inventory_categories,id',
            'unit' => 'required|string|max:50',
            'minimum_stock' => 'required|integer|min:0',
            // Zero is the existing unlimited-stock sentinel; otherwise max must cover min.
            'maximum_stock' => ['required', 'integer', 'min:0', function ($attribute, $value, $fail) use ($request) {
                if ((int) $value !== 0 && (int) $value < (int) $request->input('minimum_stock', 0)) {
                    $fail('Maximum stock must be zero (unlimited) or greater than or equal to minimum stock.');
                }
            }],
        ]);
    }

    public function itemStore(Request $request)
    {
        $this->authorize('inventory.create');

        $data = $this->validateItem($request);

        $itemCode = DocumentSequence::generateNext('inventory_item', 'ITEM');

        InventoryItem::create([
            'item_code' => $itemCode,
            'name' => $data['name'], 'inventory_category_id' => $data['inventory_category_id'], 'unit' => $data['unit'],
            'minimum_stock' => $data['minimum_stock'], 'maximum_stock' => $data['maximum_stock'],
            'is_active' => true,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Inventory item registered successfully.'], 201);
        }

        return redirect()->route('inventory.items.index')->with('success', 'Inventory item registered successfully.');
    }

    public function itemUpdate(Request $request, $id)
    {
        $this->authorize('inventory.create');

        $item = InventoryItem::findOrFail($id);

        $data = $this->validateItem($request);

        $item->update([
            'name' => $data['name'], 'inventory_category_id' => $data['inventory_category_id'], 'unit' => $data['unit'],
            'minimum_stock' => $data['minimum_stock'], 'maximum_stock' => $data['maximum_stock'],
            'is_active' => $request->boolean('is_active'),
        ]);

        if (function_exists('activity')) {
            activity('inventory')
                ->performedOn($item)
                ->causedBy(Auth::user())
                ->log("Updated inventory item {$item->item_code} ({$item->name})");
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => "Inventory item '{$item->name}' updated successfully."]);
        }

        return redirect()->route('inventory.items.index')->with('success', "Inventory item '{$item->name}' updated successfully.");
    }

    public function itemToggle($id)
    {
        $this->authorize('inventory.create');

        $item = InventoryItem::findOrFail($id);
        $item->is_active = ! $item->is_active;
        $item->save();

        $statusText = $item->is_active ? 'activated' : 'deactivated';
        if (request()->expectsJson() || request()->ajax()) {
            return response()->json(['success' => true, 'message' => "Inventory item '{$item->name}' has been {$statusText}."]);
        }

        return redirect()->route('inventory.items.index')->with('success', "Inventory item '{$item->name}' has been {$statusText}.");
    }

    public function itemDetails($id)
    {
        $this->authorize('inventory.view');
        $item = InventoryItem::with(['category', 'batches' => fn ($q) => $q->usable()->orderBy('expiry_date')])
            ->withCount(['purchaseItems', 'consumptions'])->findOrFail($id);
        $stock = $item->stock;
        $health = $item->stock_health;

        return response()->json([
            'item_code' => $item->item_code, 'name' => $item->name,
            'category' => $item->category?->name ?? 'Uncategorised', 'unit' => $item->unit,
            'stock' => $stock, 'minimum_stock' => $item->minimum_stock, 'maximum_stock' => $item->maximum_stock,
            'is_active' => $item->is_active, 'health' => $health,
            'batches' => $item->batches->map(fn ($batch) => ['batch_number' => $batch->batch_number, 'quantity' => $batch->quantity, 'expiry_date' => optional($batch->expiry_date)->format('d M Y')])->values(),
            'purchase_count' => $item->purchase_items_count, 'consumption_count' => $item->consumptions_count,
            'stock_url' => route('inventory.stock.index', ['search' => $item->item_code]),
            'purchases_url' => route('inventory.purchases.index', ['item' => $item->id]),
            'consumptions_url' => route('inventory.consumptions.index', ['item' => $item->id]),
        ]);
    }

    public function itemExportPdf(Request $request)
    {
        $this->authorize('inventory.view');
        [$query, $filters] = $this->filteredItemQuery($request);
        $items = $query->get();
        $pdf = Pdf::loadView('inventory.exports.items_pdf', [
            'items' => $items, 'filters' => $filters,
            'labName' => Setting::get('lab_name', 'Barak Lab'), 'exportDate' => Carbon::now()->format('d M Y, h:i A'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('Inventory_Items_'.Carbon::now()->format('Ymd_His').'.pdf');
    }

    public function itemExportExcel(Request $request)
    {
        $this->authorize('inventory.view');
        [$query] = $this->filteredItemQuery($request);

        return Excel::download(new InventoryItemsExport($query->get()), 'Inventory_Items_'.Carbon::now()->format('Ymd_His').'.xlsx');
    }

    public function itemDestroy(Request $request, $id)
    {
        $this->authorize('inventory.create');

        $item = InventoryItem::withCount(['batches', 'purchaseItems', 'consumptions'])->findOrFail($id);

        $hasBatches = $item->batches_count > 0;
        $hasPurchases = $item->purchase_items_count > 0;
        $hasConsumptions = $item->consumptions_count > 0;

        if ($hasBatches || $hasPurchases || $hasConsumptions) {
            $dependencies = [];
            if ($hasBatches) {
                $dependencies[] = "{$item->batches_count} stock batch(es)";
            }
            if ($hasPurchases) {
                $dependencies[] = "{$item->purchase_items_count} purchase record(s)";
            }
            if ($hasConsumptions) {
                $dependencies[] = "{$item->consumptions_count} consumption log(s)";
            }

            $msg = "Cannot delete inventory item '{$item->name}' because it has linked clinical/operational records (".implode(', ', $dependencies).'). Please deactivate the item instead.';

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->route('inventory.items.index')->with('error', $msg);
        }

        $itemName = $item->name;
        $itemCode = $item->item_code;

        $item->delete();

        if (function_exists('activity')) {
            activity('inventory')
                ->causedBy(Auth::user())
                ->withProperties(['item_code' => $itemCode, 'name' => $itemName])
                ->log("Administrator deleted unreferenced inventory item {$itemCode} ({$itemName})");
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => "Inventory item '{$itemName}' deleted successfully."]);
        }

        return redirect()->route('inventory.items.index')->with('success', "Inventory item '{$itemName}' deleted successfully.");
    }

    public function stockIndex(Request $request)
    {
        $this->authorize('inventory.view');

        return app(StockMonitoringController::class)->index($request);
    }

    protected function buildFilteredPurchaseQuery(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));
        $supplierId = $request->input('supplier_id', 'all');
        $categoryId = $request->input('category_id', 'all');
        $itemId = $request->integer('item');

        $dateRangeInput = $request->input('date_range', DateRangeFilter::DEFAULT_PRESET);
        $dateFromInput = $request->input('date_from');
        $dateToInput = $request->input('date_to');
        $resolvedDate = DateRangeFilter::resolve($dateRangeInput, $dateFromInput, $dateToInput);

        $query = Purchase::with(['supplier', 'creator'])->withCount('items');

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
                    ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('items.inventoryItem', fn ($iq) => $iq->where('name', 'like', "%{$search}%")->orWhere('item_code', 'like', "%{$search}%"));
            });
        }

        if ($supplierId && $supplierId !== 'all') {
            $query->where('supplier_id', (int) $supplierId);
        }

        if ($categoryId && $categoryId !== 'all') {
            $query->whereHas('items.inventoryItem', fn ($iq) => $iq->where('inventory_category_id', (int) $categoryId));
        }

        if ($itemId) {
            $query->whereHas('items', fn ($iq) => $iq->where('inventory_item_id', $itemId));
        }

        $allowedSorts = ['purchase_date', 'purchase_number', 'total_cost', 'created_at'];
        $sortBy = in_array($request->input('sort_by'), $allowedSorts, true) ? $request->input('sort_by') : 'purchase_date';
        $sortDir = $request->input('sort_dir') === 'asc' ? 'asc' : 'desc';

        $filters = [
            'search' => $search,
            'supplier_id' => $supplierId,
            'category_id' => $categoryId,
            'item' => $itemId,
            'date_range' => $resolvedDate['preset'],
            'date_from' => $resolvedDate['date_from'],
            'date_to' => $resolvedDate['date_to'],
            'resolved_date' => $resolvedDate,
        ];

        return [$query, $filters, $sortBy, $sortDir];
    }

    protected function computePurchaseKpis($filteredQuery, array $filters): array
    {
        $totalPurchases = (int) (clone $filteredQuery)->count();
        $suppliersWithPurchases = (int) (clone $filteredQuery)->distinct('supplier_id')->count('supplier_id');

        $purchaseIdsSub = (clone $filteredQuery)->select('id');
        $isCategoryFiltered = ($filters['category_id'] ?? 'all') !== 'all';

        $itemsSub = PurchaseItem::whereIn('purchase_id', $purchaseIdsSub);
        if ($isCategoryFiltered) {
            $catId = (int) $filters['category_id'];
            $itemsSub->whereHas('inventoryItem', fn ($iq) => $iq->where('inventory_category_id', $catId));
        }

        $distinctItemsReceived = (int) (clone $itemsSub)->distinct('inventory_item_id')->count('inventory_item_id');

        // Category-filtered purchase value represents matching category line items;
        // otherwise it represents complete purchase header totals without join duplication.
        $totalPurchaseValue = $isCategoryFiltered
            ? round((float) (clone $itemsSub)->sum('total_cost'), 2)
            : round((float) (clone $filteredQuery)->sum('total_cost'), 2);

        return [
            'totalPurchases' => $totalPurchases,
            'totalPurchaseValue' => $totalPurchaseValue,
            'distinctItemsReceived' => $distinctItemsReceived,
            'suppliersWithPurchases' => $suppliersWithPurchases,
            'isCategoryFiltered' => $isCategoryFiltered,
        ];
    }

    protected function buildPurchaseFilterSummary(array $filters): string
    {
        $parts = [DateRangeFilter::summaryLabel($filters['resolved_date'])];
        if (($filters['supplier_id'] ?? 'all') !== 'all') {
            $sup = Supplier::find((int) $filters['supplier_id']);
            $parts[] = 'Supplier: ' . ($sup?->name ?? $filters['supplier_id']);
        }
        if (($filters['category_id'] ?? 'all') !== 'all') {
            $cat = InventoryCategory::find((int) $filters['category_id']);
            $parts[] = 'Category: ' . ($cat?->name ?? $filters['category_id']);
        }
        if (! empty($filters['search'])) {
            $parts[] = 'Search: "' . $filters['search'] . '"';
        }

        return implode(' | ', $parts);
    }

    public function purchaseIndex(Request $request)
    {
        $this->authorize('inventory.purchase');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredPurchaseQuery($request);
        $kpis = $this->computePurchaseKpis($query, $filters);
        $perPage = $this->perPage($request);

        $purchases = $query->orderBy($sortBy, $sortDir)
            ->orderBy('id', $sortDir)
            ->paginate($perPage)
            ->withQueryString();

        if ($request->ajax() || $request->input('ajax') == 1) {
            return response()->json([
                'html' => view('inventory.partials.purchases_table', compact('purchases', 'sortBy', 'sortDir'))->render(),
                'kpis' => $kpis,
                'totalCount' => $purchases->total(),
            ]);
        }

        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $categories = InventoryCategory::where('is_active', true)->orderBy('name')->get();
        $items = InventoryItem::where('is_active', true)->orderBy('name')->get();

        return view('inventory.purchases_list', compact(
            'purchases',
            'suppliers',
            'categories',
            'items',
            'kpis',
            'filters',
            'perPage',
            'sortBy',
            'sortDir'
        ));
    }

    public function purchaseDetails(Request $request, $id)
    {
        $this->authorize('inventory.purchase');

        $purchase = Purchase::with(['supplier', 'creator', 'items.inventoryItem'])->findOrFail($id);

        return response()->json([
            'id' => $purchase->id,
            'purchase_number' => $purchase->purchase_number,
            'purchase_date' => $purchase->purchase_date?->format('d M Y') ?? '—',
            'supplier' => $purchase->supplier?->name ?? '—',
            'invoice_number' => $purchase->invoice_number ?: '—',
            'recorded_by' => $purchase->creator?->name ?? 'System',
            'total_cost' => round((float) $purchase->total_cost, 2),
            'print_url' => route('inventory.purchases.pdf', $purchase->id),
            'download_url' => route('inventory.purchases.pdf', [$purchase->id, 'download' => 1]),
            'items' => $purchase->items->map(fn ($it) => [
                'item_name' => $it->inventoryItem?->name ?? '—',
                'item_code' => $it->inventoryItem?->item_code ?? '—',
                'unit' => $it->inventoryItem?->unit ?? '',
                'batch_number' => $it->batch_number,
                'expiry_date' => $it->expiry_date?->format('d M Y') ?? '—',
                'quantity' => (int) $it->quantity,
                'unit_cost' => round((float) $it->unit_cost, 2),
                'total_cost' => round((float) $it->total_cost, 2),
            ])->values(),
        ]);
    }

    public function purchasePrintPdf(Request $request, $id)
    {
        $this->authorize('inventory.purchase');

        $purchase = Purchase::with(['supplier', 'creator', 'items.inventoryItem'])->findOrFail($id);
        $pdf = Pdf::loadView('inventory.exports.purchase_record_pdf', compact('purchase'))->setPaper('a4', 'portrait');
        $filename = "Purchase-{$purchase->purchase_number}.pdf";

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    public function purchaseExportPdf(Request $request)
    {
        $this->authorize('inventory.purchase');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredPurchaseQuery($request);
        $kpis = $this->computePurchaseKpis($query, $filters);
        $purchases = $query->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir)->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildPurchaseFilterSummary($filters);

        $pdf = Pdf::loadView('inventory.exports.purchases_pdf', compact(
            'purchases',
            'kpis',
            'labName',
            'exportDate',
            'filterSummary'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('Purchase_Orders_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.pdf');
    }

    public function purchaseExportExcel(Request $request)
    {
        $this->authorize('inventory.purchase');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredPurchaseQuery($request);
        $kpis = $this->computePurchaseKpis($query, $filters);
        $purchases = $query->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir)->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildPurchaseFilterSummary($filters);

        return Excel::download(
            new PurchasesExport($purchases, $kpis, $labName, $exportDate, '₹', $filterSummary),
            'Purchase_Orders_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.xlsx'
        );
    }

    public function purchaseStore(Request $request)
    {
        $this->authorize('inventory.purchase');

        $validated = $request->validate([
            'supplier_id' => ['required', \Illuminate\Validation\Rule::exists('suppliers', 'id')->where('is_active', true)],
            'invoice_number' => 'nullable|string|max:100',
            'purchase_date' => 'required|date',
            'idempotency_key' => 'nullable|string|max:100',
            'items' => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|exists:inventory_items,id',
            'items.*.batch_number' => 'required|string|max:50',
            'items.*.expiry_date' => 'required|date|after:today',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_cost' => 'required|numeric|min:0.01',
        ]);

        // Duplicate supplier invoice detection (non-blocking warning)
        $invoiceNumber = trim((string) ($validated['invoice_number'] ?? ''));
        if ($invoiceNumber !== '' && ! $request->boolean('confirm_duplicate')) {
            $dupInvoice = Purchase::where('supplier_id', $validated['supplier_id'])
                ->whereRaw('LOWER(TRIM(invoice_number)) = ?', [mb_strtolower($invoiceNumber)])
                ->first();

            if ($dupInvoice && ($request->expectsJson() || $request->ajax())) {
                return response()->json([
                    'duplicate_warning' => true,
                    'message' => "Invoice \"{$dupInvoice->invoice_number}\" was already recorded on {$dupInvoice->purchase_number}.",
                ], 409);
            }
        }

        // Idempotency protection against concurrent double submissions
        $idemKey = trim((string) ($validated['idempotency_key'] ?? ''));
        if ($idemKey !== '' && ! Cache::add('purchase_idem:' . Auth::id() . ':' . $idemKey, 1, 60)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Duplicate purchase submission detected.'], 409);
            }
            return redirect()->route('inventory.purchases.index')->with('error', 'Duplicate purchase submission detected.');
        }

        $purchase = DB::transaction(function () use ($validated, $invoiceNumber) {
            $purchaseNumber = DocumentSequence::generateNext('purchase', 'PUR');

            $totalCost = 0.0;
            foreach ($validated['items'] as $itemData) {
                $totalCost = round($totalCost + round((int) $itemData['quantity'] * (float) $itemData['unit_cost'], 2), 2);
            }

            $purchase = Purchase::create([
                'purchase_number' => $purchaseNumber,
                'supplier_id' => $validated['supplier_id'],
                'invoice_number' => $invoiceNumber !== '' ? $invoiceNumber : null,
                'purchase_date' => $validated['purchase_date'],
                'total_cost' => $totalCost,
                'created_by' => Auth::id(),
            ]);

            foreach ($validated['items'] as $itemData) {
                InventoryItem::whereKey($itemData['inventory_item_id'])->lockForUpdate()->firstOrFail();
                $qty = (int) $itemData['quantity'];
                $unitCost = round((float) $itemData['unit_cost'], 2);
                $totalItemCost = round($qty * $unitCost, 2);

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'inventory_item_id' => $itemData['inventory_item_id'],
                    'batch_number' => trim($itemData['batch_number']),
                    'expiry_date' => $itemData['expiry_date'],
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'total_cost' => $totalItemCost,
                ]);

                // Increment Batch quantity or create new batch
                $batch = InventoryBatch::where('inventory_item_id', $itemData['inventory_item_id'])
                    ->where('batch_number', trim($itemData['batch_number']))
                    ->lockForUpdate()->first();

                if ($batch) {
                    $batch->quantity += $qty;
                    $batch->save();
                } else {
                    InventoryBatch::create([
                        'inventory_item_id' => $itemData['inventory_item_id'],
                        'batch_number' => trim($itemData['batch_number']),
                        'expiry_date' => $itemData['expiry_date'],
                        'quantity' => $qty,
                        'cost' => $unitCost,
                        'supplier_id' => $validated['supplier_id'],
                        'purchase_date' => $validated['purchase_date'],
                    ]);
                }
            }
            if (function_exists('activity')) {
                activity('inventory')->performedOn($purchase)->causedBy(Auth::user())->log('Received purchase stock ' . $purchase->purchase_number);
            }

            return $purchase;
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Purchase order and stock received successfully (' . $purchase->purchase_number . ').',
                'purchase' => $purchase,
            ]);
        }

        return redirect()->route('inventory.purchases.index')->with('success', 'Purchase order and stock received successfully.');
    }

    protected function buildFilteredConsumptionQuery(Request $request): array
    {
        $search = trim((string) $request->input('search', ''));
        $departmentId = $request->input('department_id', 'all');
        $categoryId = $request->input('category_id', 'all');
        $itemId = $request->input('item', 'all');
        $batchId = $request->integer('batch');
        $consumedBy = $request->input('consumed_by', 'all');

        $dateRangeInput = $request->input('date_range', DateRangeFilter::DEFAULT_PRESET);
        $dateFromInput = $request->input('date_from');
        $dateToInput = $request->input('date_to');
        $resolvedDate = DateRangeFilter::resolve($dateRangeInput, $dateFromInput, $dateToInput);

        $query = StockConsumption::with(['inventoryItem.category', 'batch', 'department', 'consumer']);

        if (! empty($resolvedDate['date_from'])) {
            $query->whereDate('consumption_date', '>=', $resolvedDate['date_from']);
        }
        if (! empty($resolvedDate['date_to'])) {
            $query->whereDate('consumption_date', '<=', $resolvedDate['date_to']);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'like', "%{$search}%")
                    ->orWhereHas('inventoryItem', fn ($iq) => $iq->where('name', 'like', "%{$search}%")->orWhere('item_code', 'like', "%{$search}%"))
                    ->orWhereHas('batch', fn ($bq) => $bq->where('batch_number', 'like', "%{$search}%"));
            });
        }

        if ($departmentId && $departmentId !== 'all') {
            $query->where('department_id', (int) $departmentId);
        }

        if ($categoryId && $categoryId !== 'all') {
            $query->whereHas('inventoryItem', fn ($iq) => $iq->where('inventory_category_id', (int) $categoryId));
        }

        if ($itemId && $itemId !== 'all') {
            $query->where('inventory_item_id', (int) $itemId);
        }

        if ($batchId) {
            $query->where('inventory_batch_id', $batchId);
        }

        if ($consumedBy && $consumedBy !== 'all') {
            $query->where('consumed_by', (int) $consumedBy);
        }

        $allowedSorts = ['consumption_date', 'quantity', 'created_at'];
        $sortBy = in_array($request->input('sort_by'), $allowedSorts, true) ? $request->input('sort_by') : 'consumption_date';
        $sortDir = $request->input('sort_dir') === 'asc' ? 'asc' : 'desc';

        $filters = [
            'search' => $search,
            'department_id' => $departmentId,
            'category_id' => $categoryId,
            'item' => $itemId,
            'batch' => $batchId,
            'consumed_by' => $consumedBy,
            'date_range' => $resolvedDate['preset'],
            'date_from' => $resolvedDate['date_from'],
            'date_to' => $resolvedDate['date_to'],
            'resolved_date' => $resolvedDate,
        ];

        return [$query, $filters, $sortBy, $sortDir];
    }

    protected function computeConsumptionKpis($filteredQuery): array
    {
        $consumptionRecords = (int) (clone $filteredQuery)->count();
        $distinctItemsConsumed = (int) (clone $filteredQuery)->distinct('inventory_item_id')->count('inventory_item_id');
        $departmentsWithConsumption = (int) (clone $filteredQuery)->whereNotNull('department_id')->distinct('department_id')->count('department_id');

        $idsSub = (clone $filteredQuery)->select('id');
        $totalConsumptionCost = round((float) StockConsumption::whereIn('stock_consumptions.id', $idsSub)
            ->leftJoin('inventory_batches', 'stock_consumptions.inventory_batch_id', '=', 'inventory_batches.id')
            ->selectRaw('COALESCE(SUM(stock_consumptions.quantity * COALESCE(inventory_batches.cost, 0)), 0) as total')
            ->value('total'), 2);

        return [
            'consumptionRecords' => $consumptionRecords,
            'distinctItemsConsumed' => $distinctItemsConsumed,
            'totalConsumptionCost' => $totalConsumptionCost,
            'departmentsWithConsumption' => $departmentsWithConsumption,
        ];
    }

    protected function buildConsumptionFilterSummary(array $filters): string
    {
        $parts = [DateRangeFilter::summaryLabel($filters['resolved_date'])];
        if (($filters['department_id'] ?? 'all') !== 'all') {
            $dept = Department::find((int) $filters['department_id']);
            $parts[] = 'Dept: ' . ($dept?->name ?? $filters['department_id']);
        }
        if (($filters['category_id'] ?? 'all') !== 'all') {
            $cat = InventoryCategory::find((int) $filters['category_id']);
            $parts[] = 'Category: ' . ($cat?->name ?? $filters['category_id']);
        }
        if (! empty($filters['search'])) {
            $parts[] = 'Search: "' . $filters['search'] . '"';
        }

        return implode(' | ', $parts);
    }

    public function consumptionIndex(Request $request)
    {
        $this->authorize('inventory.consume');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredConsumptionQuery($request);
        $kpis = $this->computeConsumptionKpis($query);
        $perPage = $this->perPage($request);

        $consumptions = $query->orderBy($sortBy, $sortDir)
            ->orderBy('id', $sortDir)
            ->paginate($perPage)
            ->withQueryString();

        $batches = InventoryBatch::with('inventoryItem')
            ->usable()
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END ASC, expiry_date ASC, id ASC')
            ->get();

        if ($request->ajax() || $request->input('ajax') == 1) {
            return response()->json([
                'html' => view('inventory.partials.consumptions_table', compact('consumptions', 'sortBy', 'sortDir'))->render(),
                'kpis' => $kpis,
                'totalCount' => $consumptions->total(),
                'usableBatches' => $batches->map(fn ($b) => [
                    'id' => $b->id,
                    'quantity' => (int) $b->quantity,
                    'unit' => $b->inventoryItem?->unit ?? '',
                    'expiry' => $b->expiry_date?->format('d M Y') ?? 'No expiry',
                    'cost' => $b->cost !== null ? round((float) $b->cost, 2) : null,
                    'label' => ($b->inventoryItem?->name ?? 'Item') . ' · ' . $b->batch_number . ' · ' . $b->quantity . ' ' . ($b->inventoryItem?->unit ?? ''),
                ]),
            ]);
        }

        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $categories = InventoryCategory::where('is_active', true)->orderBy('name')->get();
        $items = InventoryItem::where('is_active', true)->orderBy('name')->get(['id', 'name', 'item_code']);
        $users = User::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('inventory.consumptions_list', compact(
            'consumptions',
            'batches',
            'departments',
            'categories',
            'items',
            'users',
            'kpis',
            'filters',
            'perPage',
            'sortBy',
            'sortDir'
        ));
    }

    public function consumptionBatchSearch(Request $request)
    {
        $this->authorize('inventory.consume');

        $term = trim((string) $request->input('q', ''));
        $query = InventoryBatch::with('inventoryItem')
            ->usable()
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END ASC, expiry_date ASC, id ASC');

        if ($term !== '') {
            $query->where(function ($q) use ($term) {
                $q->where('batch_number', 'like', "%{$term}%")
                    ->orWhereHas('inventoryItem', fn ($iq) => $iq->where('name', 'like', "%{$term}%")->orWhere('item_code', 'like', "%{$term}%"));
            });
        }

        $batches = $query->limit(40)->get();
        $seenItems = [];

        $results = $batches->map(function (InventoryBatch $b) use (&$seenItems) {
            $isFefo = ! isset($seenItems[$b->inventory_item_id]);
            $seenItems[$b->inventory_item_id] = true;
            $unit = $b->inventoryItem?->unit ?? '';
            $expLabel = $b->expiry_date ? $b->expiry_date->format('d M Y') : 'No expiry';

            return [
                'id' => $b->id,
                'item_id' => $b->inventory_item_id,
                'item_name' => $b->inventoryItem?->name ?? '—',
                'batch_number' => $b->batch_number,
                'quantity' => (int) $b->quantity,
                'unit' => $unit,
                'expiry_date' => $expLabel,
                'cost' => $b->cost !== null ? round((float) $b->cost, 2) : null,
                'is_fefo' => $isFefo,
                'text' => ($b->inventoryItem?->name ?? 'Item')
                    . " (Batch: {$b->batch_number} | Exp: {$expLabel} | Avail: {$b->quantity} {$unit})"
                    . ($isFefo ? ' [FEFO]' : ''),
            ];
        })->values();

        return response()->json(['results' => $results]);
    }

    public function consumptionDetails($id)
    {
        $this->authorize('inventory.consume');

        $con = StockConsumption::with(['inventoryItem.category', 'batch.supplier', 'department', 'consumer'])->findOrFail($id);
        $tz = PaymentService::getTimezone();
        $batchCost = $con->batch?->cost;
        $totalCost = $batchCost !== null ? round((int) $con->quantity * (float) $batchCost, 2) : null;

        return response()->json([
            'id' => $con->id,
            'consumption_date' => $con->consumption_date?->format('d M Y') ?? '—',
            'logged_at' => $con->created_at?->copy()->timezone($tz)->format('d M Y, h:i A') ?? '—',
            'item_name' => $con->inventoryItem?->name ?? '—',
            'item_code' => $con->inventoryItem?->item_code ?? '—',
            'category' => $con->inventoryItem?->category?->name ?? '—',
            'unit' => $con->inventoryItem?->unit ?? '',
            'batch_number' => $con->batch?->batch_number ?? '—',
            'expiry_date' => $con->batch?->expiry_date?->format('d M Y') ?? 'No expiry',
            'remaining_batch_qty' => $con->batch ? (int) $con->batch->quantity : null,
            'quantity' => (int) $con->quantity,
            'unit_cost' => $batchCost !== null ? round((float) $batchCost, 2) : null,
            'total_cost' => $totalCost,
            'department' => $con->department?->name ?? '—',
            'reason' => $con->reason ?: '—',
            'recorded_by' => $con->consumer?->name ?? 'System',
        ]);
    }

    public function consumptionExportPdf(Request $request)
    {
        $this->authorize('inventory.consume');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredConsumptionQuery($request);
        $kpis = $this->computeConsumptionKpis($query);
        $consumptions = $query->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir)->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildConsumptionFilterSummary($filters);

        $pdf = Pdf::loadView('inventory.exports.consumptions_pdf', compact(
            'consumptions',
            'kpis',
            'labName',
            'exportDate',
            'filterSummary'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('Stock_Consumptions_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.pdf');
    }

    public function consumptionExportExcel(Request $request)
    {
        $this->authorize('inventory.consume');

        [$query, $filters, $sortBy, $sortDir] = $this->buildFilteredConsumptionQuery($request);
        $kpis = $this->computeConsumptionKpis($query);
        $consumptions = $query->orderBy($sortBy, $sortDir)->orderBy('id', $sortDir)->get();

        $labName = Setting::get('lab_name', 'Barak Lab');
        $exportDate = Carbon::now(PaymentService::getTimezone())->format('d M Y, h:i A');
        $filterSummary = $this->buildConsumptionFilterSummary($filters);

        return Excel::download(
            new ConsumptionsExport($consumptions, $kpis, $labName, $exportDate, '₹', $filterSummary),
            'Stock_Consumptions_' . Carbon::now(PaymentService::getTimezone())->format('Ymd_His') . '.xlsx'
        );
    }

    public function consumptionStore(Request $request)
    {
        $this->authorize('inventory.consume');

        $validated = $request->validate([
            'inventory_batch_id' => 'required|exists:inventory_batches,id',
            'quantity' => 'required|integer|min:1',
            'department_id' => 'required|exists:departments,id',
            'reason' => 'nullable|string|max:255',
            'idempotency_key' => 'nullable|string|max:100',
        ]);

        $idemKey = trim((string) ($validated['idempotency_key'] ?? ''));
        if ($idemKey !== '' && ! Cache::add('consumption_idem:' . Auth::id() . ':' . $idemKey, 1, 60)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => 'Duplicate consumption submission detected.'], 409);
            }
            return redirect()->route('inventory.consumptions.index')->with('error', 'Duplicate consumption submission detected.');
        }

        $consumption = DB::transaction(function () use ($validated) {
            $batch = InventoryBatch::lockForUpdate()->findOrFail($validated['inventory_batch_id']);
            if ($batch->expiry_date && $batch->expiry_date->lt(today())) {
                throw ValidationException::withMessages(['inventory_batch_id' => 'Expired stock cannot be consumed.']);
            }
            if ((int) $validated['quantity'] > $batch->quantity) {
                throw ValidationException::withMessages(['quantity' => 'Insufficient usable batch stock. Available: ' . $batch->quantity]);
            }

            $batch->quantity -= (int) $validated['quantity'];
            $batch->save();

            $consumption = StockConsumption::create([
                'inventory_item_id' => $batch->inventory_item_id,
                'inventory_batch_id' => $batch->id,
                'quantity' => (int) $validated['quantity'],
                'department_id' => $validated['department_id'],
                'consumption_date' => Carbon::now(PaymentService::getTimezone())->toDateString(),
                'reason' => $validated['reason'] ?? null,
                'consumed_by' => Auth::id(),
            ]);

            if (function_exists('activity')) {
                activity('inventory')->performedOn($batch)->causedBy(Auth::user())->withProperties(['quantity' => (int) $validated['quantity']])->log('Recorded stock consumption');
            }

            $item = $batch->inventoryItem;
            if ($item->stock <= $item->minimum_stock) {
                $admins = User::whereHas('roles', function ($q) {
                    $q->where('slug', 'admin');
                })->get();

                foreach ($admins as $admin) {
                    InAppNotification::create([
                        'user_id' => $admin->id,
                        'title' => 'Low Stock Alert',
                        'message' => 'Material ' . $item->name . ' has fallen below min stock level.',
                        'action_url' => route('inventory.stock.index'),
                    ]);
                }
            }

            return $consumption;
        });

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Stock consumption logged successfully.',
                'consumption' => $consumption,
            ]);
        }

        return redirect()->route('inventory.consumptions.index')->with('success', 'Stock consumption logged successfully.');
    }

    public function quickAddSupplier(Request $request)
    {
        $this->authorize('inventory.purchase');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'mobile' => 'nullable|string|max:15',
            'supplier_category' => 'nullable|string|max:120',
            'gstin' => 'nullable|string|max:20',
        ]);

        $supplier = SupplierController::registerSupplierRecord($validated);

        return response()->json([
            'success' => true,
            'id' => $supplier->id,
            'name' => $supplier->name,
            'supplier_code' => $supplier->supplier_code,
        ]);
    }
}
