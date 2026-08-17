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
        Schema::create('report_sections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('test_id');
            $table->string('name');
            $table->string('code')->nullable();
            $table->integer('display_order')->default(0);
            $table->string('status')->default('active');
            $table->timestamps();

            $table->foreign('test_id')->references('id')->on('tests')->onDelete('cascade');
        });

        Schema::table('test_parameters', function (Blueprint $table) {
            $table->unsignedBigInteger('report_section_id')->nullable()->after('test_id');
            $table->foreign('report_section_id')->references('id')->on('report_sections')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('test_parameters', function (Blueprint $table) {
            $table->dropForeign(['report_section_id']);
            $table->dropColumn('report_section_id');
        });

        Schema::dropIfExists('report_sections');
    }
};
