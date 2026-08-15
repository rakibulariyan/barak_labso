<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Patients
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('patient_id')->unique(); // PAT-2026-000001
            $table->string('name');
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->date('dob')->nullable();
            $table->unsignedTinyInteger('age')->nullable(); // calculated or entered
            $table->string('mobile')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('pincode')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('registered_by')->constrained('users');
            $table->timestamps();
        });

        // Test Categories
        Schema::create('test_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->unique()->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Test Master
        Schema::create('tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('test_code')->unique();
            $table->string('test_name');
            $table->integer('tat_hours')->nullable(); // Turnaround time
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Test Parameters (e.g. CBC → Hemoglobin, RBC, etc.)
        Schema::create('test_parameters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_id')->constrained()->cascadeOnDelete();
            $table->string('parameter_name');
            $table->string('unit')->nullable();       // g/dL, mmol/L, etc.
            $table->string('result_type')->default('numeric'); // numeric, text, calculated
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Reference Ranges (per parameter, gender, age bracket)
        Schema::create('reference_ranges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_parameter_id')->constrained()->cascadeOnDelete();
            $table->enum('gender', ['male', 'female', 'all'])->default('all');
            $table->unsignedTinyInteger('age_min')->nullable(); // null = any
            $table->unsignedTinyInteger('age_max')->nullable();
            $table->decimal('normal_min', 10, 3)->nullable();
            $table->decimal('normal_max', 10, 3)->nullable();
            $table->decimal('critical_low', 10, 3)->nullable();
            $table->decimal('critical_high', 10, 3)->nullable();
            $table->string('text_reference')->nullable(); // for non-numeric
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reference_ranges');
        Schema::dropIfExists('test_parameters');
        Schema::dropIfExists('tests');
        Schema::dropIfExists('test_categories');
        Schema::dropIfExists('patients');
    }
};
