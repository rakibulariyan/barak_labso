<?php

namespace App\Http\Controllers;

use App\Models\DocumentSequence;
use App\Models\Department;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryBatch;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockConsumption;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function itemIndex(Request $request)
    {
        $this->authorize('inventory.view');
        $perPage = (int)$request->input('per_page', 15);
        if (!in_array($perPage, [15, 25, 50, 100])) {
            $perPage = 15;
        }
        $items = InventoryItem::with('category')->paginate($perPage)->withQueryString();
        $categories = InventoryCategory::where('is_active', true)->get();
        return view('inventory.items_list', compact('items', 'categories'));
    }

    public function itemStore(Request $request)
    {
        $this->authorize('inventory.create');

        $request->validate([
            'name' => 'required|string|max:255',
            'inventory_category_id' => 'required|exists:inventory_categories,id',
            'unit' => 'required|string|max:50',
            'minimum_stock' => 'required|integer|min:0',
            'maximum_stock' => 'required|integer|min:0',
        ]);

        $itemCode = DocumentSequence::generateNext('inventory_item', 'ITEM');

        InventoryItem::create([
            'item_code' => $itemCode,
            'name' => $request->name,
            'inventory_category_id' => $request->inventory_category_id,
            'unit' => $request->unit,
            'minimum_stock' => $request->minimum_stock,
            'maximum_stock' => $request->maximum_stock,
            'is_active' => true,
        ]);

        return redirect()->route('inventory.items.index')->with('success', 'Inventory item registered successfully.');
    }

    public function itemUpdate(Request $request, $id)
    {
        $this->authorize('inventory.create');

        $item = InventoryItem::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'inventory_category_id' => 'required|exists:inventory_categories,id',
            'unit' => 'required|string|max:50',
            'minimum_stock' => 'required|integer|min:0',
            'maximum_stock' => 'required|integer|min:0',
            'is_active' => 'required|boolean',
        ]);

        $item->update([
            'name' => $request->name,
            'inventory_category_id' => $request->inventory_category_id,
            'unit' => $request->unit,
            'minimum_stock' => $request->minimum_stock,
            'maximum_stock' => $request->maximum_stock,
            'is_active' => $request->boolean('is_active'),
        ]);

        if (function_exists('activity')) {
            activity('inventory')
                ->performedOn($item)
                ->causedBy(Auth::user())
                ->log("Updated inventory item {$item->item_code} ({$item->name})");
        }

        return redirect()->route('inventory.items.index')->with('success', "Inventory item '{$item->name}' updated successfully.");
    }

    public function itemToggle($id)
    {
        $this->authorize('inventory.create');

        $item = InventoryItem::findOrFail($id);
        $item->is_active = !$item->is_active;
        $item->save();

        $statusText = $item->is_active ? 'activated' : 'deactivated';
        return redirect()->route('inventory.items.index')->with('success', "Inventory item '{$item->name}' has been {$statusText}.");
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
            if ($hasBatches) $dependencies[] = "{$item->batches_count} stock batch(es)";
            if ($hasPurchases) $dependencies[] = "{$item->purchase_items_count} purchase record(s)";
            if ($hasConsumptions) $dependencies[] = "{$item->consumptions_count} consumption log(s)";

            $msg = "Cannot delete inventory item '{$item->name}' because it has linked clinical/operational records (" . implode(', ', $dependencies) . "). Please deactivate the item instead.";
            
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

    public function stockIndex()
    {
        $this->authorize('inventory.view');
        $batches = InventoryBatch::with(['inventoryItem', 'supplier'])->where('quantity', '>', 0)->get();
        
        $lowStock = InventoryItem::where('is_active', true)->get()->filter->is_low_stock;

        $nearExpiry = InventoryBatch::with('inventoryItem')
            ->where('quantity', '>', 0)
            ->where('expiry_date', '<=', date('Y-m-d', strtotime('+6 months')))
            ->where('expiry_date', '>', date('Y-m-d'))
            ->get();

        return view('inventory.stock_index', compact('batches', 'lowStock', 'nearExpiry'));
    }

    public function purchaseIndex(Request $request)
    {
        $this->authorize('inventory.purchase');
        $perPage = (int)$request->input('per_page', 15);
        if (!in_array($perPage, [15, 25, 50, 100])) {
            $perPage = 15;
        }
        $purchases = Purchase::with(['supplier', 'creator'])->latest()->paginate($perPage)->withQueryString();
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
                    ->first();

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
        });

        return redirect()->route('inventory.purchases.index')->with('success', 'Purchase order and stock received successfully.');
    }

    public function consumptionIndex()
    {
        $this->authorize('inventory.consume');
        $consumptions = StockConsumption::with(['inventoryItem', 'batch', 'department', 'consumer'])->latest()->get();
        $batches = InventoryBatch::with('inventoryItem')->where('quantity', '>', 0)->get();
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

        $batch = InventoryBatch::findOrFail($request->inventory_batch_id);

        if ($request->quantity > $batch->quantity) {
            return redirect()->back()->with('error', 'Insufficient batch stock. Available: ' . $batch->quantity);
        }

        DB::transaction(function () use ($request, $batch) {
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

            // Low stock trigger notification
            $item = $batch->inventoryItem;
            if ($item->stock <= $item->minimum_stock) {
                $admins = \App\Models\User::whereHas('roles', function($q) {
                    $q->where('slug', 'admin');
                })->get();

                foreach ($admins as $admin) {
                    \App\Models\InAppNotification::create([
                        'user_id' => $admin->id,
                        'title' => 'Low Stock Alert',
                        'message' => 'Material ' . $item->name . ' has fallen below min stock level.',
                        'action_url' => route('inventory.stock.index'),
                    ]);
                }
            }
        });

        return redirect()->route('inventory.consumptions.index')->with('success', 'Stock consumption logged successfully.');
    }

    public function quickAddSupplier(Request $request)
    {
        $this->authorize('inventory.purchase');

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $supplier = Supplier::create([
            'name'       => trim($request->input('name')),
            'is_active'  => true,
        ]);

        return response()->json([
            'success' => true,
            'id'      => $supplier->id,
            'name'    => $supplier->name,
        ]);
    }
}
