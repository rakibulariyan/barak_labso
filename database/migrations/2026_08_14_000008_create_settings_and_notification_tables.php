<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Settings (key-value configuration-driven system settings)
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->default('general'); // general, billing, LIS, hr, notification
            $table->string('type')->default('text'); // text, textarea, boolean, file, select
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // Document sequence counters (thread-safe transaction sequence keys)
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('type')->unique(); // e.g. patient, employee, order, invoice, expense, partner
            $table->string('prefix');         // e.g. PAT, EMP, ORD, INV, EXP, REF
            $table->year('year');
            $table->unsignedInteger('last_value')->default(0);
            $table->timestamps();
            $table->unique(['type', 'year']);
        });

        // Notification Templates (dynamic templates)
        Schema::create('notification_templates', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // e.g. new_verification, leave_approved
            $table->string('name');
            $table->string('subject')->nullable();
            $table->text('body'); // e.g. "Employee {name} has submitted a leave request."
            $table->timestamps();
        });

        // In-App Notifications
        Schema::create('in_app_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // recipient
            $table->string('title');
            $table->text('message');
            $table->string('action_url')->nullable(); // click redirection link
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('in_app_notifications');
        Schema::dropIfExists('notification_templates');
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('settings');
    }
};
