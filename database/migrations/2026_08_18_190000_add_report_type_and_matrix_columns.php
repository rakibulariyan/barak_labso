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
        // 1. Add report_type to tests table
        Schema::table('tests', function (Blueprint $table) {
            $table->string('report_type', 30)->default('standard')->after('test_type');
        });

        // 2. Create matrix_columns table
        Schema::create('matrix_columns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('test_id');
            $table->string('header_name');
            $table->integer('display_order')->default(0);
            $table->string('status')->default('active');
            $table->timestamps();

            $table->foreign('test_id')->references('id')->on('tests')->onDelete('cascade');
        });

        // 3. Add matrix_column_id to results table
        Schema::table('results', function (Blueprint $table) {
            $table->unsignedBigInteger('matrix_column_id')->nullable()->after('test_parameter_id');
            $table->foreign('matrix_column_id')->references('id')->on('matrix_columns')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('results', function (Blueprint $table) {
            $table->dropForeign(['matrix_column_id']);
            $table->dropColumn('matrix_column_id');
        });

        Schema::dropIfExists('matrix_columns');

        Schema::table('tests', function (Blueprint $table) {
            $table->dropColumn('report_type');
        });
    }
};
