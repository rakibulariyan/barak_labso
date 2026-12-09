<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\InventoryBatch;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\Role;
use App\Models\StockConsumption;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StockConsumptionsDashboardTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $unauthUser;
    protected InventoryCategory $category;
    protected Supplier $supplier;
    protected Department $dept1;
    protected Department $dept2;
    protected InventoryItem $itemKit;
    protected InventoryItem $itemMl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create(['status' => 'active']);
        $adminRole = Role::where('slug', 'admin')->first() ?: Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->unauthUser = User::factory()->create(['status' => 'active']);

        $this->category = InventoryCategory::firstOrCreate(['name' => 'Consumptions Cat'], ['is_active' => true]);
        $this->supplier = Supplier::firstOrCreate(['name' => 'Consumptions Supplier'], ['is_active' => true]);
        $this->dept1 = Department::firstOrCreate(['name' => 'Haematology Con'], ['is_active' => true]);
        $this->dept2 = Department::firstOrCreate(['name' => 'Biochemistry Con'], ['is_active' => true]);

        $this->itemKit = InventoryItem::create([
            'item_code' => 'CON-KIT-1',
            'name' => 'CBC Reagent Kit',
            'inventory_category_id' => $this->category->id,
            'unit' => 'kit',
            'minimum_stock' => 2,
            'maximum_stock' => 20,
            'is_active' => true,
        ]);

        $this->itemMl = InventoryItem::create([
            'item_code' => 'CON-ML-1',
            'name' => 'Diluent Buffer',
            'inventory_category_id' => $this->category->id,
            'unit' => 'ml',
            'minimum_stock' => 50,
            'maximum_stock' => 500,
            'is_active' => true,
        ]);
    }

    public function test_consumptions_dashboard_4_kpis_last_3_days_and_cost_calculation(): void
    {
        $b1 = InventoryBatch::create([
            'inventory_item_id' => $this->itemKit->id,
            'batch_number' => 'B-CON-1',
            'expiry_date' => today()->addMonths(6)->toDateString(),
            'quantity' => 10,
            'cost' => 250.00,
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->toDateString(),
        ]);

        $b2 = InventoryBatch::create([
            'inventory_item_id' => $this->itemMl->id,
            'batch_number' => 'B-CON-2',
            'expiry_date' => today()->addMonths(6)->toDateString(),
            'quantity' => 200,
            'cost' => 5.00,
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->toDateString(),
        ]);

        // Old consumption (10 days ago)
        StockConsumption::create([
            'inventory_item_id' => $this->itemKit->id,
            'inventory_batch_id' => $b1->id,
            'quantity' => 1,
            'department_id' => $this->dept1->id,
            'consumption_date' => today()->subDays(10)->toDateString(),
            'reason' => 'Old usage',
            'consumed_by' => $this->adminUser->id,
        ]);

        // Recent consumptions (today): 2 kits @ 250 = 500 + 20 ml @ 5 = 100 -> Total Cost 600
        StockConsumption::create([
            'inventory_item_id' => $this->itemKit->id,
            'inventory_batch_id' => $b1->id,
            'quantity' => 2,
            'department_id' => $this->dept1->id,
            'consumption_date' => today()->toDateString(),
            'reason' => 'CBC runs',
            'consumed_by' => $this->adminUser->id,
        ]);
        StockConsumption::create([
            'inventory_item_id' => $this->itemMl->id,
            'inventory_batch_id' => $b2->id,
            'quantity' => 20,
            'department_id' => $this->dept2->id,
            'consumption_date' => today()->toDateString(),
            'reason' => 'Analyzer prime',
            'consumed_by' => $this->adminUser->id,
        ]);

        $page = $this->actingAs($this->adminUser)->get(route('inventory.consumptions.index'));
        $page->assertStatus(200);
        $page->assertSee('Stock Consumptions');
        $page->assertSee('Consumption Records');
        $page->assertSee('Distinct Items Consumed');
        $page->assertSee('Total Consumption Cost');
        $page->assertSee('Departments With Usage');
        $page->assertSee('CBC runs');
        $page->assertDontSee('Old usage');

        $ajax = $this->actingAs($this->adminUser)->getJson(
            route('inventory.consumptions.index', ['category_id' => $this->category->id]),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $ajax->assertStatus(200);
        $kpis = $ajax->json('kpis');
        $this->assertSame(2, $kpis['consumptionRecords']);
        $this->assertSame(2, $kpis['distinctItemsConsumed']);
        $this->assertEquals(600.0, $kpis['totalConsumptionCost']);
        $this->assertSame(2, $kpis['departmentsWithConsumption']);
    }

    public function test_fefo_batch_search_expiry_block_overconsumption_and_idempotency(): void
    {
        // Later expiry batch
        $laterBatch = InventoryBatch::create([
            'inventory_item_id' => $this->itemKit->id,
            'batch_number' => 'B-FEFO-LATER',
            'expiry_date' => today()->addMonths(9)->toDateString(),
            'quantity' => 10,
            'cost' => 100,
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->toDateString(),
        ]);

        // Earlier expiry batch (FEFO recommended)
        $earlierBatch = InventoryBatch::create([
            'inventory_item_id' => $this->itemKit->id,
            'batch_number' => 'B-FEFO-EARLY',
            'expiry_date' => today()->addDays(20)->toDateString(),
            'quantity' => 5,
            'cost' => 100,
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->toDateString(),
        ]);

        // Expired batch (excluded from FEFO search & blocked from consumption)
        $expiredBatch = InventoryBatch::create([
            'inventory_item_id' => $this->itemKit->id,
            'batch_number' => 'B-FEFO-EXPIRED',
            'expiry_date' => today()->subDays(2)->toDateString(),
            'quantity' => 8,
            'cost' => 100,
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->subDays(30)->toDateString(),
        ]);

        $search = $this->actingAs($this->adminUser)->getJson(route('inventory.consumptions.batches.search', ['q' => 'B-FEFO']));
        $search->assertStatus(200);
        $results = $search->json('results');
        $this->assertCount(2, $results); // expired batch excluded
        $this->assertSame('B-FEFO-EARLY', $results[0]['batch_number']);
        $this->assertTrue($results[0]['is_fefo']);
        $this->assertSame('B-FEFO-LATER', $results[1]['batch_number']);
        $this->assertFalse($results[1]['is_fefo']);

        // Expired batch rejected
        $this->actingAs($this->adminUser)->postJson(route('inventory.consumptions.store'), [
            'inventory_batch_id' => $expiredBatch->id,
            'quantity' => 1,
            'department_id' => $this->dept1->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['inventory_batch_id']);

        // Overconsumption rejected
        $this->actingAs($this->adminUser)->postJson(route('inventory.consumptions.store'), [
            'inventory_batch_id' => $earlierBatch->id,
            'quantity' => 99,
            'department_id' => $this->dept1->id,
        ])->assertStatus(422)->assertJsonValidationErrors(['quantity']);

        // Valid consumption with idempotency key
        $idem = 'con-idem-' . uniqid();
        $ok = $this->actingAs($this->adminUser)->postJson(route('inventory.consumptions.store'), [
            'inventory_batch_id' => $earlierBatch->id,
            'quantity' => 3,
            'department_id' => $this->dept1->id,
            'reason' => 'FEFO deduction',
            'idempotency_key' => $idem,
        ]);
        $ok->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSame(2, (int) $earlierBatch->fresh()->quantity);

        // Duplicate idempotency key blocked (409)
        $this->actingAs($this->adminUser)->postJson(route('inventory.consumptions.store'), [
            'inventory_batch_id' => $earlierBatch->id,
            'quantity' => 1,
            'department_id' => $this->dept1->id,
            'idempotency_key' => $idem,
        ])->assertStatus(409);
    }

    public function test_consumption_details_exports_and_permissions(): void
    {
        $batch = InventoryBatch::create([
            'inventory_item_id' => $this->itemKit->id,
            'batch_number' => 'B-DET-1',
            'expiry_date' => today()->addMonths(5)->toDateString(),
            'quantity' => 10,
            'cost' => 150,
            'supplier_id' => $this->supplier->id,
            'purchase_date' => today()->toDateString(),
        ]);

        $con = StockConsumption::create([
            'inventory_item_id' => $this->itemKit->id,
            'inventory_batch_id' => $batch->id,
            'quantity' => 4,
            'department_id' => $this->dept1->id,
            'consumption_date' => today()->toDateString(),
            'reason' => 'Drawer check',
            'consumed_by' => $this->adminUser->id,
        ]);

        // Unauth blocked
        $this->actingAs($this->unauthUser)->get(route('inventory.consumptions.index'))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('inventory.consumptions.details', $con->id))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('inventory.consumptions.export.pdf'))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('inventory.consumptions.export.excel'))->assertStatus(403);

        // Details drawer
        $details = $this->actingAs($this->adminUser)->getJson(route('inventory.consumptions.details', $con->id));
        $details->assertStatus(200);
        $this->assertEquals(600.0, $details->json('total_cost'));
        $this->assertSame('B-DET-1', $details->json('batch_number'));

        // Exports
        $pdf = $this->actingAs($this->adminUser)->get(route('inventory.consumptions.export.pdf', ['date_range' => 'last_3_days']));
        $pdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('content-type'));

        $excel = $this->actingAs($this->adminUser)->get(route('inventory.consumptions.export.excel', ['date_range' => 'last_3_days']));
        $excel->assertStatus(200);
    }
}
