<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PurchaseOrdersDashboardTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $unauthUser;
    protected InventoryCategory $catA;
    protected InventoryCategory $catB;
    protected Supplier $supplier;
    protected InventoryItem $itemA;
    protected InventoryItem $itemB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create(['status' => 'active']);
        $adminRole = Role::where('slug', 'admin')->first() ?: Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->unauthUser = User::factory()->create(['status' => 'active']);

        $this->catA = InventoryCategory::firstOrCreate(['name' => 'Reagents PO'], ['is_active' => true]);
        $this->catB = InventoryCategory::firstOrCreate(['name' => 'Consumables PO'], ['is_active' => true]);
        $this->supplier = Supplier::firstOrCreate(['name' => 'PO Test Supplier'], ['is_active' => true]);

        $this->itemA = InventoryItem::create([
            'item_code' => 'PO-ITM-A',
            'name' => 'Reagent Alpha',
            'inventory_category_id' => $this->catA->id,
            'unit' => 'kit',
            'minimum_stock' => 5,
            'maximum_stock' => 50,
            'is_active' => true,
        ]);

        $this->itemB = InventoryItem::create([
            'item_code' => 'PO-ITM-B',
            'name' => 'Tube Beta',
            'inventory_category_id' => $this->catB->id,
            'unit' => 'box',
            'minimum_stock' => 10,
            'maximum_stock' => 100,
            'is_active' => true,
        ]);
    }

    public function test_purchase_orders_dashboard_4_kpis_last_3_days_and_no_join_duplication(): void
    {
        // Old purchase (10 days ago)
        $oldPur = Purchase::create([
            'purchase_number' => 'PUR-OLD-01',
            'supplier_id' => $this->supplier->id,
            'invoice_number' => 'INV-OLD-01',
            'purchase_date' => today()->subDays(10)->toDateString(),
            'total_cost' => 999.00,
            'created_by' => $this->adminUser->id,
        ]);
        PurchaseItem::create([
            'purchase_id' => $oldPur->id,
            'inventory_item_id' => $this->itemA->id,
            'batch_number' => 'B-OLD',
            'expiry_date' => today()->addMonths(6)->toDateString(),
            'quantity' => 1,
            'unit_cost' => 999,
            'total_cost' => 999,
        ]);

        // Recent multi-item purchase (today): Item A = 1000, Item B = 500 -> Total 1500
        $recentPur = Purchase::create([
            'purchase_number' => 'PUR-NEW-01',
            'supplier_id' => $this->supplier->id,
            'invoice_number' => 'INV-NEW-01',
            'purchase_date' => today()->toDateString(),
            'total_cost' => 1500.00,
            'created_by' => $this->adminUser->id,
        ]);
        PurchaseItem::create([
            'purchase_id' => $recentPur->id,
            'inventory_item_id' => $this->itemA->id,
            'batch_number' => 'B-NEW-A',
            'expiry_date' => today()->addMonths(6)->toDateString(),
            'quantity' => 10,
            'unit_cost' => 100,
            'total_cost' => 1000,
        ]);
        PurchaseItem::create([
            'purchase_id' => $recentPur->id,
            'inventory_item_id' => $this->itemB->id,
            'batch_number' => 'B-NEW-B',
            'expiry_date' => today()->addMonths(6)->toDateString(),
            'quantity' => 5,
            'unit_cost' => 100,
            'total_cost' => 500,
        ]);

        $page = $this->actingAs($this->adminUser)->get(route('inventory.purchases.index'));
        $page->assertStatus(200);
        $page->assertSee('Purchase Orders');
        $page->assertSee('Total Purchases');
        $page->assertSee('Total Purchase Value');
        $page->assertSee('Distinct Items Received');
        $page->assertSee('Suppliers With Purchases');
        $page->assertSee('PUR-NEW-01');
        $page->assertDontSee('PUR-OLD-01');

        // Default last_3_days scoped to supplier: 1 purchase, ₹1500 (not duplicated to 3000!), 2 distinct items
        $ajax = $this->actingAs($this->adminUser)->getJson(
            route('inventory.purchases.index', ['supplier_id' => $this->supplier->id]),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $ajax->assertStatus(200);
        $kpis = $ajax->json('kpis');
        $this->assertSame(1, $kpis['totalPurchases']);
        $this->assertEquals(1500.0, $kpis['totalPurchaseValue']);
        $this->assertSame(2, $kpis['distinctItemsReceived']);
        $this->assertSame(1, $kpis['suppliersWithPurchases']);
        $this->assertFalse($kpis['isCategoryFiltered']);

        // Category filter for catA: value is 1000 (matching line item), distinct items = 1
        $catAjax = $this->actingAs($this->adminUser)->getJson(
            route('inventory.purchases.index', ['supplier_id' => $this->supplier->id, 'category_id' => $this->catA->id]),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $catAjax->assertStatus(200);
        $catKpis = $catAjax->json('kpis');
        $this->assertTrue($catKpis['isCategoryFiltered']);
        $this->assertEquals(1000.0, $catKpis['totalPurchaseValue']);
        $this->assertSame(1, $catKpis['distinctItemsReceived']);
    }

    public function test_multi_item_ajax_purchase_store_duplicate_invoice_idempotency_and_stock_sync(): void
    {
        // Reject expired stock
        $expired = $this->actingAs($this->adminUser)->postJson(route('inventory.purchases.store'), [
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'inventory_item_id' => $this->itemA->id,
                'batch_number' => 'B-EXP',
                'expiry_date' => today()->subDay()->toDateString(),
                'quantity' => 5,
                'unit_cost' => 10,
            ]],
        ]);
        $expired->assertStatus(422)->assertJsonValidationErrors(['items.0.expiry_date']);

        // Valid multi-item purchase
        $idem = 'pur-idem-' . uniqid();
        $ok = $this->actingAs($this->adminUser)->postJson(route('inventory.purchases.store'), [
            'supplier_id' => $this->supplier->id,
            'invoice_number' => 'SUP-DUP-900',
            'purchase_date' => today()->toDateString(),
            'idempotency_key' => $idem,
            'items' => [
                [
                    'inventory_item_id' => $this->itemA->id,
                    'batch_number' => 'B-MULTI-A',
                    'expiry_date' => today()->addMonths(12)->toDateString(),
                    'quantity' => 12,
                    'unit_cost' => 50,
                ],
                [
                    'inventory_item_id' => $this->itemB->id,
                    'batch_number' => 'B-MULTI-B',
                    'expiry_date' => today()->addMonths(12)->toDateString(),
                    'quantity' => 8,
                    'unit_cost' => 25,
                ],
            ],
        ]);
        $ok->assertStatus(200)->assertJson(['success' => true]);
        $this->assertEquals(800.0, (float) $ok->json('purchase.total_cost'));
        $this->assertSame(12, (int) $this->itemA->fresh()->stock);
        $this->assertSame(8, (int) $this->itemB->fresh()->stock);

        // Duplicate invoice warning (409)
        $dupInv = $this->actingAs($this->adminUser)->postJson(route('inventory.purchases.store'), [
            'supplier_id' => $this->supplier->id,
            'invoice_number' => 'sup-dup-900',
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'inventory_item_id' => $this->itemA->id,
                'batch_number' => 'B-MULTI-A2',
                'expiry_date' => today()->addMonths(12)->toDateString(),
                'quantity' => 2,
                'unit_cost' => 50,
            ]],
        ]);
        $dupInv->assertStatus(409)->assertJson(['duplicate_warning' => true]);

        // Duplicate idempotency key (409)
        $dupIdem = $this->actingAs($this->adminUser)->postJson(route('inventory.purchases.store'), [
            'supplier_id' => $this->supplier->id,
            'invoice_number' => 'SUP-UNIQUE-901',
            'purchase_date' => today()->toDateString(),
            'idempotency_key' => $idem,
            'items' => [[
                'inventory_item_id' => $this->itemA->id,
                'batch_number' => 'B-MULTI-A3',
                'expiry_date' => today()->addMonths(12)->toDateString(),
                'quantity' => 2,
                'unit_cost' => 50,
            ]],
        ]);
        $dupIdem->assertStatus(409);

        // Quick-add supplier
        $supResp = $this->actingAs($this->adminUser)->postJson(route('inventory.suppliers.quick-add'), [
            'name' => 'Quick PO Supplier ' . uniqid(),
        ]);
        $supResp->assertStatus(200)->assertJson(['success' => true]);
    }

    public function test_purchase_details_pdf_exports_and_permissions(): void
    {
        $pur = Purchase::create([
            'purchase_number' => 'PUR-EXP-01',
            'supplier_id' => $this->supplier->id,
            'invoice_number' => 'INV-EXP-01',
            'purchase_date' => today()->toDateString(),
            'total_cost' => 400.00,
            'created_by' => $this->adminUser->id,
        ]);
        PurchaseItem::create([
            'purchase_id' => $pur->id,
            'inventory_item_id' => $this->itemA->id,
            'batch_number' => 'B-EXP-01',
            'expiry_date' => today()->addMonths(6)->toDateString(),
            'quantity' => 4,
            'unit_cost' => 100,
            'total_cost' => 400,
        ]);

        // Unauth blocked
        $this->actingAs($this->unauthUser)->get(route('inventory.purchases.index'))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('inventory.purchases.details', $pur->id))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('inventory.purchases.pdf', $pur->id))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('inventory.purchases.export.pdf'))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('inventory.purchases.export.excel'))->assertStatus(403);

        // Admin details, PDF voucher, PDF & Excel exports
        $details = $this->actingAs($this->adminUser)->getJson(route('inventory.purchases.details', $pur->id));
        $details->assertStatus(200);
        $this->assertCount(1, $details->json('items'));

        $voucher = $this->actingAs($this->adminUser)->get(route('inventory.purchases.pdf', $pur->id));
        $voucher->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $voucher->headers->get('content-type'));

        $pdf = $this->actingAs($this->adminUser)->get(route('inventory.purchases.export.pdf', ['date_range' => 'last_3_days']));
        $pdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('content-type'));

        $excel = $this->actingAs($this->adminUser)->get(route('inventory.purchases.export.excel', ['date_range' => 'last_3_days']));
        $excel->assertStatus(200);
    }
}
