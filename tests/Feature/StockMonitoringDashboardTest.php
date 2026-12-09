<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\InventoryBatch;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StockMonitoringDashboardTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $viewerUser;
    protected User $unauthUser;
    protected InventoryCategory $category;
    protected Supplier $supplier;
    protected Department $department;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create(['status' => 'active']);
        $adminRole = Role::where('slug', 'admin')->first() ?: Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->viewerUser = User::factory()->create(['status' => 'active']);
        $viewPerm = Permission::firstOrCreate(['slug' => 'inventory.view'], ['name' => 'View Inventory', 'module' => 'inventory']);
        $viewerRole = Role::create(['name' => 'Inv Stock Viewer', 'slug' => 'inv_stock_viewer_' . uniqid()]);
        $viewerRole->permissions()->attach($viewPerm->id);
        $this->viewerUser->roles()->attach($viewerRole->id);

        $this->unauthUser = User::factory()->create(['status' => 'active']);

        $this->category = InventoryCategory::firstOrCreate(['name' => 'Reagents'], ['is_active' => true]);
        $this->supplier = Supplier::firstOrCreate(['name' => 'Alpha Diagnostics'], ['is_active' => true]);
        $this->department = Department::firstOrCreate(['name' => 'Biochemistry'], ['is_active' => true]);
    }

    public function test_stock_status_kpis_tabs_expiry_and_item_without_batches(): void
    {
        // 1. Out of stock item with zero batches
        $outItem = InventoryItem::create([
            'item_code' => 'INV-OUT-01',
            'name' => 'Out Item Zero Batches',
            'inventory_category_id' => $this->category->id,
            'unit' => 'kit',
            'minimum_stock' => 5,
            'maximum_stock' => 20,
            'is_active' => true,
        ]);

        // 2. Low stock item with two batches summing to 6 (< minimum 10)
        $lowItem = InventoryItem::create([
            'item_code' => 'INV-LOW-01',
            'name' => 'Low Stock Multi Batch',
            'inventory_category_id' => $this->category->id,
            'unit' => 'bottle',
            'minimum_stock' => 10,
            'maximum_stock' => 30,
            'is_active' => true,
        ]);

        // Critical expiry usable batch (4 units, expires in 15 days, cost 100)
        $critBatch = InventoryBatch::create([
            'inventory_item_id' => $lowItem->id,
            'batch_number' => 'B-CRIT-01',
            'expiry_date' => today()->addDays(15)->toDateString(),
            'quantity' => 4,
            'cost' => 100,
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->subDays(10)->toDateString(),
        ]);

        // No-expiry usable batch (2 units, cost 50)
        InventoryBatch::create([
            'inventory_item_id' => $lowItem->id,
            'batch_number' => 'B-NOEXP-01',
            'expiry_date' => null,
            'quantity' => 2,
            'cost' => 50,
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->subDays(5)->toDateString(),
        ]);

        // Expired batch (10 units, cost 200) — must NOT count toward usable stock or valuation!
        InventoryBatch::create([
            'inventory_item_id' => $lowItem->id,
            'batch_number' => 'B-EXP-01',
            'expiry_date' => today()->subDays(5)->toDateString(),
            'quantity' => 10,
            'cost' => 200,
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->subDays(60)->toDateString(),
        ]);

        // All batches tab
        $allResp = $this->actingAs($this->adminUser)->get(route('inventory.stock.index', ['category' => $this->category->id]));
        $allResp->assertStatus(200);
        $allResp->assertSee('Stock Status');
        $allResp->assertSee('Active Stock Batches');
        $allResp->assertSee('Usable Stock Value');
        $allResp->assertSee('B-CRIT-01');
        $allResp->assertSee('Critical Expiry');
        $allResp->assertSee('B-NOEXP-01');
        $allResp->assertSee('No expiry');
        $allResp->assertSee('B-EXP-01');
        $allResp->assertSee('5 days expired');

        // Out of stock tab includes item without batches
        $outResp = $this->actingAs($this->adminUser)->get(route('inventory.stock.index', ['tab' => 'out', 'search' => 'INV-OUT-01']));
        $outResp->assertStatus(200);
        $outResp->assertSee('Out Item Zero Batches');
        $outResp->assertSee('20 kit'); // suggested replenishment 20 - 0

        // Low stock tab aggregates both usable batches (4 + 2 = 6 < 10)
        $lowResp = $this->actingAs($this->adminUser)->get(route('inventory.stock.index', ['tab' => 'low', 'search' => 'INV-LOW-01']));
        $lowResp->assertStatus(200);
        $lowResp->assertSee('Low Stock Multi Batch');
        $lowResp->assertSee('6 bottle');
        $lowResp->assertSee('24 bottle'); // suggested replenishment 30 - 6

        // Near expiry tab includes B-CRIT-01
        $nearResp = $this->actingAs($this->adminUser)->get(route('inventory.stock.index', ['tab' => 'near', 'search' => 'B-CRIT-01']));
        $nearResp->assertStatus(200);
        $nearResp->assertSee('B-CRIT-01');

        // Expired tab includes B-EXP-01
        $expResp = $this->actingAs($this->adminUser)->get(route('inventory.stock.index', ['tab' => 'expired', 'search' => 'B-EXP-01']));
        $expResp->assertStatus(200);
        $expResp->assertSee('B-EXP-01');
    }

    public function test_purchase_and_consumption_reconcile_across_all_4_inventory_pages(): void
    {
        $item = InventoryItem::create([
            'item_code' => 'INV-REC-01',
            'name' => 'Reconciled Reagent',
            'inventory_category_id' => $this->category->id,
            'unit' => 'ml',
            'minimum_stock' => 10,
            'maximum_stock' => 50,
            'is_active' => true,
        ]);

        // 1. Purchase 20 units @ ₹100
        $purResp = $this->actingAs($this->adminUser)->post(route('inventory.purchases.store'), [
            'supplier_id' => $this->supplier->id,
            'invoice_number' => 'SUP-INV-77',
            'purchase_date' => today()->toDateString(),
            'items' => [
                [
                    'inventory_item_id' => $item->id,
                    'batch_number' => 'B-REC-100',
                    'expiry_date' => today()->addMonths(8)->toDateString(),
                    'quantity' => 20,
                    'unit_cost' => 100,
                ],
            ],
        ]);
        $purResp->assertRedirect();

        $batch = InventoryBatch::where('inventory_item_id', $item->id)->where('batch_number', 'B-REC-100')->firstOrFail();
        $this->assertSame(20, (int) $item->fresh()->stock);

        // Verify all 4 Inventory child pages
        $this->actingAs($this->adminUser)->get(route('inventory.items.index', ['search' => 'INV-REC-01']))
            ->assertStatus(200)->assertSee('20');
        $this->actingAs($this->adminUser)->get(route('inventory.stock.index', ['search' => 'B-REC-100']))
            ->assertStatus(200)->assertSee('20 ml')->assertSee('2,000.00');
        $this->actingAs($this->adminUser)->get(route('inventory.purchases.index', ['item' => $item->id]))
            ->assertStatus(200)->assertSee('SUP-INV-77');
        $this->actingAs($this->adminUser)->get(route('inventory.consumptions.index'))
            ->assertStatus(200);

        // 2. Consume 15 units -> remaining 5 units (now Low Stock since 5 < 10)
        $conResp = $this->actingAs($this->adminUser)->post(route('inventory.consumptions.store'), [
            'inventory_batch_id' => $batch->id,
            'department_id' => $this->department->id,
            'quantity' => 15,
            'notes' => 'Routine testing',
        ]);
        $conResp->assertRedirect();

        $this->assertSame(5, (int) $item->fresh()->stock);
        $this->assertTrue($item->fresh()->is_low_stock);

        $this->actingAs($this->adminUser)->get(route('inventory.items.index', ['search' => 'INV-REC-01']))
            ->assertStatus(200)->assertSee('5');
        $this->actingAs($this->adminUser)->get(route('inventory.stock.index', ['search' => 'B-REC-100']))
            ->assertStatus(200)->assertSee('5 ml')->assertSee('500.00');
        $this->actingAs($this->adminUser)->get(route('inventory.stock.index', ['tab' => 'low', 'search' => 'INV-REC-01']))
            ->assertStatus(200)->assertSee('Reconciled Reagent')->assertSee('45 ml');
        $this->actingAs($this->adminUser)->get(route('inventory.consumptions.index', ['item' => $item->id]))
            ->assertStatus(200)->assertSee('B-REC-100');
    }

    public function test_ajax_filters_batch_details_exports_and_permissions(): void
    {
        $item = InventoryItem::create([
            'item_code' => 'INV-EXP-99',
            'name' => 'Export Check Item',
            'inventory_category_id' => $this->category->id,
            'unit' => 'box',
            'minimum_stock' => 2,
            'maximum_stock' => 10,
            'is_active' => true,
        ]);

        $batch = InventoryBatch::create([
            'inventory_item_id' => $item->id,
            'batch_number' => 'B-EXP-99',
            'expiry_date' => today()->addDays(25)->toDateString(),
            'quantity' => 5,
            'cost' => 250,
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->toDateString(),
        ]);

        // Unauth blocked
        $this->actingAs($this->unauthUser)->get(route('inventory.stock.index'))->assertStatus(403);

        // Viewer can view & export, but does not see Replenish or Record usage
        $viewerPage = $this->actingAs($this->viewerUser)->get(route('inventory.stock.index', ['search' => 'B-EXP-99']));
        $viewerPage->assertStatus(200);
        $viewerPage->assertDontSee('data-usage=', false);

        // AJAX JSON response
        $ajax = $this->actingAs($this->adminUser)->getJson(
            route('inventory.stock.index', ['expiry' => '30', 'search' => 'B-EXP-99']),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $ajax->assertStatus(200)->assertJsonStructure(['html', 'usableBatches']);
        $this->assertStringContainsString('B-EXP-99', $ajax->json('html'));

        // Batch details drawer
        $details = $this->actingAs($this->adminUser)->getJson(
            route('inventory.stock.index', ['batch_details' => $batch->id])
        );
        $details->assertStatus(200)->assertJsonStructure(['html']);
        $this->assertStringContainsString('B-EXP-99', $details->json('html'));

        // Exports
        $pdf = $this->actingAs($this->viewerUser)->get(route('inventory.stock.index', ['export' => 'pdf']));
        $pdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('content-type'));

        $excel = $this->actingAs($this->viewerUser)->get(route('inventory.stock.index', ['export' => 'excel']));
        $excel->assertStatus(200);
    }
}
