<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\InventoryBatch;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StockMonitoringTest extends TestCase
{
    use DatabaseTransactions;

    public function test_threshold_boundaries_invalid_configuration_and_pagination_counts(): void
    {
        $admin = User::whereHas('roles', fn ($q) => $q->where('slug', 'admin'))->firstOrFail();
        $this->actingAs($admin);
        $category = InventoryCategory::create(['name' => 'Boundary regression', 'is_active' => true]);
        for ($i = 0; $i < 17; $i++) {
            $item = InventoryItem::create(['item_code' => 'BOUND-'.uniqid(), 'name' => 'Boundary '.$i, 'inventory_category_id' => $category->id, 'unit' => 'Box of 100', 'minimum_stock' => 10, 'maximum_stock' => 30, 'is_active' => true]);
            InventoryBatch::create(['inventory_item_id' => $item->id, 'batch_number' => uniqid(), 'quantity' => 10, 'cost' => 2, 'expiry_date' => today()]);
        }
        $this->assertFalse($item->is_low_stock);
        $this->assertSame('in_stock', $item->stock_health['key']);
        $this->assertSame(20, $item->suggested_replenishment);
        $item->update(['minimum_stock' => 20, 'maximum_stock' => 5]);
        $this->assertNull($item->suggested_replenishment);
        $this->assertSame('configuration_needed', $item->stock_health['key']);
        $this->get(route('inventory.stock.index', ['category' => $category->id, 'per_page' => 15]))->assertOk()->assertViewHas('records', fn ($records) => $records->count() === 15 && $records->total() === 17)->assertViewHas('counts', fn ($counts) => $counts['all'] === 17 && $counts['low'] === 0);
        $item->update(['maximum_stock' => 0]);
        $this->assertSame(10, $item->suggested_replenishment);
        $this->get(route('inventory.stock.index', ['category' => $category->id, 'tab' => 'low']))->assertOk()->assertViewHas('counts', fn ($counts) => $counts['low'] === 1);
    }

    public function test_stock_monitor_and_exports_require_inventory_permission(): void
    {
        $user = User::create(['employee_id' => 'NO-STOCK-'.uniqid(), 'name' => 'No inventory access', 'email' => uniqid().'@example.test', 'password' => bcrypt('test-password'), 'status' => 'active']);
        $this->actingAs($user);
        foreach ([[], ['export' => 'pdf'], ['export' => 'excel'], ['batch_details' => 1]] as $parameters) {
            $this->get(route('inventory.stock.index', $parameters))->assertForbidden();
        }
    }

    public function test_receiving_consuming_details_exports_and_all_inventory_pages(): void
    {
        $admin = User::whereHas('roles', fn ($q) => $q->where('slug', 'admin'))->firstOrFail();
        $this->actingAs($admin);
        $category = InventoryCategory::create(['name' => 'Cycle regression', 'is_active' => true]);
        $supplier = Supplier::create(['name' => 'Cycle supplier', 'is_active' => true]);
        $department = Department::firstOrFail();
        $item = InventoryItem::create(['item_code' => 'CYCLE-'.uniqid(), 'name' => 'Cycle reagent', 'inventory_category_id' => $category->id, 'unit' => 'Vial', 'minimum_stock' => 10, 'maximum_stock' => 30, 'is_active' => true]);
        $this->postJson(route('inventory.purchases.store'), ['supplier_id' => $supplier->id, 'purchase_date' => today()->toDateString(), 'items' => [['inventory_item_id' => $item->id, 'batch_number' => 'CYCLE-BATCH', 'expiry_date' => today()->addDays(20)->toDateString(), 'quantity' => 20, 'unit_cost' => 12.50]]])->assertOk();
        $batch = $item->batches()->firstOrFail();
        $this->assertSame(20, $item->fresh()->stock);
        $this->get(route('inventory.stock.index', ['item' => $item->id]))->assertOk()->assertViewHas('valuation', fn ($value) => (float) $value === 250.0);
        $this->postJson(route('inventory.consumptions.store'), ['inventory_batch_id' => $batch->id, 'quantity' => 13, 'department_id' => $department->id])->assertOk();
        $this->assertSame(7, $item->fresh()->stock);
        $this->assertSame(13, (int) $batch->consumptions()->sum('quantity'));
        foreach (['items', 'stock', 'purchases', 'consumptions'] as $page) {
            $this->get(route('inventory.'.$page.'.index'))->assertOk();
        }
        $this->get(route('inventory.stock.index', ['item' => $item->id]))->assertOk()->assertViewHas('valuation', fn ($value) => (float) $value === 87.5);
        $this->getJson(route('inventory.stock.index', ['batch_details' => $batch->id]))->assertOk()->assertJsonStructure(['html'])->assertSee('CYCLE-BATCH');
        foreach (['pdf', 'excel'] as $format) {
            $this->get(route('inventory.stock.index', ['item' => $item->id, 'export' => $format]))->assertOk()->assertDownload();
        }
        $this->postJson(route('inventory.consumptions.store'), ['inventory_batch_id' => $batch->id, 'quantity' => 8, 'department_id' => $department->id])->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $batch->update(['expiry_date' => today()->subDay()]);
        $this->postJson(route('inventory.consumptions.store'), ['inventory_batch_id' => $batch->id, 'quantity' => 1, 'department_id' => $department->id])->assertUnprocessable()->assertJsonValidationErrors('inventory_batch_id');
        $this->assertSame(7, (int) $batch->fresh()->quantity);
        $this->assertSame(0, $item->fresh()->stock);
    }

    public function test_current_stock_monitor_aggregates_usable_batches_and_includes_never_received_items(): void
    {
        $admin = User::whereHas('roles', fn ($q) => $q->where('slug', 'admin'))->firstOrFail();
        $category = InventoryCategory::create(['name' => 'Monitor regression', 'is_active' => true]);
        $item = InventoryItem::create(['item_code' => 'MON-'.uniqid(), 'name' => 'Monitor sample', 'inventory_category_id' => $category->id, 'unit' => 'Vial', 'minimum_stock' => 10, 'maximum_stock' => 30, 'is_active' => true]);
        InventoryItem::create(['item_code' => 'EMPTY-'.uniqid(), 'name' => 'Never received', 'inventory_category_id' => $category->id, 'unit' => 'Vial', 'minimum_stock' => 5, 'maximum_stock' => 20, 'is_active' => true]);
        foreach ([[3, 20], [4, 90], [100, -1]] as [$quantity, $days]) {
            InventoryBatch::create(['inventory_item_id' => $item->id, 'batch_number' => uniqid(), 'quantity' => $quantity, 'cost' => 2, 'expiry_date' => today()->addDays($days)]);
        }
        $this->assertSame(7, $item->stock);
        $this->assertSame(107, (int) $item->batches()->sum('quantity'));
        $response = $this->actingAs($admin)->get(route('inventory.stock.index', ['category' => $category->id]));
        $response->assertOk()->assertViewHas('valuation', fn ($value) => (float) $value === 14.0)
            ->assertViewHas('counts', fn ($counts) => $counts === ['all' => 3, 'low' => 1, 'out' => 1, 'near' => 2, 'expired' => 1]);
        $this->get(route('inventory.stock.index', ['category' => $category->id, 'tab' => 'out']))->assertOk()->assertSee('Never received');
        $this->getJson(route('inventory.stock.index', ['category' => $category->id]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonStructure(['html']);
        $this->get(route('inventory.stock.index', ['category' => $category->id, 'expiry' => '30']))->assertOk()->assertViewHas('counts', fn ($counts) => $counts['all'] === 1 && $counts['out'] === 1 && $counts['low'] === 1);
        $this->get(route('inventory.stock.index', ['category' => $category->id, 'expiry' => 'expired']))->assertOk()->assertViewHas('valuation', fn ($value) => (float) $value === 0.0)->assertViewHas('counts', fn ($counts) => $counts['expired'] === 1);
    }
}
