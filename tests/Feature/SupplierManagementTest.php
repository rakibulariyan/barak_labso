<?php

namespace Tests\Feature;

use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\Permission;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\SidebarService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SupplierManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $viewerUser;
    protected User $unauthUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::factory()->create(['status' => 'active']);
        $adminRole = Role::where('slug', 'admin')->first() ?: Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->adminUser->roles()->syncWithoutDetaching([$adminRole->id]);

        $this->viewerUser = User::factory()->create(['status' => 'active']);
        $viewPerm = Permission::firstOrCreate(['slug' => 'inventory.view'], ['name' => 'View Inventory', 'module' => 'inventory']);
        $viewerRole = Role::create(['name' => 'Sup Viewer', 'slug' => 'sup_viewer_' . uniqid()]);
        $viewerRole->permissions()->attach($viewPerm->id);
        $this->viewerUser->roles()->attach($viewerRole->id);

        $this->unauthUser = User::factory()->create(['status' => 'active']);
    }

    public function test_sidebar_menu_order_includes_suppliers_in_exact_order(): void
    {
        $this->actingAs($this->adminUser);
        $tree = SidebarService::getMenuTree();
        $inv = collect($tree)->firstWhere('slug', 'inventory');
        $this->assertNotNull($inv);

        $childLabels = collect($inv['items'])->pluck('label')->all();

        $this->assertSame([
            'Items Master',
            'Suppliers',
            'Purchase Orders',
            'Consumptions',
            'Stock Status',
        ], $childLabels);
    }

    public function test_suppliers_directory_4_kpis_filters_and_no_join_duplication(): void
    {
        $cat = InventoryCategory::firstOrCreate(['name' => 'Sup Test Cat'], ['is_active' => true]);
        $item1 = InventoryItem::create([
            'item_code' => 'SUP-ITM-1',
            'name' => 'Sup Item 1',
            'inventory_category_id' => $cat->id,
            'unit' => 'kit',
            'minimum_stock' => 1,
            'maximum_stock' => 10,
            'is_active' => true,
        ]);
        $item2 = InventoryItem::create([
            'item_code' => 'SUP-ITM-2',
            'name' => 'Sup Item 2',
            'inventory_category_id' => $cat->id,
            'unit' => 'box',
            'minimum_stock' => 1,
            'maximum_stock' => 10,
            'is_active' => true,
        ]);

        $sup = Supplier::create([
            'supplier_code' => Supplier::generateNextCode(),
            'name' => 'Apex Bio Reagents',
            'supplier_category' => 'Laboratory Reagents',
            'categories' => ['Laboratory Reagents', 'Diagnostic Kits'],
            'contact_person' => 'Rohan Sen',
            'mobile' => '9876500011',
            'email' => 'apex@example.com',
            'city' => 'Silchar',
            'gstin' => '18AABCU9603R1ZM',
            'is_active' => true,
        ]);

        // Multi-item purchase of ₹1200 must NOT duplicate to ₹2400
        $pur = Purchase::create([
            'purchase_number' => 'PUR-SUP-01',
            'supplier_id' => $sup->id,
            'invoice_number' => 'INV-SUP-01',
            'purchase_date' => today()->toDateString(),
            'total_cost' => 1200.00,
            'created_by' => $this->adminUser->id,
        ]);
        PurchaseItem::create([
            'purchase_id' => $pur->id,
            'inventory_item_id' => $item1->id,
            'batch_number' => 'B-S1',
            'expiry_date' => today()->addMonths(6)->toDateString(),
            'quantity' => 6,
            'unit_cost' => 100,
            'total_cost' => 600,
        ]);
        PurchaseItem::create([
            'purchase_id' => $pur->id,
            'inventory_item_id' => $item2->id,
            'batch_number' => 'B-S2',
            'expiry_date' => today()->addMonths(6)->toDateString(),
            'quantity' => 6,
            'unit_cost' => 100,
            'total_cost' => 600,
        ]);

        $page = $this->actingAs($this->adminUser)->get(route('inventory.suppliers.index'));
        $page->assertStatus(200);
        $page->assertSee('Suppliers');
        $page->assertSee('Total Suppliers');
        $page->assertSee('Active Suppliers');
        $page->assertSee('Inactive Suppliers');
        $page->assertSee('Total Purchase Value');
        $page->assertSee('Apex Bio Reagents');

        $ajax = $this->actingAs($this->adminUser)->getJson(
            route('inventory.suppliers.index', ['search' => '18AABCU9603R1ZM', 'city' => 'Silchar']),
            ['X-Requested-With' => 'XMLHttpRequest']
        );
        $ajax->assertStatus(200);
        $kpis = $ajax->json('kpis');
        $this->assertSame(1, $kpis['totalSuppliers']);
        $this->assertEquals(1200.0, $kpis['totalPurchaseValue']);
    }

    public function test_supplier_registration_validation_duplicate_prevention_and_edit(): void
    {
        // Invalid GSTIN, mobile, email, pin_code -> 422
        $invalid = $this->actingAs($this->adminUser)->postJson(route('inventory.suppliers.store'), [
            'name' => 'Bad Supplier',
            'mobile' => '123',
            'email' => 'bad-email',
            'gstin' => 'INVALID',
            'pin_code' => '12',
        ]);
        $invalid->assertStatus(422)->assertJsonValidationErrors(['mobile', 'email', 'gstin', 'pin_code']);

        // Valid supplier
        $ok = $this->actingAs($this->adminUser)->postJson(route('inventory.suppliers.store'), [
            'name' => 'Barak Medico Pvt Ltd',
            'categories' => ['Laboratory Reagents', 'Chemicals'],
            'gstin' => '18AABCU9603R1ZN',
            'contact_person' => 'Anil Roy',
            'mobile' => '9876543210',
            'email' => 'sales@barakmedico.com',
            'street_address' => 'Club Road',
            'city' => 'Silchar',
            'district' => 'Cachar',
            'state' => 'Assam',
            'pin_code' => '788001',
            'is_active' => true,
        ]);
        $ok->assertStatus(201)->assertJson(['success' => true]);
        $code = $ok->json('supplier.supplier_code');
        $this->assertMatchesRegularExpression('/^SUP-\d{4,}$/', $code);
        $supId = $ok->json('supplier.id');

        // Duplicate name blocked
        $dup = $this->actingAs($this->adminUser)->postJson(route('inventory.suppliers.store'), [
            'name' => 'barak medico pvt ltd',
            'mobile' => '9876543219',
        ]);
        $dup->assertStatus(422)->assertJsonValidationErrors(['name']);

        // Edit preserves supplier_code
        $upd = $this->actingAs($this->adminUser)->putJson(route('inventory.suppliers.update', $supId), [
            'name' => 'Barak Medico Updated',
            'categories' => ['Diagnostic Kits'],
            'mobile' => '9876543210',
            'city' => 'Guwahati',
            'is_active' => true,
        ]);
        $upd->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSame($code, $upd->json('supplier.supplier_code'));
        $this->assertSame('Guwahati', $upd->json('supplier.city'));
    }

    public function test_toggle_status_archive_protection_and_purchase_orders_integration(): void
    {
        $cat = InventoryCategory::firstOrCreate(['name' => 'Sup Int Cat'], ['is_active' => true]);
        $item = InventoryItem::create([
            'item_code' => 'SUP-INT-1',
            'name' => 'Int Item',
            'inventory_category_id' => $cat->id,
            'unit' => 'kit',
            'minimum_stock' => 1,
            'maximum_stock' => 10,
            'is_active' => true,
        ]);

        // Quick Add Supplier reuses registerSupplierRecord
        $quick = $this->actingAs($this->adminUser)->postJson(route('inventory.suppliers.quick-add'), [
            'name' => 'Quick Integrated Supplier ' . uniqid(),
        ]);
        $quick->assertStatus(200)->assertJson(['success' => true]);
        $this->assertMatchesRegularExpression('/^SUP-\d{4,}$/', $quick->json('supplier_code'));
        $supId = $quick->json('id');

        // Create purchase for this supplier
        Purchase::create([
            'purchase_number' => 'PUR-INT-01',
            'supplier_id' => $supId,
            'purchase_date' => today()->toDateString(),
            'total_cost' => 500,
            'created_by' => $this->adminUser->id,
        ]);

        // Cannot delete supplier with historical purchases
        $this->actingAs($this->adminUser)->deleteJson(route('inventory.suppliers.destroy', $supId))->assertStatus(422);

        // Deactivate supplier -> excluded from active search & blocked for new purchases
        $this->actingAs($this->adminUser)->postJson(route('inventory.suppliers.toggle-status', $supId))
            ->assertStatus(200)->assertJson(['is_active' => false]);

        $search = $this->actingAs($this->adminUser)->getJson(route('inventory.suppliers.search', ['q' => 'Quick Integrated Supplier']));
        $search->assertStatus(200);
        $this->assertEmpty($search->json('results'));

        $po = $this->actingAs($this->adminUser)->postJson(route('inventory.purchases.store'), [
            'supplier_id' => $supId,
            'purchase_date' => today()->toDateString(),
            'items' => [[
                'inventory_item_id' => $item->id,
                'batch_number' => 'B-INACT',
                'expiry_date' => today()->addMonths(6)->toDateString(),
                'quantity' => 5,
                'unit_cost' => 50,
            ]],
        ]);
        $po->assertStatus(422)->assertJsonValidationErrors(['supplier_id']);

        // Unused supplier CAN be archived
        $unused = Supplier::create(['supplier_code' => Supplier::generateNextCode(), 'name' => 'Unused Supplier ' . uniqid(), 'is_active' => true]);
        $this->actingAs($this->adminUser)->deleteJson(route('inventory.suppliers.destroy', $unused->id))->assertStatus(200);
        $this->assertSoftDeleted('suppliers', ['id' => $unused->id]);
    }

    public function test_supplier_details_history_exports_and_permissions(): void
    {
        $sup = Supplier::create([
            'supplier_code' => Supplier::generateNextCode(),
            'name' => 'Export History Supplier',
            'mobile' => '9876501122',
            'is_active' => true,
        ]);
        Purchase::create([
            'purchase_number' => 'PUR-HIST-01',
            'supplier_id' => $sup->id,
            'invoice_number' => 'INV-HIST-01',
            'purchase_date' => today()->toDateString(),
            'total_cost' => 750,
            'created_by' => $this->adminUser->id,
        ]);

        // Unauth blocked
        $this->actingAs($this->unauthUser)->get(route('inventory.suppliers.index'))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('inventory.suppliers.details', $sup->id))->assertStatus(403);
        $this->actingAs($this->unauthUser)->get(route('inventory.suppliers.history', $sup->id))->assertStatus(403);

        // Viewer can view & export, cannot mutate
        $this->actingAs($this->viewerUser)->get(route('inventory.suppliers.index'))->assertStatus(200);
        $this->actingAs($this->viewerUser)->postJson(route('inventory.suppliers.store'), ['name' => 'X', 'mobile' => '9876543210'])->assertStatus(403);

        $details = $this->actingAs($this->viewerUser)->getJson(route('inventory.suppliers.details', $sup->id));
        $details->assertStatus(200);
        $this->assertCount(1, $details->json('recent_purchases'));

        $hist = $this->actingAs($this->viewerUser)->get(route('inventory.suppliers.history', $sup->id));
        $hist->assertStatus(200)->assertSee('PUR-HIST-01');

        $pdf = $this->actingAs($this->viewerUser)->get(route('inventory.suppliers.export.pdf'));
        $pdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('content-type'));

        $excel = $this->actingAs($this->viewerUser)->get(route('inventory.suppliers.export.excel'));
        $excel->assertStatus(200);

        $histPdf = $this->actingAs($this->viewerUser)->get(route('inventory.suppliers.history.export.pdf', $sup->id));
        $histPdf->assertStatus(200);

        $histExcel = $this->actingAs($this->viewerUser)->get(route('inventory.suppliers.history.export.excel', $sup->id));
        $histExcel->assertStatus(200);
    }
}
