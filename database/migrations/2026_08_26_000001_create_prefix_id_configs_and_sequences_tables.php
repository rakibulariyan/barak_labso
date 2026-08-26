<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('prefix_id_configs')) {
            Schema::create('prefix_id_configs', function (Blueprint $table) {
                $table->id();
                $table->string('entity_key', 50)->unique();
                $table->string('display_name', 100);
                $table->string('prefix', 30);
                $table->string('format', 100); // e.g. {PREFIX}/{YY}/{MM}/{SEQ}, {PREFIX}-{YYYY}-{SEQ}
                $table->unsignedSmallInteger('padding')->default(5);
                $table->enum('reset_period', ['never', 'daily', 'monthly', 'yearly'])->default('yearly');
                $table->unsignedInteger('starting_number')->default(1);
                $table->boolean('is_active')->default(true);
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('prefix_id_sequences')) {
            Schema::create('prefix_id_sequences', function (Blueprint $table) {
                $table->id();
                $table->foreignId('prefix_id_config_id')->constrained('prefix_id_configs')->onDelete('cascade');
                $table->string('period_key', 30)->default('all'); // e.g. '2026', '2026-08', '2026-08-26', 'all'
                $table->unsignedBigInteger('current_number')->default(0);
                $table->timestamps();

                $table->unique(['prefix_id_config_id', 'period_key']);
            });
        }

        // Populate initial configs & synchronize current sequence state safely
        $yearFull = date('Y');
        $yearShort = date('y');
        $month = date('m');
        $now = now();

        $initialConfigs = [
            [
                'entity_key' => 'test_request',
                'display_name' => 'Test Request / Lab Order',
                'prefix' => 'BLS',
                'format' => '{PREFIX}/{YY}/{MM}/{SEQ}',
                'padding' => 5,
                'reset_period' => 'monthly',
                'starting_number' => 1,
                'description' => 'Sequential order and test request identification number',
            ],
            [
                'entity_key' => 'invoice',
                'display_name' => 'Patient Invoice',
                'prefix' => 'INV',
                'format' => '{PREFIX}-{YYYY}-{SEQ}',
                'padding' => 6,
                'reset_period' => 'yearly',
                'starting_number' => 1,
                'description' => 'Patient billing and test requisition invoice number',
            ],
            [
                'entity_key' => 'patient',
                'display_name' => 'Patient ID (PID)',
                'prefix' => 'PT',
                'format' => '{PREFIX}-{YYYY}-{SEQ}',
                'padding' => 4,
                'reset_period' => 'yearly',
                'starting_number' => 1,
                'description' => 'Unique patient registration identifier',
            ],
            [
                'entity_key' => 'expense',
                'display_name' => 'Administrative Expense',
                'prefix' => 'EXP',
                'format' => '{PREFIX}-{YYYY}-{SEQ}',
                'padding' => 6,
                'reset_period' => 'yearly',
                'starting_number' => 1,
                'description' => 'Laboratory operational and administrative expense log number',
            ],
            [
                'entity_key' => 'referral_partner',
                'display_name' => 'Referral Partner ID',
                'prefix' => 'RF',
                'format' => '{PREFIX}/{YY}/{MM}/{SEQ}',
                'padding' => 3,
                'reset_period' => 'monthly',
                'starting_number' => 1,
                'description' => 'Affiliate doctor and hospital referral partner identifier',
            ],
            [
                'entity_key' => 'employee',
                'display_name' => 'Employee ID',
                'prefix' => 'E',
                'format' => '{PREFIX}{SEQ}',
                'padding' => 4,
                'reset_period' => 'never',
                'starting_number' => 1,
                'description' => 'Staff and laboratory technician employee code',
            ],
            [
                'entity_key' => 'settlement',
                'display_name' => 'Referral Settlement',
                'prefix' => 'SET',
                'format' => '{PREFIX}-{YYYY}-{SEQ}',
                'padding' => 6,
                'reset_period' => 'yearly',
                'starting_number' => 1,
                'description' => 'Referral commission payout and settlement voucher number',
            ],
            [
                'entity_key' => 'purchase',
                'display_name' => 'Inventory Purchase Order',
                'prefix' => 'PUR',
                'format' => '{PREFIX}-{YYYY}-{SEQ}',
                'padding' => 6,
                'reset_period' => 'yearly',
                'starting_number' => 1,
                'description' => 'Supplier inventory procurement and purchase requisition number',
            ],
            [
                'entity_key' => 'inventory_item',
                'display_name' => 'Inventory Item Code',
                'prefix' => 'ITEM',
                'format' => '{PREFIX}-{YYYY}-{SEQ}',
                'padding' => 6,
                'reset_period' => 'yearly',
                'starting_number' => 1,
                'description' => 'Laboratory reagent, consumable, and stock catalog item code',
            ],
        ];

        foreach ($initialConfigs as $cfg) {
            $configId = DB::table('prefix_id_configs')->insertGetId(array_merge($cfg, [
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]));

            // Synchronize current sequence state from existing tables
            $periodKey = 'all';
            if ($cfg['reset_period'] === 'yearly') {
                $periodKey = $yearFull;
            } elseif ($cfg['reset_period'] === 'monthly') {
                $periodKey = $yearFull . '-' . $month;
            } elseif ($cfg['reset_period'] === 'daily') {
                $periodKey = date('Y-m-d');
            }

            $currentVal = 0;

            if ($cfg['entity_key'] === 'test_request') {
                $seqRow = DB::table('test_request_sequences')->where('year', (int)$yearFull)->where('month', (int)$month)->first();
                $currentVal = $seqRow ? (int)$seqRow->last_value : 0;
            } elseif ($cfg['entity_key'] === 'employee') {
                $seqRow = DB::table('employee_sequences')->first();
                $currentVal = $seqRow ? (int)$seqRow->last_value : 0;
            } elseif ($cfg['entity_key'] === 'referral_partner') {
                $seqRow = DB::table('referral_partner_sequences')->where('year', (int)$yearFull)->where('month', (int)$month)->first();
                $currentVal = $seqRow ? (int)$seqRow->last_value : 0;
            } elseif (in_array($cfg['entity_key'], ['invoice', 'expense', 'settlement', 'purchase', 'inventory_item'], true)) {
                $seqRow = DB::table('document_sequences')->where('type', $cfg['entity_key'])->where('year', (int)$yearFull)->first();
                $currentVal = $seqRow ? (int)$seqRow->last_value : 0;
            }

            DB::table('prefix_id_sequences')->insert([
                'prefix_id_config_id' => $configId,
                'period_key' => $periodKey,
                'current_number' => $currentVal,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Add MenuItem for Prefix ID Config under Settings module
        $settingsModule = DB::table('modules')->where('slug', 'settings')->first();
        if ($settingsModule) {
            $exists = DB::table('menu_items')
                ->where('module_id', $settingsModule->id)
                ->where('route_name', 'settings.prefix_config.index')
                ->exists();

            if (!$exists) {
                DB::table('menu_items')->insert([
                    'module_id' => $settingsModule->id,
                    'parent_id' => null,
                    'label' => 'Prefix ID Config',
                    'route_name' => 'settings.prefix_config.index',
                    'icon' => 'fas fa-hashtag',
                    'permission_slug' => 'settings.view',
                    'sort_order' => 3,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('menu_items')->where('route_name', 'settings.prefix_config.index')->delete();
        Schema::dropIfExists('prefix_id_sequences');
        Schema::dropIfExists('prefix_id_configs');
    }
};
