<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Drop foreign keys on tests table
        Schema::table('tests', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropColumn('department_id');

            $table->dropForeign(['test_category_id']);
        });

        // 2. Rename test_categories table to test_departments
        Schema::rename('test_categories', 'test_departments');

        // 3. Rename test_category_id column to test_department_id on tests table
        Schema::table('tests', function (Blueprint $table) {
            $table->renameColumn('test_category_id', 'test_department_id');
        });

        // 4. Create new foreign key referencing test_departments table
        Schema::table('tests', function (Blueprint $table) {
            $table->foreign('test_department_id')
                ->references('id')
                ->on('test_departments')
                ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('tests', function (Blueprint $table) {
            $table->dropForeign(['test_department_id']);
        });

        Schema::table('tests', function (Blueprint $table) {
            $table->renameColumn('test_department_id', 'test_category_id');
        });

        Schema::rename('test_departments', 'test_categories');

        Schema::table('tests', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreign('test_category_id')->references('id')->on('test_categories')->onDelete('set null');
        });
    }
};
