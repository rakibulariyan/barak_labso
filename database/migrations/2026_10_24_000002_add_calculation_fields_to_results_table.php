<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('results', function (Blueprint $table) {
            $table->boolean('is_calculated')->default(false)->after('normal_range');
            $table->string('calculation_status', 30)->nullable()->after('is_calculated'); // calculated, pending, manual_override, error
            $table->foreignId('calculator_id')->nullable()->after('calculation_status')->constrained('lab_calculators')->nullOnDelete();
        });

        Schema::create('calculation_provenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('result_id')->constrained('results')->cascadeOnDelete();
            $table->foreignId('calculator_id')->nullable()->constrained('lab_calculators')->nullOnDelete();
            $table->unsignedInteger('calculator_version')->nullable();
            $table->text('formula_snapshot');
            $table->json('input_snapshots'); // {"36": {"name": "Total Bilirubin", "value": "1.8", "unit": "mg/dL"}}
            $table->string('calculated_value', 100)->nullable();
            $table->string('status', 30)->default('success'); // success, pending, error
            $table->text('error_message')->nullable();
            $table->foreignId('executed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('executed_at')->useCurrent();
            $table->timestamps();

            $table->index(['result_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calculation_provenances');

        Schema::table('results', function (Blueprint $table) {
            $table->dropForeign(['calculator_id']);
            $table->dropColumn(['is_calculated', 'calculation_status', 'calculator_id']);
        });
    }
};
