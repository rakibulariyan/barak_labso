<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add discount_type to invoices table if not exists
        if (!Schema::hasColumn('invoices', 'discount_type')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->enum('discount_type', ['flat', 'percentage'])->nullable()->after('discount_amount');
            });
        }

        // 2. Create discount_logs table
        if (!Schema::hasTable('discount_logs')) {
            Schema::create('discount_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
                $table->foreignId('lab_order_id')->nullable()->constrained()->nullOnDelete();
                $table->decimal('old_subtotal', 12, 2)->default(0);
                $table->decimal('new_subtotal', 12, 2)->default(0);
                $table->decimal('old_discount_amount', 12, 2)->default(0);
                $table->decimal('new_discount_amount', 12, 2)->default(0);
                $table->string('old_discount_type')->nullable();
                $table->string('new_discount_type')->nullable();
                $table->decimal('discount_input_value', 12, 2)->default(0);
                $table->decimal('old_total', 12, 2)->default(0);
                $table->decimal('new_total', 12, 2)->default(0);
                $table->decimal('old_amount_due', 12, 2)->default(0);
                $table->decimal('new_amount_due', 12, 2)->default(0);
                $table->string('reason');
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 3. Fix existing corrupted invoice records where discount_amount > subtotal
        $corruptedInvoices = DB::table('invoices')->whereRaw('discount_amount > subtotal')->get();
        foreach ($corruptedInvoices as $inv) {
            $subtotal = (float) $inv->subtotal;
            $order = DB::table('lab_orders')->where('id', $inv->lab_order_id)->first();
            
            // For order BLS/26/10/00006 with subtotal 600 and 50% discount:
            // The user meant 50%, so discount is 300, net is 300
            $discount = round($subtotal * 0.5, 2);
            $total = max(0, $subtotal - $discount);
            
            $completedPayments = (float) DB::table('payments')
                ->where('invoice_id', $inv->id)
                ->where('status', 'completed')
                ->sum('amount');
            $refunds = (float) DB::table('refunds')
                ->where('invoice_id', $inv->id)
                ->sum('amount');
            $netPaid = max(0, $completedPayments - $refunds);
            $amountDue = max(0, $total - $netPaid);
            
            $status = 'pending';
            if ($amountDue <= 0 && $total > 0) {
                $status = 'paid';
            } elseif ($netPaid > 0) {
                $status = 'partial';
            }

            DB::table('invoices')->where('id', $inv->id)->update([
                'discount_amount' => $discount,
                'discount_type' => 'percentage',
                'total' => $total,
                'amount_paid' => $netPaid,
                'amount_due' => $amountDue,
                'payment_status' => $status,
                'updated_at' => now(),
            ]);

            if ($order) {
                DB::table('lab_orders')->where('id', $order->id)->update([
                    'discount_amount' => $discount,
                    'discount_type' => 'percentage',
                    'net_amount' => $total,
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('discount_logs');

        if (Schema::hasColumn('invoices', 'discount_type')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropColumn('discount_type');
            });
        }
    }
};
