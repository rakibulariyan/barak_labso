<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('employee_sequences')) {
            Schema::create('employee_sequences', function (Blueprint $table) {
                $table->id();
                $table->string('prefix', 10)->default('E');
                $table->unsignedBigInteger('last_value')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_sequences');
    }
};
