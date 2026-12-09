<?php

namespace App\Http\Controllers;

use App\Exports\StockMonitoringExport;
use App\Models\Department;
use App\Models\InventoryBatch;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\PurchaseItem;
use App\Models\Setting;
use App\Models\Supplier;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class StockMonitoringController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('inventory.view');
        $nearMonths = max(1, min(24, (int) Setting::get('inventory_near_expiry_months', 6)));
        $criticalDays = max(1, min(90, (int) Setting::get('inventory_critical_expiry_days', 30)));
        if ($request->integer('batch_details')) {
            $batch = InventoryBatch::with(['inventoryItem.category', 'supplier'])->withSum('consumptions', 'quantity')->findOrFail($request->integer('batch_details'));
            $receipts = PurchaseItem::with('purchase')->where('inventory_item_id', $batch->inventory_item_id)->where('batch_number', $batch->batch_number)->orderByDesc('id')->get();
            $usable = InventoryBatch::usable()->whereKey($batch->id)->exists() ? $batch->quantity : 0;

            return response()->json(['html' => view('inventory.partials.batch_details', compact('batch', 'receipts', 'usable'))->render()]);
        }
        $tab = in_array($request->input('tab'), ['low', 'out', 'near', 'expired']) ? $request->input('tab') : 'all';
        $search = trim((string) $request->input('search', ''));
        $items = InventoryItem::with('category')->withSum(['batches as available_stock' => fn ($q) => $q->usable()], 'quantity');
        $applyItem = function ($query) use ($request) {
            if ($request->integer('category')) {
                $query->where('inventory_category_id', $request->integer('category'));
            }
            if ($request->integer('item')) {
                $query->whereKey($request->integer('item'));
            }
        };
        $applyItem($items);
        $batches = InventoryBatch::with(['inventoryItem.category', 'supplier'])->where('quantity', '>', 0)->whereHas('inventoryItem', $applyItem);
        if ($search !== '') {
            $items->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('item_code', 'like', "%{$search}%"));
            $batches->where(fn ($q) => $q->where('batch_number', 'like', "%{$search}%")
                ->orWhereHas('inventoryItem', fn ($i) => $i->where('name', 'like', "%{$search}%")->orWhere('item_code', 'like', "%{$search}%"))
                ->orWhereHas('supplier', fn ($s) => $s->where('name', 'like', "%{$search}%")));
        }
        $stock = InventoryBatch::usableStockQuery();
        if ($request->integer('supplier')) {
            $batches->where('supplier_id', $request->integer('supplier'));
        }
        $expiry = $request->input('expiry');
        if ($expiry === 'expired') {
            $batches->whereDate('expiry_date', '<', today());
        } elseif (in_array($expiry, ['30', '60', '90', '6months'], true)) {
            $end = $expiry === '6months' ? today()->addMonths(6) : today()->addDays((int) $expiry);
            $batches->whereBetween('expiry_date', [today()->toDateString(), $end->toDateString()]);
        }
        if ($request->input('stock_status') === 'usable') {
            $batches->usable();
        }
        if ($request->input('stock_status') === 'critical') {
            $batches->whereBetween('expiry_date', [today()->toDateString(), today()->addDays($criticalDays)->toDateString()]);
        }
        $out = (clone $items)->where('is_active', true)->where($stock, '=', 0);
        $low = (clone $items)->where('is_active', true)->where('minimum_stock', '>', 0)
            ->where(fn ($q) => $q->where('maximum_stock', 0)->orWhereColumn('maximum_stock', '>=', 'minimum_stock'))
            ->where($stock, '>', 0)->whereRaw('('.$stock->toSql().') < minimum_stock', $stock->getBindings());
        $near = (clone $batches)->usable()->whereDate('expiry_date', '<=', today()->addMonths($nearMonths));
        $expired = (clone $batches)->whereDate('expiry_date', '<', today());
        $counts = ['all' => (clone $batches)->count(), 'low' => (clone $low)->count(), 'out' => (clone $out)->count(), 'near' => (clone $near)->count(), 'expired' => (clone $expired)->count()];
        $valuation = (clone $batches)->usable()->sum(DB::raw('quantity * cost'));
        $unknownCosts = (clone $batches)->usable()->whereNull('cost')->count();
        $active = (clone $batches)->usable()->count();
        $query = match ($tab) {
            'low' => $low, 'out' => $out, 'near' => $near, 'expired' => $expired, default => $batches
        };
        $perPage = in_array($request->integer('per_page'), [15, 25, 50, 100]) ? $request->integer('per_page') : 15;
        $itemTab = in_array($tab, ['low', 'out']);
        $allowedSorts = $itemTab ? ['id', 'name', 'item_code', 'available_stock', 'minimum_stock', 'maximum_stock'] : ['id', 'batch_number', 'expiry_date', 'quantity', 'cost'];
        $sort = in_array($request->input('sort'), $allowedSorts) ? $request->input('sort') : 'id';
        $direction = $request->input('direction') === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sort, $direction)->orderBy('id');
        if (in_array($request->input('export'), ['pdf', 'excel'], true)) {
            $rows = $query->get()->map(function ($record) use ($itemTab, $nearMonths, $criticalDays) {
                if ($itemTab) {
                    return [$record->item_code, $record->name, $record->category?->name, $record->unit, $record->stock, $record->minimum_stock, $record->maximum_stock ?: 'Unlimited', $record->suggested_replenishment ?? 'Review thresholds'];
                }

                return [$record->inventoryItem->item_code, $record->inventoryItem->name, $record->inventoryItem->category?->name, $record->batch_number, $record->expiry_date?->format('Y-m-d') ?? 'Not applicable', $record->quantity, $record->inventoryItem->unit, $record->cost, $record->cost === null ? null : $record->quantity * $record->cost, $record->supplier?->name, $record->expiryStatus($nearMonths, $criticalDays)];
            })->all();
            $headings = $itemTab ? ['Code', 'Item', 'Category', 'Unit', 'Usable stock', 'Minimum', 'Maximum', 'Suggested replenishment'] : ['Code', 'Item', 'Category', 'Batch', 'Expiry', 'Physical quantity', 'Unit', 'Unit cost', 'Remaining value', 'Supplier', 'Batch status'];
            if ($request->input('export') === 'pdf') {
                return Pdf::loadView('inventory.exports.stock', compact('headings', 'rows', 'tab'))->setPaper('a4', 'landscape')->download('Stock_Status.pdf');
            }

            return Excel::download(new StockMonitoringExport($headings, $rows), 'Stock_Status.xlsx');
        }
        $records = $query->paginate($perPage)->withQueryString();
        $categories = InventoryCategory::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get(['id', 'name']);
        $itemOptions = InventoryItem::orderBy('name')->get(['id', 'name', 'item_code']);
        $items = InventoryItem::where('is_active', true)->orderBy('name')->get();
        $batches = InventoryBatch::with('inventoryItem')->usable()->get();
        $departments = Department::where('is_active', true)->get();
        $catalogueEmpty = ! InventoryItem::exists();
        $data = compact('tab', 'counts', 'valuation', 'unknownCosts', 'nearMonths', 'criticalDays', 'active', 'records', 'categories', 'suppliers', 'itemOptions', 'search', 'catalogueEmpty');
        if ($request->ajax()) {
            return response()->json(['html' => view('inventory.partials.stock_monitor', $data)->render(), 'usableBatches' => $batches->map(fn ($batch) => ['id' => $batch->id, 'quantity' => $batch->quantity, 'label' => $batch->inventoryItem->name.' · '.$batch->batch_number.' · '.$batch->quantity.' '.$batch->inventoryItem->unit])]);
        }

        return view('inventory.stock_monitor', $data + compact('items', 'batches', 'departments'));
    }
}
