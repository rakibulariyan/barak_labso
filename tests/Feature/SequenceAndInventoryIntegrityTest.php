<?php

namespace Tests\Feature;

use App\Models\InventoryBatch;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\Supplier;
use App\Models\Test;
use App\Models\TestDepartment;
use App\Models\User;
use App\Services\LabOrderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SequenceAndInventoryIntegrityTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::first() ?: User::factory()->create();
    }

    /**
     * AUDIT-2-006: Verify authoritative sequence number generation.
     */
    public function test_authoritative_order_sequence_number_format_and_uniqueness()
    {
        $num1 = LabOrderService::generateNextOrderNumber();
        $num2 = LabOrderService::generateNextOrderNumber();

        $this->assertNotEmpty($num1);
        $this->assertNotEmpty($num2);
        $this->assertNotEquals($num1, $num2);

        // Format: BLS/YY/MM/XXXXX
        $this->assertMatchesRegularExpression('/^BLS\/\d{2}\/\d{2}\/\d{5}$/', $num1);
        $this->assertMatchesRegularExpression('/^BLS\/\d{2}\/\d{2}\/\d{5}$/', $num2);
    }

    /**
     * AUDIT-2-004: Verify InventoryItem low stock calculations.
     */
    public function test_inventory_item_low_stock_authoritative_accessor()
    {
        $category = InventoryCategory::first() ?: InventoryCategory::create(['name' => 'Reagents', 'is_active' => true]);
        $supplier = Supplier::first() ?: Supplier::create(['name' => 'Supplier Co', 'is_active' => true]);

        // Item 1: Stock = 0, Min = 10 -> Low stock = true
        $item1 = InventoryItem::create([
            'item_code' => 'ITM-' . uniqid(),
            'name' => 'Test Reagent 1',
            'inventory_category_id' => $category->id,
            'unit' => 'Vial',
            'minimum_stock' => 10,
            'is_active' => true,
        ]);

        $this->assertEquals(0, $item1->stock);
        $this->assertEquals(0, $item1->current_stock);
        $this->assertTrue($item1->is_low_stock);
        $this->assertTrue($item1->low_stock);

        // Add 5 units -> Stock = 5, Min = 10 -> Low stock = true
        $batch1 = InventoryBatch::create([
            'inventory_item_id' => $item1->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'B-' . uniqid(),
            'expiry_date' => now()->addYear()->toDateString(),
            'quantity' => 5,
            'cost' => 100,
            'received_date' => now()->toDateString(),
            'created_by' => $this->adminUser->id,
        ]);

        $item1->refresh();
        $this->assertEquals(5, $item1->stock);
        $this->assertTrue($item1->is_low_stock);

        // Add 10 units -> Stock = 15, Min = 10 -> Low stock = false
        $batch2 = InventoryBatch::create([
            'inventory_item_id' => $item1->id,
            'supplier_id' => $supplier->id,
            'batch_number' => 'B-' . uniqid(),
            'expiry_date' => now()->addYear()->toDateString(),
            'quantity' => 10,
            'cost' => 100,
            'received_date' => now()->toDateString(),
            'created_by' => $this->adminUser->id,
        ]);

        $item1->refresh();
        $this->assertEquals(15, $item1->stock);
        $this->assertFalse($item1->is_low_stock);
        $this->assertFalse($item1->low_stock);

        // Item with 0 minimum stock -> Should NOT be flagged as low stock
        $item2 = InventoryItem::create([
            'item_code' => 'ITM-NOMIN-' . uniqid(),
            'name' => 'No Min Reagent',
            'inventory_category_id' => $category->id,
            'unit' => 'Vial',
            'minimum_stock' => 0,
            'is_active' => true,
        ]);

        $this->assertFalse($item2->is_low_stock);
    }
}
