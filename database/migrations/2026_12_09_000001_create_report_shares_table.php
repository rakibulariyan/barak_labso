<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_order_id')->constrained('lab_orders')->cascadeOnDelete();
            $table->foreignId('report_id')->constrained('reports')->cascadeOnDelete();
            $table->unsignedInteger('report_version');
            $table->foreignId('shared_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('channel', 30); // whatsapp, whatsapp_api, email
            $table->text('recipient_contact'); // encrypted contact (mobile/email)
            $table->string('recipient_masked', 150);

            $table->string('scope', 20)->default('all'); // all, selected
            $table->json('selected_order_test_ids')->nullable();
            $table->boolean('attach_pdf')->default(false);
            $table->text('custom_message')->nullable();

            $table->string('token_hash', 64)->unique();
            $table->string('status', 30)->default('link_generated'); // link_generated, whatsapp_opened, email_submitted, delivered, failed, revoked
            $table->string('provider_message_id', 191)->nullable();
            $table->text('error_message')->nullable();

            $table->timestamp('consent_confirmed_at')->nullable();
            $table->timestamp('recipient_confirmed_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('revoke_reason', 255)->nullable();

            $table->string('otp_hash', 255)->nullable();
            $table->timestamp('otp_expires_at')->nullable();
            $table->unsignedTinyInteger('otp_attempts')->default(0);
            $table->timestamp('otp_verified_at')->nullable();

            $table->timestamp('last_accessed_at')->nullable();
            $table->unsignedInteger('access_count')->default(0);
            $table->timestamps();

            $table->index(['lab_order_id', 'created_at']);
            $table->index(['report_id', 'status']);
            $table->index(['status', 'created_at']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_shares');
    }
};
