<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceStatus;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\Setting;
use Carbon\Carbon;

class AttendanceService
{
    /**
     * Calculate geodesic distance in meters using Haversine formula.
     */
    public static function calculateDistanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000; // Earth radius in meters
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return round($earthRadius * $c, 2);
    }

    /**
     * Retrieve all configured attendance settings.
     */
    public static function getSettings(): array
    {
        return [
            'office_latitude' => (float) Setting::get('attendance_office_latitude', 24.817000),
            'office_longitude' => (float) Setting::get('attendance_office_longitude', 92.797000),
            'allowed_radius_meters' => (float) Setting::get('attendance_allowed_radius_meters', 100),
            'require_location' => (bool) Setting::get('attendance_require_location', 1),
            'enforce_geofence' => (bool) Setting::get('attendance_enforce_geofence', 1),
            'max_gps_accuracy_meters' => (float) Setting::get('attendance_max_gps_accuracy_meters', 200),
            'shift_start_time' => Setting::get('attendance_shift_start_time', '09:30'),
            'shift_end_time' => Setting::get('attendance_shift_end_time', '18:00'),
            'grace_period_minutes' => (int) Setting::get('attendance_grace_period_minutes', 15),
            'half_day_hours' => (float) Setting::get('attendance_half_day_hours', 4.5),
            'min_full_day_hours' => (float) Setting::get('attendance_min_full_day_hours', 8.0),
            'weekly_off_days' => array_filter(array_map('trim', explode(',', Setting::get('attendance_weekly_off_days', 'Sunday')))),
        ];
    }

    /**
     * Validate submitted GPS location against office geofence rules.
     */
    public static function validateLocation(?float $lat, ?float $lon, ?float $accuracy): array
    {
        $settings = self::getSettings();

        if ($settings['require_location'] && ($lat === null || $lon === null)) {
            return [
                'valid' => false,
                'distance' => null,
                'is_within_radius' => false,
                'error' => 'GPS Location access is required to mark attendance.',
            ];
        }

        if ($lat === null || $lon === null) {
            return [
                'valid' => true,
                'distance' => null,
                'is_within_radius' => null,
                'error' => null,
            ];
        }

        // Validate coordinate ranges
        if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
            return [
                'valid' => false,
                'distance' => null,
                'is_within_radius' => false,
                'error' => 'Invalid GPS coordinates received.',
            ];
        }

        // Check accuracy threshold
        if ($accuracy !== null && $accuracy > $settings['max_gps_accuracy_meters']) {
            return [
                'valid' => false,
                'distance' => null,
                'is_within_radius' => false,
                'error' => "GPS accuracy is too low ({$accuracy}m). Maximum acceptable is {$settings['max_gps_accuracy_meters']}m. Please try again.",
            ];
        }

        // Calculate distance from office
        $distance = self::calculateDistanceMeters(
            $settings['office_latitude'],
            $settings['office_longitude'],
            $lat,
            $lon
        );

        $isWithin = ($distance <= $settings['allowed_radius_meters']);

        if ($settings['enforce_geofence'] && !$isWithin) {
            return [
                'valid' => false,
                'distance' => $distance,
                'is_within_radius' => false,
                'error' => "You are {$distance}m away from the office. Allowed radius is {$settings['allowed_radius_meters']}m.",
            ];
        }

        return [
            'valid' => true,
            'distance' => $distance,
            'is_within_radius' => $isWithin,
            'error' => null,
        ];
    }

    /**
     * Determine auto attendance status for Check-In (Present vs Late).
     */
    public static function evaluateCheckInStatus(string $checkInTime, string $date, int $employeeId): AttendanceStatus
    {
        $settings = self::getSettings();
        
        $presentStatus = AttendanceStatus::where('code', 'P')->first() ?? AttendanceStatus::firstOrCreate(['code' => 'P'], ['name' => 'Present', 'color' => 'success', 'counts_as_present' => true, 'is_active' => true]);
        $lateStatus = AttendanceStatus::where('code', 'LT')->first() ?? AttendanceStatus::firstOrCreate(['code' => 'LT'], ['name' => 'Late', 'color' => 'warning', 'counts_as_present' => true, 'is_active' => true]);

        $shiftStart = Carbon::parse($date . ' ' . $settings['shift_start_time']);
        $lateThreshold = $shiftStart->copy()->addMinutes($settings['grace_period_minutes']);
        $actualCheckIn = Carbon::parse($date . ' ' . $checkInTime);

        if ($actualCheckIn->greaterThan($lateThreshold)) {
            return $lateStatus;
        }

        return $presentStatus;
    }

    /**
     * Calculate work duration in minutes between check-in and check-out.
     */
    public static function calculateWorkMinutes(string $checkIn, string $checkOut): int
    {
        $in = Carbon::parse($checkIn);
        $out = Carbon::parse($checkOut);

        if ($out->lessThan($in)) {
            return 0;
        }

        return (int) abs($out->diffInMinutes($in));
    }

    /**
     * Check if employee has an approved leave on the given date.
     */
    public static function getApprovedLeave(int $employeeId, string $date): ?LeaveApplication
    {
        return LeaveApplication::with('leaveType')
            ->where('employee_id', $employeeId)
            ->where('status', 'approved')
            ->whereDate('from_date', '<=', $date)
            ->whereDate('to_date', '>=', $date)
            ->first();
    }
}
