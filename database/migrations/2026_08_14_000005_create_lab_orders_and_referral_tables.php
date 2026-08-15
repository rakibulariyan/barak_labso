<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Referral Partner Types (configurable)
        Schema::create('referral_partner_types', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Doctor, Hospital, Pharmacy, etc.
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Referral Partners
        Schema::create('referral_partners', function (Blueprint $table) {
            $table->id();
            $table->string('partner_id')->unique(); // REF-2026-000001
            $table->foreignId('partner_type_id')->constrained('referral_partner_types');
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('mobile')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Incentive Rules per partner
        Schema::create('incentive_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained('referral_partners')->cascadeOnDelete();
            $table->foreignId('test_id')->nullable()->constrained()->nullOnDelete(); // null = all tests
            $table->enum('incentive_type', ['flat', 'percentage']);
            $table->decimal('incentive_value', 10, 2);
            $table->date('valid_from');
            $table->date('valid_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Lab Orders (ORD-2026-000001)
        Schema::create('lab_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique(); // ORD-2026-000001
            $table->foreignId('patient_id')->constrained();
            $table->foreignId('referral_partner_id')->nullable()->constrained('referral_partners')->nullOnDelete();
            $table->enum('status', ['pending', 'sample_collected', 'processing', 'resulted', 'verified', 'released', 'cancelled'])->default('pending');
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->enum('discount_type', ['flat', 'percentage'])->nullable();
            $table->decimal('net_amount', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        // Order line items (tests in an order)
        Schema::create('order_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('test_id')->constrained();
            $table->decimal('price', 10, 2); // snapshot at time of order
            $table->enum('result_status', ['pending', 'entered', 'submitted', 'correction_required', 'verified'])->default('pending');
            $table->timestamps();
        });

        // Results (per parameter per order_test)
        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_test_id')->constrained()->cascadeOnDelete();
            $table->foreignId('test_parameter_id')->constrained();
            $table->string('value')->nullable();         // numeric or text
            $table->string('unit')->nullable();           // snapshot
            $table->enum('flag', ['normal', 'low', 'high', 'critical_low', 'critical_high'])->default('normal');
            $table->string('normal_range')->nullable();  // snapshot for report
            $table->text('comment')->nullable();
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('entered_at')->nullable();
            $table->timestamps();
        });

        // Result correction history (old → new)
        Schema::create('result_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('result_id')->constrained()->cascadeOnDelete();
            $table->string('old_value')->nullable();
            $table->string('new_value')->nullable();
            $table->text('correction_reason')->nullable();
            $table->foreignId('corrected_by')->constrained('users');
            $table->timestamps();
        });

        // Referrals (links order to partner for commission calc)
        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained('referral_partners');
            $table->decimal('commission_amount', 10, 2)->default(0);
            $table->enum('settlement_status', ['pending', 'settled'])->default('pending');
            $table->timestamps();
        });

        // Referral settlements
        Schema::create('referral_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained('referral_partners');
            $table->decimal('amount', 12, 2);
            $table->date('settlement_date');
            $table->string('payment_method')->nullable();
            $table->string('reference_number')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_settlements');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('result_versions');
        Schema::dropIfExists('results');
        Schema::dropIfExists('order_tests');
        Schema::dropIfExists('lab_orders');
        Schema::dropIfExists('incentive_rules');
        Schema::dropIfExists('referral_partners');
        Schema::dropIfExists('referral_partner_types');
    }
};
