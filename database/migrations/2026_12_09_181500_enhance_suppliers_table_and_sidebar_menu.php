<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            if (! Schema::hasColumn('suppliers', 'supplier_code')) {
                $table->string('supplier_code', 30)->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('suppliers', 'supplier_category')) {
                $table->string('supplier_category', 120)->nullable()->index()->after('name');
            }
            if (! Schema::hasColumn('suppliers', 'categories')) {
                $table->json('categories')->nullable()->after('supplier_category');
            }
            if (! Schema::hasColumn('suppliers', 'alternate_mobile')) {
                $table->string('alternate_mobile', 20)->nullable()->after('mobile');
            }
            if (! Schema::hasColumn('suppliers', 'street_address')) {
                $table->string('street_address', 255)->nullable()->after('address');
            }
            if (! Schema::hasColumn('suppliers', 'state')) {
                $table->string('state', 100)->nullable()->after('street_address');
            }
            if (! Schema::hasColumn('suppliers', 'district')) {
                $table->string('district', 100)->nullable()->after('state');
            }
            if (! Schema::hasColumn('suppliers', 'city')) {
                $table->string('city', 100)->nullable()->index()->after('district');
            }
            if (! Schema::hasColumn('suppliers', 'pin_code')) {
                $table->string('pin_code', 12)->nullable()->after('city');
            }
            if (! Schema::hasColumn('suppliers', 'notes')) {
                $table->text('notes')->nullable()->after('gstin');
            }
            if (! Schema::hasColumn('suppliers', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // Backfill supplier_code for existing suppliers without overwriting any existing codes
        $existing = DB::table('suppliers')->whereNull('supplier_code')->orderBy('id')->get();
        $seq = 1;
        foreach ($existing as $sup) {
            do {
                $code = 'SUP-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (DB::table('suppliers')->where('supplier_code', $code)->exists());

            DB::table('suppliers')->where('id', $sup->id)->update(['supplier_code' => $code]);
        }

        // Update Inventory sidebar menu order & add Suppliers child menu
        $invModule = DB::table('modules')->where('slug', 'inventory')->first();
        if ($invModule) {
            DB::table('menu_items')->where('module_id', $invModule->id)->where('route_name', 'inventory.items.index')->update(['sort_order' => 1]);
            DB::table('menu_items')->where('module_id', $invModule->id)->where('route_name', 'inventory.purchases.index')->update(['sort_order' => 3]);
            DB::table('menu_items')->where('module_id', $invModule->id)->where('route_name', 'inventory.consumptions.index')->update(['sort_order' => 4]);
            DB::table('menu_items')->where('module_id', $invModule->id)->where('route_name', 'inventory.stock.index')->update(['sort_order' => 5]);

            $existsSup = DB::table('menu_items')
                ->where('module_id', $invModule->id)
                ->where('route_name', 'inventory.suppliers.index')
                ->exists();

            if (! $existsSup) {
                DB::table('menu_items')->insert([
                    'module_id' => $invModule->id,
                    'parent_id' => null,
                    'label' => 'Suppliers',
                    'route_name' => 'inventory.suppliers.index',
                    'icon' => 'fas fa-truck',
                    'permission_slug' => 'inventory.view',
                    'sort_order' => 2,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('menu_items')
                    ->where('module_id', $invModule->id)
                    ->where('route_name', 'inventory.suppliers.index')
                    ->update(['parent_id' => null, 'sort_order' => 2, 'icon' => 'fas fa-truck', 'permission_slug' => 'inventory.view', 'is_active' => true]);
            }
        }
    }

    public function down(): void
    {
        // Preserve supplier data on rollback.
    }
};
