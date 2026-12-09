<?php

namespace App\Http\Controllers;

use App\Exports\InventoryItemsExport;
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
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

    public function purchaseIndex(Request $request)
    {
        $this->authorize('inventory.purchase');
        $perPage = (int) $request->input('per_page', 15);
        if (! in_array($perPage, [15, 25, 50, 100])) {
            $perPage = 15;
        }
        $purchases = Purchase::with(['supplier', 'creator'])->when($request->integer('item'), function ($query, $itemId) {
            $query->whereHas('items', fn ($items) => $items->where('inventory_item_id', $itemId));
        })->latest()->paginate($perPage)->withQueryString();
        $suppliers = Supplier::where('is_active', true)->get();
        $items = InventoryItem::where('is_active', true)->get();

        return view('inventory.purchases_list', compact('purchases', 'suppliers', 'items'));
    }

    public function purchaseStore(Request $request)
    {
        $this->authorize('inventory.purchase');

        $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'invoice_number' => 'nullable|string|max:100',
            'purchase_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.inventory_item_id' => 'required|exists:inventory_items,id',
            'items.*.batch_number' => 'required|string|max:50',
            'items.*.expiry_date' => 'required|date|after:today',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_cost' => 'required|numeric|min:0.01',
        ]);

        DB::transaction(function () use ($request) {
            $purchaseNumber = DocumentSequence::generateNext('purchase', 'PUR');

            $totalCost = 0;
            foreach ($request->items as $itemData) {
                $totalCost += ($itemData['quantity'] * $itemData['unit_cost']);
            }

            $purchase = Purchase::create([
                'purchase_number' => $purchaseNumber,
                'supplier_id' => $request->supplier_id,
                'invoice_number' => $request->invoice_number,
                'purchase_date' => $request->purchase_date,
                'total_cost' => $totalCost,
                'created_by' => Auth::id(),
            ]);

            foreach ($request->items as $itemData) {
                InventoryItem::whereKey($itemData['inventory_item_id'])->lockForUpdate()->firstOrFail();
                $totalItemCost = $itemData['quantity'] * $itemData['unit_cost'];

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'inventory_item_id' => $itemData['inventory_item_id'],
                    'batch_number' => $itemData['batch_number'],
                    'expiry_date' => $itemData['expiry_date'],
                    'quantity' => $itemData['quantity'],
                    'unit_cost' => $itemData['unit_cost'],
                    'total_cost' => $totalItemCost,
                ]);

                // Increment Batch quantity or create new batch
                $batch = InventoryBatch::where('inventory_item_id', $itemData['inventory_item_id'])
                    ->where('batch_number', $itemData['batch_number'])
                    ->lockForUpdate()->first();

                if ($batch) {
                    $batch->quantity += $itemData['quantity'];
                    $batch->save();
                } else {
                    InventoryBatch::create([
                        'inventory_item_id' => $itemData['inventory_item_id'],
                        'batch_number' => $itemData['batch_number'],
                        'expiry_date' => $itemData['expiry_date'],
                        'quantity' => $itemData['quantity'],
                        'cost' => $itemData['unit_cost'],
                        'supplier_id' => $request->supplier_id,
                        'purchase_date' => $request->purchase_date,
                    ]);
                }
            }
            if (function_exists('activity')) {
                activity('inventory')->performedOn($purchase)->causedBy(Auth::user())->log('Received purchase stock '.$purchase->purchase_number);
            }
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Purchase order and stock received successfully.']);
        }

        return redirect()->route('inventory.purchases.index')->with('success', 'Purchase order and stock received successfully.');
    }

    public function consumptionIndex(Request $request)
    {
        $this->authorize('inventory.consume');
        $consumptions = StockConsumption::with(['inventoryItem', 'batch', 'department', 'consumer'])
            ->when($request->integer('batch'), fn ($query, $batchId) => $query->where('inventory_batch_id', $batchId))
            ->when($request->integer('item'), fn ($query, $itemId) => $query->where('inventory_item_id', $itemId))
            ->latest()->get();
        $batches = InventoryBatch::with('inventoryItem')->usable()->get();
        $departments = Department::where('is_active', true)->get();

        return view('inventory.consumptions_list', compact('consumptions', 'batches', 'departments'));
    }

    public function consumptionStore(Request $request)
    {
        $this->authorize('inventory.consume');

        $request->validate([
            'inventory_batch_id' => 'required|exists:inventory_batches,id',
            'quantity' => 'required|integer|min:1',
            'department_id' => 'required|exists:departments,id',
            'reason' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($request) {
            $batch = InventoryBatch::lockForUpdate()->findOrFail($request->inventory_batch_id);
            if ($batch->expiry_date && $batch->expiry_date->lt(today())) {
                throw ValidationException::withMessages(['inventory_batch_id' => 'Expired stock cannot be consumed.']);
            }
            if ($request->integer('quantity') > $batch->quantity) {
                throw ValidationException::withMessages(['quantity' => 'Insufficient usable batch stock. Available: '.$batch->quantity]);
            }
            // Decrement batch quantity
            $batch->quantity -= $request->quantity;
            $batch->save();

            StockConsumption::create([
                'inventory_item_id' => $batch->inventory_item_id,
                'inventory_batch_id' => $batch->id,
                'quantity' => $request->quantity,
                'department_id' => $request->department_id,
                'consumption_date' => date('Y-m-d'),
                'reason' => $request->reason,
                'consumed_by' => Auth::id(),
            ]);
            if (function_exists('activity')) {
                activity('inventory')->performedOn($batch)->causedBy(Auth::user())->withProperties(['quantity' => $request->integer('quantity')])->log('Recorded stock consumption');
            }

            // Low stock trigger notification
            $item = $batch->inventoryItem;
            if ($item->stock <= $item->minimum_stock) {
                $admins = User::whereHas('roles', function ($q) {
                    $q->where('slug', 'admin');
                })->get();

                foreach ($admins as $admin) {
                    InAppNotification::create([
                        'user_id' => $admin->id,
                        'title' => 'Low Stock Alert',
                        'message' => 'Material '.$item->name.' has fallen below min stock level.',
                        'action_url' => route('inventory.stock.index'),
                    ]);
                }
            }
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Stock consumption logged successfully.']);
        }

        return redirect()->route('inventory.consumptions.index')->with('success', 'Stock consumption logged successfully.');
    }

    public function quickAddSupplier(Request $request)
    {
        $this->authorize('inventory.purchase');

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $supplier = Supplier::create([
            'name' => trim($request->input('name')),
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'id' => $supplier->id,
            'name' => $supplier->name,
        ]);
    }
}
