<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Enhance referral_settlements table if columns not already present
        Schema::table('referral_settlements', function (Blueprint $table) {
            if (!Schema::hasColumn('referral_settlements', 'settlement_number')) {
                $table->string('settlement_number', 30)->unique()->nullable()->after('id');
            }
            if (!Schema::hasColumn('referral_settlements', 'status')) {
                $table->enum('status', ['posted', 'voided'])->default('posted')->after('amount');
            }
            if (!Schema::hasColumn('referral_settlements', 'voided_by')) {
                $table->foreignId('voided_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('referral_settlements', 'voided_at')) {
                $table->timestamp('voided_at')->nullable()->after('voided_by');
            }
            if (!Schema::hasColumn('referral_settlements', 'void_reason')) {
                $table->text('void_reason')->nullable()->after('voided_at');
            }
        });

        // 2. Create referral_settlement_items table (authoritative allocation ledger)
        if (!Schema::hasTable('referral_settlement_items')) {
            Schema::create('referral_settlement_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('referral_settlement_id')
                    ->constrained('referral_settlements')
                    ->restrictOnDelete();
                $table->foreignId('referral_id')
                    ->constrained('referrals')
                    ->restrictOnDelete();
                $table->decimal('allocated_amount', 10, 2);
                $table->timestamps();

                $table->unique(['referral_settlement_id', 'referral_id'], 'rsi_settle_ref_unique');
                $table->index(['referral_id', 'referral_settlement_id'], 'rsi_ref_settle_idx');
            });
        }

        // 3. Update referrals table settlement_status enum
        Schema::table('referrals', function (Blueprint $table) {
            $table->string('settlement_status', 30)->default('pending')->change();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_settlement_items');

        Schema::table('referral_settlements', function (Blueprint $table) {
            if (Schema::hasColumn('referral_settlements', 'voided_by')) {
                $table->dropForeign(['voided_by']);
            }
            $cols = array_filter(['settlement_number', 'status', 'voided_by', 'voided_at', 'void_reason'], function ($c) {
                return Schema::hasColumn('referral_settlements', $c);
            });
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
