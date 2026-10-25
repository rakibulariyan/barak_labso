<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add flags to tests table
        Schema::table('tests', function (Blueprint $table) {
            if (!Schema::hasColumn('tests', 'has_predefined_options')) {
                $table->boolean('has_predefined_options')->default(false)->after('result_type');
            }
            if (!Schema::hasColumn('tests', 'allow_custom_text')) {
                $table->boolean('allow_custom_text')->default(true)->after('has_predefined_options');
            }
        });

        // Add flags to test_parameters table
        Schema::table('test_parameters', function (Blueprint $table) {
            if (!Schema::hasColumn('test_parameters', 'has_predefined_options')) {
                $table->boolean('has_predefined_options')->default(false)->after('result_type');
            }
            if (!Schema::hasColumn('test_parameters', 'allow_custom_text')) {
                $table->boolean('allow_custom_text')->default(true)->after('has_predefined_options');
            }
        });

        // Create test_result_options table
        Schema::create('test_result_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_id')->nullable()->constrained('tests')->onDelete('cascade');
            $table->foreignId('test_parameter_id')->nullable()->constrained('test_parameters')->onDelete('cascade');
            $table->string('option_label', 255);
            $table->string('option_value', 255);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['test_id', 'sort_order']);
            $table->index(['test_parameter_id', 'sort_order']);
            $table->unique(['test_id', 'option_value'], 'test_opt_unique');
            $table->unique(['test_parameter_id', 'option_value'], 'param_opt_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('test_result_options');

        Schema::table('test_parameters', function (Blueprint $table) {
            if (Schema::hasColumn('test_parameters', 'allow_custom_text')) {
                $table->dropColumn('allow_custom_text');
            }
            if (Schema::hasColumn('test_parameters', 'has_predefined_options')) {
                $table->dropColumn('has_predefined_options');
            }
        });

        Schema::table('tests', function (Blueprint $table) {
            if (Schema::hasColumn('tests', 'allow_custom_text')) {
                $table->dropColumn('allow_custom_text');
            }
            if (Schema::hasColumn('tests', 'has_predefined_options')) {
                $table->dropColumn('has_predefined_options');
            }
        });
    }
};
