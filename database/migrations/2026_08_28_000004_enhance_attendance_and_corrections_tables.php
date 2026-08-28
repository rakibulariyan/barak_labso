<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Additive columns to attendances table
        Schema::table('attendances', function (Blueprint $table) {
            if (!Schema::hasColumn('attendances', 'check_in_latitude')) {
                $table->decimal('check_in_latitude', 10, 7)->nullable()->after('check_in');
                $table->decimal('check_in_longitude', 10, 7)->nullable()->after('check_in_latitude');
                $table->decimal('check_in_accuracy', 8, 2)->nullable()->after('check_in_longitude');
                $table->string('check_in_ip', 45)->nullable()->after('check_in_accuracy');
                $table->text('check_in_user_agent')->nullable()->after('check_in_ip');
                $table->decimal('check_in_distance_meters', 10, 2)->nullable()->after('check_in_user_agent');
                $table->boolean('check_in_is_within_radius')->nullable()->after('check_in_distance_meters');

                $table->decimal('check_out_latitude', 10, 7)->nullable()->after('check_out');
                $table->decimal('check_out_longitude', 10, 7)->nullable()->after('check_out_latitude');
                $table->decimal('check_out_accuracy', 8, 2)->nullable()->after('check_out_longitude');
                $table->string('check_out_ip', 45)->nullable()->after('check_out_accuracy');
                $table->text('check_out_user_agent')->nullable()->after('check_out_ip');
                $table->decimal('check_out_distance_meters', 10, 2)->nullable()->after('check_out_user_agent');
                $table->boolean('check_out_is_within_radius')->nullable()->after('check_out_distance_meters');

                $table->unsignedInteger('work_minutes')->default(0)->after('check_out_is_within_radius');
                $table->enum('source', ['employee', 'admin', 'system'])->default('employee')->after('work_minutes');
                $table->text('correction_reason')->nullable()->after('remarks');
                $table->foreignId('corrected_by')->nullable()->after('correction_reason')->constrained('users')->nullOnDelete();
                $table->timestamp('corrected_at')->nullable()->after('corrected_by');
            }
        });

        // 2. Dedicated audit log table for attendance corrections
        if (!Schema::hasTable('attendance_corrections')) {
            Schema::create('attendance_corrections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('attendance_id')->constrained('attendances')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->date('date');
                $table->foreignId('changed_by')->constrained('users')->cascadeOnDelete();
                $table->foreignId('old_status_id')->nullable()->constrained('attendance_statuses')->nullOnDelete();
                $table->foreignId('new_status_id')->nullable()->constrained('attendance_statuses')->nullOnDelete();
                $table->time('old_check_in')->nullable();
                $table->time('new_check_in')->nullable();
                $table->time('old_check_out')->nullable();
                $table->time('new_check_out')->nullable();
                $table->unsignedInteger('old_work_minutes')->default(0);
                $table->unsignedInteger('new_work_minutes')->default(0);
                $table->text('reason');
                $table->timestamps();

                $table->index(['employee_id', 'date']);
            });
        }

        // 3. Ensure comprehensive attendance status entries exist
        $statuses = [
            ['code' => 'P', 'name' => 'Present', 'color' => 'success', 'counts_as_present' => true, 'is_active' => true],
            ['code' => 'LT', 'name' => 'Late', 'color' => 'warning', 'counts_as_present' => true, 'is_active' => true],
            ['code' => 'HD', 'name' => 'Half Day', 'color' => 'info', 'counts_as_present' => true, 'is_active' => true],
            ['code' => 'A', 'name' => 'Absent', 'color' => 'danger', 'counts_as_present' => false, 'is_active' => true],
            ['code' => 'L', 'name' => 'Leave', 'color' => 'primary', 'counts_as_present' => false, 'is_active' => true],
            ['code' => 'HO', 'name' => 'Holiday', 'color' => 'secondary', 'counts_as_present' => false, 'is_active' => true],
            ['code' => 'WO', 'name' => 'Weekly Off', 'color' => 'secondary', 'counts_as_present' => false, 'is_active' => true],
            ['code' => 'MC', 'name' => 'Missing Checkout', 'color' => 'dark', 'counts_as_present' => true, 'is_active' => true],
        ];

        foreach ($statuses as $st) {
            DB::table('attendance_statuses')->updateOrInsert(
                ['code' => $st['code']],
                [
                    'name' => $st['name'],
                    'color' => $st['color'],
                    'counts_as_present' => $st['counts_as_present'],
                    'is_active' => $st['is_active'],
                    'created_at' => now(),
                    'updated_at' => now()
                ]
            );
        }

        // 4. Default Attendance Settings in settings table
        $defaultSettings = [
            'attendance_office_latitude' => ['value' => '24.817000', 'group' => 'hr', 'type' => 'text', 'description' => 'Office GPS Latitude coordinate'],
            'attendance_office_longitude' => ['value' => '92.797000', 'group' => 'hr', 'type' => 'text', 'description' => 'Office GPS Longitude coordinate'],
            'attendance_allowed_radius_meters' => ['value' => '100', 'group' => 'hr', 'type' => 'text', 'description' => 'Allowed geofence radius around office in meters'],
            'attendance_require_location' => ['value' => '1', 'group' => 'hr', 'type' => 'boolean', 'description' => 'Require GPS location for employee attendance'],
            'attendance_enforce_geofence' => ['value' => '1', 'group' => 'hr', 'type' => 'boolean', 'description' => 'Enforce office geofence boundary restriction'],
            'attendance_max_gps_accuracy_meters' => ['value' => '200', 'group' => 'hr', 'type' => 'text', 'description' => 'Maximum acceptable GPS accuracy threshold in meters'],
            'attendance_shift_start_time' => ['value' => '09:30', 'group' => 'hr', 'type' => 'text', 'description' => 'Official shift start time (HH:MM)'],
            'attendance_shift_end_time' => ['value' => '18:00', 'group' => 'hr', 'type' => 'text', 'description' => 'Official shift end time (HH:MM)'],
            'attendance_grace_period_minutes' => ['value' => '15', 'group' => 'hr', 'type' => 'text', 'description' => 'Grace period in minutes after shift start before marking Late'],
            'attendance_half_day_hours' => ['value' => '4.5', 'group' => 'hr', 'type' => 'text', 'description' => 'Minimum working hours required for Half Day'],
            'attendance_min_full_day_hours' => ['value' => '8.0', 'group' => 'hr', 'type' => 'text', 'description' => 'Minimum working hours required for Full Day Present'],
            'attendance_weekly_off_days' => ['value' => 'Sunday', 'group' => 'hr', 'type' => 'text', 'description' => 'Weekly off days (comma-separated, e.g. Sunday)'],
        ];

        foreach ($defaultSettings as $key => $data) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                [
                    'value' => $data['value'],
                    'group' => $data['group'],
                    'type' => $data['type'],
                    'description' => $data['description'],
                    'created_at' => now(),
                    'updated_at' => now()
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_corrections');
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn([
                'check_in_latitude', 'check_in_longitude', 'check_in_accuracy', 'check_in_ip', 'check_in_user_agent',
                'check_in_distance_meters', 'check_in_is_within_radius',
                'check_out_latitude', 'check_out_longitude', 'check_out_accuracy', 'check_out_ip', 'check_out_user_agent',
                'check_out_distance_meters', 'check_out_is_within_radius',
                'work_minutes', 'source', 'correction_reason', 'corrected_by', 'corrected_at'
            ]);
        });
    }
};
