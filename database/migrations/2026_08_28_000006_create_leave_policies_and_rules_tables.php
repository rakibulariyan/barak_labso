<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Enhance leave_types
        Schema::table('leave_types', function (Blueprint $table) {
            if (!Schema::hasColumn('leave_types', 'description')) {
                $table->text('description')->nullable()->after('code');
            }
            if (!Schema::hasColumn('leave_types', 'allow_half_day')) {
                $table->boolean('allow_half_day')->default(true)->after('is_paid');
            }
            if (!Schema::hasColumn('leave_types', 'requires_approval')) {
                $table->boolean('requires_approval')->default(true)->after('allow_half_day');
            }
            if (!Schema::hasColumn('leave_types', 'gender_applicable')) {
                $table->enum('gender_applicable', ['all', 'male', 'female'])->default('all')->after('requires_approval');
            }
        });

        // 2. Create leave_policies
        if (!Schema::hasTable('leave_policies')) {
            Schema::create('leave_policies', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->text('description')->nullable();
                $table->year('leave_year')->default(date('Y'));
                $table->boolean('is_pro_rata')->default(true); // allocate proportionately based on joining date
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 3. Create leave_policy_rules
        if (!Schema::hasTable('leave_policy_rules')) {
            Schema::create('leave_policy_rules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('leave_policy_id')->constrained('leave_policies')->cascadeOnDelete();
                $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
                $table->decimal('annual_entitlement', 5, 1)->default(0);
                $table->enum('accrual_method', ['annual', 'monthly', 'manual'])->default('annual');
                $table->boolean('carry_forward')->default(false);
                $table->decimal('max_carry_forward', 5, 1)->default(0);
                $table->boolean('allow_half_day')->default(true);
                $table->boolean('requires_approval')->default(true);
                $table->timestamps();

                $table->unique(['leave_policy_id', 'leave_type_id']);
            });
        }

        // 4. Create employee_leave_policies (policy assignment history)
        if (!Schema::hasTable('employee_leave_policies')) {
            Schema::create('employee_leave_policies', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('leave_policy_id')->constrained('leave_policies')->cascadeOnDelete();
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->boolean('is_current')->default(true);
                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['employee_id', 'is_current']);
            });
        }

        // 5. Enhance leave_balances table
        Schema::table('leave_balances', function (Blueprint $table) {
            if (!Schema::hasColumn('leave_balances', 'accrued')) {
                $table->decimal('accrued', 6, 1)->default(0)->after('allocated');
            }
            if (!Schema::hasColumn('leave_balances', 'adjusted')) {
                $table->decimal('adjusted', 6, 1)->default(0)->after('pending');
            }
            if (!Schema::hasColumn('leave_balances', 'remarks')) {
                $table->string('remarks')->nullable()->after('adjusted');
            }
        });

        // 6. Create leave_balance_adjustments
        if (!Schema::hasTable('leave_balance_adjustments')) {
            Schema::create('leave_balance_adjustments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
                $table->year('year');
                $table->decimal('previous_balance', 6, 1);
                $table->decimal('adjustment_amount', 6, 1);
                $table->decimal('new_balance', 6, 1);
                $table->text('reason');
                $table->foreignId('adjusted_by')->constrained('users')->cascadeOnDelete();
                $table->timestamps();

                $table->index(['employee_id', 'year']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_balance_adjustments');
        Schema::dropIfExists('employee_leave_policies');
        Schema::dropIfExists('leave_policy_rules');
        Schema::dropIfExists('leave_policies');
        Schema::table('leave_balances', function (Blueprint $table) {
            $table->dropColumn(['accrued', 'adjusted', 'remarks']);
        });
        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropColumn(['description', 'allow_half_day', 'requires_approval', 'gender_applicable']);
        });
    }
};
