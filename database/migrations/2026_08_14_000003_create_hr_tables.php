<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Salary records - history based, never overwrite
        Schema::create('salary_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->decimal('basic_salary', 12, 2)->default(0);
            $table->decimal('hra', 12, 2)->default(0);
            $table->decimal('transport_allowance', 12, 2)->default(0);
            $table->decimal('other_allowances', 12, 2)->default(0);
            $table->decimal('deductions', 12, 2)->default(0);
            $table->decimal('net_salary', 12, 2)->storedAs('basic_salary + hra + transport_allowance + other_allowances - deductions');
            $table->date('effective_from');
            $table->date('effective_to')->nullable(); // null = current
            $table->boolean('is_current')->default(true);
            $table->string('remarks')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        // Attendance statuses (configurable)
        Schema::create('attendance_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name');       // Present, Absent, Half Day, etc.
            $table->string('code', 10);   // P, A, H, L, OL, HO, WO
            $table->string('color', 20)->nullable(); // for UI badges
            $table->boolean('counts_as_present')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Attendance records
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->foreignId('status_id')->constrained('attendance_statuses');
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->string('remarks')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['employee_id', 'date']);
        });

        // Leave types (configurable)
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');         // Casual Leave, Sick Leave, etc.
            $table->string('code', 10);
            $table->integer('annual_allocation')->default(0);
            $table->boolean('is_paid')->default(true);
            $table->boolean('requires_attachment')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Leave balances per employee per type per year
        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained()->cascadeOnDelete();
            $table->year('year');
            $table->decimal('allocated', 6, 1)->default(0);
            $table->decimal('used', 6, 1)->default(0);
            $table->decimal('pending', 6, 1)->default(0); // applied but not approved
            $table->unique(['employee_id', 'leave_type_id', 'year']);
            $table->timestamps();
        });

        // Leave applications
        Schema::create('leave_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained();
            $table->date('from_date');
            $table->date('to_date');
            $table->decimal('total_days', 4, 1);
            $table->text('reason');
            $table->string('attachment')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_applications');
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('attendance_statuses');
        Schema::dropIfExists('salary_records');
    }
};
