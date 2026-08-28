<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('employee_id_cards')) {
            Schema::create('employee_id_cards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('card_number', 50)->unique();
                $table->date('issue_date');
                $table->date('expiry_date');
                $table->unsignedInteger('version')->default(1);
                $table->enum('status', ['active', 'expired', 'replaced', 'revoked'])->default('active');
                $table->string('verification_token', 64)->unique();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('replaced_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->text('remarks')->nullable();
                $table->timestamps();

                $table->index(['employee_id', 'status']);
                $table->index('verification_token');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_id_cards');
    }
};
