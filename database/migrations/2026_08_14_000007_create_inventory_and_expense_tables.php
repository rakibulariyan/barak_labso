<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Expense Categories (configurable)
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code')->unique()->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Expenses (EXP-2026-000001)
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('expense_number')->unique(); // EXP-2026-000001
            $table->foreignId('expense_category_id')->constrained('expense_categories');
            $table->decimal('amount', 12, 2);
            $table->date('expense_date');
            $table->string('payee');
            $table->string('payment_method')->default('cash'); // cash, bank_transfer, card, UPI, cheque
            $table->string('reference_number')->nullable();
            $table->text('description')->nullable();
            $table->string('attachment')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        // Inventory Categories (configurable)
        Schema::create('inventory_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code')->unique()->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Suppliers
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('mobile')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('gstin')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Inventory Items Master
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('item_code')->unique();
            $table->string('name');
            $table->foreignId('inventory_category_id')->constrained('inventory_categories');
            $table->string('unit'); // e.g. Box, Vial, Pkt
            $table->integer('minimum_stock')->default(0);
            $table->integer('maximum_stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Purchases (stock replenishment)
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('purchase_number')->unique(); // PUR-2026-000001
            $table->foreignId('supplier_id')->constrained();
            $table->string('invoice_number')->nullable();
            $table->date('purchase_date');
            $table->decimal('total_cost', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        // Purchase Items
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained();
            $table->string('batch_number');
            $table->date('expiry_date');
            $table->integer('quantity');
            $table->decimal('unit_cost', 10, 2);
            $table->decimal('total_cost', 12, 2);
            $table->timestamps();
        });

        // Inventory Batches (tracks active stock per batch/expiry)
        Schema::create('inventory_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->string('batch_number');
            $table->date('expiry_date');
            $table->integer('quantity'); // current available stock
            $table->decimal('cost', 10, 2);
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->date('purchase_date')->nullable();
            $table->string('storage_location')->nullable();
            $table->timestamps();
            $table->unique(['inventory_item_id', 'batch_number']);
        });

        // Stock Consumption
        Schema::create('stock_consumptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_item_id')->constrained();
            $table->foreignId('inventory_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('quantity');
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->date('consumption_date');
            $table->string('reason')->nullable();
            $table->foreignId('consumed_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_consumptions');
        Schema::dropIfExists('inventory_batches');
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('inventory_categories');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
    }
};
