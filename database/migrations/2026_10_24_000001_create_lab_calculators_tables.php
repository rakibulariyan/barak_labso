<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Calculator Master
        Schema::create('lab_calculators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_id')->constrained('tests')->cascadeOnDelete();
            $table->foreignId('target_parameter_id')->constrained('test_parameters')->cascadeOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->text('formula_expression'); // Raw expression with stable tokens, e.g. [PARAM:36] - [PARAM:37]
            $table->text('display_expression'); // Human readable snapshot, e.g. [Total Bilirubin] - [Direct Bilirubin]
            $table->unsignedTinyInteger('decimal_precision')->default(2);
            $table->string('rounding_mode', 30)->default('half_up'); // half_up, half_even, floor, ceil
            $table->integer('calculation_priority')->default(1);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['test_id', 'is_active']);
            $table->unique(['test_id', 'target_parameter_id'], 'test_target_param_unique');
        });

        // 2. Calculator Version History
        Schema::create('lab_calculator_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calculator_id')->constrained('lab_calculators')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->text('formula_expression');
            $table->text('display_expression');
            $table->unsignedTinyInteger('decimal_precision')->default(2);
            $table->string('rounding_mode', 30)->default('half_up');
            $table->integer('calculation_priority')->default(1);
            $table->text('change_summary')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['calculator_id', 'version']);
        });

        // 3. Calculator Source Parameter Dependencies
        Schema::create('lab_calculator_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calculator_id')->constrained('lab_calculators')->cascadeOnDelete();
            $table->foreignId('source_parameter_id')->constrained('test_parameters')->cascadeOnDelete();
            $table->string('parameter_token', 50); // e.g. PARAM:36
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['calculator_id', 'source_parameter_id'], 'calc_source_param_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_calculator_sources');
        Schema::dropIfExists('lab_calculator_versions');
        Schema::dropIfExists('lab_calculators');
    }
};
