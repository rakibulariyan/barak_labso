<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceStatus;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Setting;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    /**
     * Employee Portal: View today's attendance, action controls, and monthly summary.
     */
    public function myAttendance(Request $request)
    {
        $user = Auth::user();
        $employee = $user->employee;

        if (!$employee) {
            return redirect()->route('dashboard')->with('error', 'Employee HR profile not found for this account.');
        }

        $today = now()->format('Y-m-d');
        $todayAttendance = Attendance::with('status')
            ->where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->first();

        // Check if employee has approved leave today
        $approvedLeaveToday = AttendanceService::getApprovedLeave($employee->id, $today);

        $month = $request->input('month', now()->format('m'));
        $year = $request->input('year', now()->format('Y'));

        $attendances = Attendance::with(['status', 'corrector'])
            ->where('employee_id', $employee->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->orderByDesc('date')
            ->get();

        // Calculate monthly statistics
        $stats = [
            'present' => $attendances->where('status.code', 'P')->count(),
            'late' => $attendances->where('status.code', 'LT')->count(),
            'half_day' => $attendances->where('status.code', 'HD')->count(),
            'absent' => $attendances->where('status.code', 'A')->count(),
            'leave' => $attendances->where('status.code', 'L')->count(),
            'total_minutes' => $attendances->sum('work_minutes'),
        ];

        $attendanceSettings = AttendanceService::getSettings();

        return view('portal.attendance', compact(
            'employee',
            'todayAttendance',
            'approvedLeaveToday',
            'attendances',
            'month',
            'year',
            'stats',
            'attendanceSettings'
        ));
    }

    /**
     * Employee Portal: Check In action with GPS validation and Geofencing.
     */
    public function checkIn(Request $request)
    {
        $user = Auth::user();
        if ($user->status !== 'active') {
            return response()->json(['success' => false, 'message' => 'Your employee account is inactive. Please contact administration.'], 403);
        }

        $employee = $user->employee;
        if (!$employee) {
            return response()->json(['success' => false, 'message' => 'Employee record not found.'], 404);
        }

        $today = now()->format('Y-m-d');
        $nowTime = now()->format('H:i:s');

        // Check for approved leave
        $approvedLeave = AttendanceService::getApprovedLeave($employee->id, $today);
        if ($approvedLeave) {
            return response()->json(['success' => false, 'message' => "You have an approved {$approvedLeave->leaveType->name} for today. Attendance cannot be recorded."], 422);
        }

        // Validate location
        $lat = $request->filled('latitude') ? (float) $request->latitude : null;
        $lon = $request->filled('longitude') ? (float) $request->longitude : null;
        $accuracy = $request->filled('accuracy') ? (float) $request->accuracy : null;

        $locValidation = AttendanceService::validateLocation($lat, $lon, $accuracy);
        if (!$locValidation['valid']) {
            return response()->json(['success' => false, 'message' => $locValidation['error']], 422);
        }

        // Transaction & duplicate check-in protection
        return DB::transaction(function () use ($employee, $today, $nowTime, $lat, $lon, $accuracy, $locValidation, $request, $user) {
            $existing = Attendance::where('employee_id', $employee->id)
                ->whereDate('date', $today)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->check_in) {
                return response()->json(['success' => false, 'message' => 'You have already checked in for today.'], 422);
            }

            // Determine status (Present vs Late)
            $status = AttendanceService::evaluateCheckInStatus($nowTime, $today, $employee->id);

            $attendance = Attendance::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'date' => $today,
                ],
                [
                    'status_id' => $status->id,
                    'check_in' => $nowTime,
                    'check_in_latitude' => $lat,
                    'check_in_longitude' => $lon,
                    'check_in_accuracy' => $accuracy,
                    'check_in_ip' => $request->ip(),
                    'check_in_user_agent' => $request->userAgent(),
                    'check_in_distance_meters' => $locValidation['distance'],
                    'check_in_is_within_radius' => $locValidation['is_within_radius'],
                    'source' => 'employee',
                    'marked_by' => $user->id,
                ]
            );

            if (function_exists('activity')) {
                activity('attendance')
                    ->performedOn($attendance)
                    ->causedBy($user)
                    ->withProperties([
                        'employee_id' => $user->employee_id,
                        'check_in' => $nowTime,
                        'status' => $status->name,
                        'distance_meters' => $locValidation['distance'],
                    ])
                    ->log("Employee {$employee->full_name} ({$user->employee_id}) checked in at {$nowTime}");
            }

            return response()->json([
                'success' => true,
                'message' => "Check-In successful at " . date('h:i A', strtotime($nowTime)),
                'check_in' => date('h:i A', strtotime($nowTime)),
                'status' => $status->name,
                'status_color' => $status->color,
            ]);
        });
    }

    /**
     * Employee Portal: Check Out action with GPS validation and duration calculation.
     */
    public function checkOut(Request $request)
    {
        $user = Auth::user();
        if ($user->status !== 'active') {
            return response()->json(['success' => false, 'message' => 'Your employee account is inactive.'], 403);
        }

        $employee = $user->employee;
        if (!$employee) {
            return response()->json(['success' => false, 'message' => 'Employee record not found.'], 404);
        }

        $today = now()->format('Y-m-d');
        $nowTime = now()->format('H:i:s');

        // Validate location
        $lat = $request->filled('latitude') ? (float) $request->latitude : null;
        $lon = $request->filled('longitude') ? (float) $request->longitude : null;
        $accuracy = $request->filled('accuracy') ? (float) $request->accuracy : null;

        $locValidation = AttendanceService::validateLocation($lat, $lon, $accuracy);
        if (!$locValidation['valid']) {
            return response()->json(['success' => false, 'message' => $locValidation['error']], 422);
        }

        return DB::transaction(function () use ($employee, $today, $nowTime, $lat, $lon, $accuracy, $locValidation, $request, $user) {
            $attendance = Attendance::where('employee_id', $employee->id)
                ->whereDate('date', $today)
                ->lockForUpdate()
                ->first();

            if (!$attendance || !$attendance->check_in) {
                return response()->json(['success' => false, 'message' => 'No active check-in record found for today.'], 422);
            }

            if ($attendance->check_out) {
                return response()->json(['success' => false, 'message' => 'You have already checked out for today.'], 422);
            }

            // Calculate total work duration in minutes
            $workMinutes = AttendanceService::calculateWorkMinutes($attendance->check_in, $nowTime);

            $attendance->update([
                'check_out' => $nowTime,
                'check_out_latitude' => $lat,
                'check_out_longitude' => $lon,
                'check_out_accuracy' => $accuracy,
                'check_out_ip' => $request->ip(),
                'check_out_user_agent' => $request->userAgent(),
                'check_out_distance_meters' => $locValidation['distance'],
                'check_out_is_within_radius' => $locValidation['is_within_radius'],
                'work_minutes' => $workMinutes,
            ]);

            $h = floor($workMinutes / 60);
            $m = $workMinutes % 60;
            $durationFormatted = sprintf('%02dh %02dm', $h, $m);

            if (function_exists('activity')) {
                activity('attendance')
                    ->performedOn($attendance)
                    ->causedBy($user)
                    ->withProperties([
                        'employee_id' => $user->employee_id,
                        'check_out' => $nowTime,
                        'work_minutes' => $workMinutes,
                    ])
                    ->log("Employee {$employee->full_name} ({$user->employee_id}) checked out at {$nowTime} (Duration: {$durationFormatted})");
            }

            return response()->json([
                'success' => true,
                'message' => "Check-Out recorded at " . date('h:i A', strtotime($nowTime)),
                'check_out' => date('h:i A', strtotime($nowTime)),
                'work_duration' => $durationFormatted,
            ]);
        });
    }

    /**
     * Admin Portal: Daily Attendance Management Dashboard.
     */
    public function manage(Request $request)
    {
        $this->authorize('employees.attendance.manage');

        $date = $request->input('date', now()->format('Y-m-d'));
        $departmentId = $request->input('department_id');
        $employeeId = $request->input('employee_id');
        $statusId = $request->input('status_id');

        $departments = Department::where('is_active', true)->orderBy('name')->get();
        $statuses = AttendanceStatus::where('is_active', true)->get();

        $query = Employee::with([
            'user',
            'department',
            'designation',
            'attendances' => function ($q) use ($date) {
                $q->whereDate('date', $date);
            },
            'attendances.status',
            'attendances.corrector',
            'attendances.corrections',
            'leaveApplications' => function ($q) use ($date) {
                $q->where('status', 'approved')
                  ->whereDate('from_date', '<=', $date)
                  ->whereDate('to_date', '>=', $date);
            },
            'leaveApplications.leaveType'
        ])->whereHas('user', function ($q) {
            $q->where('status', '!=', 'terminated');
        });

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        if ($employeeId) {
            $query->where('id', $employeeId);
        }

        $allEmployees = Employee::with('user')->get();
        $employees = $query->get();

        // Calculate summary cards for the selected date
        $summary = [
            'present' => 0,
            'late' => 0,
            'half_day' => 0,
            'absent' => 0,
            'leave' => 0,
            'missing_checkout' => 0,
            'total' => $employees->count(),
        ];

        foreach ($employees as $emp) {
            $att = $emp->attendances->first();
            $leave = $emp->leaveApplications->first();

            if ($att) {
                $code = $att->status->code ?? '';
                if ($code === 'P') $summary['present']++;
                elseif ($code === 'LT') $summary['late']++;
                elseif ($code === 'HD') $summary['half_day']++;
                elseif ($code === 'A') $summary['absent']++;
                elseif ($code === 'L') $summary['leave']++;

                if ($att->check_in && !$att->check_out && !Carbon::parse($date)->isToday()) {
                    $summary['missing_checkout']++;
                }
            } elseif ($leave) {
                $summary['leave']++;
            } else {
                $summary['absent']++;
            }
        }

        // Apply status filter in memory if selected
        if ($statusId) {
            $selectedStatus = AttendanceStatus::find($statusId);
            if ($selectedStatus) {
                $employees = $employees->filter(function ($emp) use ($selectedStatus) {
                    $att = $emp->attendances->first();
                    if ($selectedStatus->code === 'L') {
                        return ($att && $att->status_id == $selectedStatus->id) || $emp->leaveApplications->isNotEmpty();
                    }
                    if ($selectedStatus->code === 'A') {
                        return ($att && $att->status_id == $selectedStatus->id) || (!$att && $emp->leaveApplications->isEmpty());
                    }
                    return $att && $att->status_id == $selectedStatus->id;
                });
            }
        }

        return view('employees.attendance_manage', compact(
            'employees',
            'allEmployees',
            'departments',
            'statuses',
            'date',
            'departmentId',
            'employeeId',
            'statusId',
            'summary'
        ));
    }

    /**
     * Admin Portal: Bulk save daily attendance changes.
     */
    public function store(Request $request)
    {
        $this->authorize('employees.attendance.manage');

        $request->validate([
            'date' => 'required|date',
            'attendance' => 'required|array',
            'attendance.*.status_id' => 'required|exists:attendance_statuses,id',
            'attendance.*.check_in' => 'nullable|string',
            'attendance.*.check_out' => 'nullable|string',
            'attendance.*.remarks' => 'nullable|string|max:255',
        ]);

        $date = $request->date;

        foreach ($request->attendance as $employeeId => $data) {
            $checkIn = $data['check_in'] ? date('H:i:s', strtotime($data['check_in'])) : null;
            $checkOut = $data['check_out'] ? date('H:i:s', strtotime($data['check_out'])) : null;
            $workMinutes = ($checkIn && $checkOut) ? AttendanceService::calculateWorkMinutes($checkIn, $checkOut) : 0;

            Attendance::updateOrCreate(
                [
                    'employee_id' => $employeeId,
                    'date' => $date
                ],
                [
                    'status_id' => $data['status_id'],
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'work_minutes' => $workMinutes,
                    'remarks' => $data['remarks'] ?: null,
                    'source' => 'admin',
                    'marked_by' => Auth::id()
                ]
            );
        }

        return redirect()->route('attendance.manage', ['date' => $date])->with('success', 'Attendance marked successfully for date ' . date('d-M-Y', strtotime($date)));
    }

    /**
     * Admin Portal: Correct an existing attendance record with mandatory audit reason.
     */
    public function correct(Request $request, $id)
    {
        $this->authorize('employees.attendance.manage');

        $request->validate([
            'status_id' => 'required|exists:attendance_statuses,id',
            'check_in' => 'nullable|string',
            'check_out' => 'nullable|string',
            'correction_reason' => 'required|string|min:5|max:500',
        ]);

        $attendance = Attendance::with('status', 'employee.user')->findOrFail($id);
        $oldStatusId = $attendance->status_id;
        $oldCheckIn = $attendance->check_in;
        $oldCheckOut = $attendance->check_out;
        $oldWorkMinutes = $attendance->work_minutes;

        $newCheckIn = $request->filled('check_in') ? date('H:i:s', strtotime($request->check_in)) : null;
        $newCheckOut = $request->filled('check_out') ? date('H:i:s', strtotime($request->check_out)) : null;
        $newWorkMinutes = ($newCheckIn && $newCheckOut) ? AttendanceService::calculateWorkMinutes($newCheckIn, $newCheckOut) : 0;

        // Record audit entry in attendance_corrections table
        AttendanceCorrection::create([
            'attendance_id' => $attendance->id,
            'employee_id' => $attendance->employee_id,
            'date' => $attendance->date,
            'changed_by' => Auth::id(),
            'old_status_id' => $oldStatusId,
            'new_status_id' => $request->status_id,
            'old_check_in' => $oldCheckIn,
            'new_check_in' => $newCheckIn,
            'old_check_out' => $oldCheckOut,
            'new_check_out' => $newCheckOut,
            'old_work_minutes' => $oldWorkMinutes,
            'new_work_minutes' => $newWorkMinutes,
            'reason' => $request->correction_reason,
        ]);

        // Update attendance record
        $attendance->update([
            'status_id' => $request->status_id,
            'check_in' => $newCheckIn,
            'check_out' => $newCheckOut,
            'work_minutes' => $newWorkMinutes,
            'correction_reason' => $request->correction_reason,
            'corrected_by' => Auth::id(),
            'corrected_at' => now(),
            'source' => 'admin',
        ]);

        if (function_exists('activity')) {
            activity('attendance')
                ->performedOn($attendance)
                ->causedBy(Auth::user())
                ->withProperties([
                    'employee_id' => $attendance->employee->user->employee_id ?? $attendance->employee_id,
                    'date' => $attendance->date->format('Y-m-d'),
                    'reason' => $request->correction_reason,
                    'old_status' => $attendance->status->name ?? '',
                    'new_status' => AttendanceStatus::find($request->status_id)->name ?? '',
                ])
                ->log("Administrator corrected attendance for employee {$attendance->employee->full_name} on {$attendance->date->format('d-M-Y')}");
        }

        return redirect()->route('attendance.manage', ['date' => $attendance->date->format('Y-m-d')])
            ->with('success', 'Attendance record corrected and logged successfully.');
    }

    /**
     * Admin Portal: Manage Attendance Settings (Office GPS, Geofence, Shifts, Grace Period).
     */
    public function settings()
    {
        $this->authorize('employees.attendance.manage');

        $settings = AttendanceService::getSettings();
        return view('employees.attendance_settings', compact('settings'));
    }

    /**
     * Admin Portal: Save updated Attendance Settings.
     */
    public function updateSettings(Request $request)
    {
        $this->authorize('employees.attendance.manage');

        $request->validate([
            'office_latitude' => 'required|numeric|between:-90,90',
            'office_longitude' => 'required|numeric|between:-180,180',
            'allowed_radius_meters' => 'required|numeric|min:10|max:5000',
            'max_gps_accuracy_meters' => 'required|numeric|min:10|max:1000',
            'shift_start_time' => 'required|string',
            'shift_end_time' => 'required|string',
            'grace_period_minutes' => 'required|integer|min:0|max:120',
            'half_day_hours' => 'required|numeric|min:1|max:12',
            'min_full_day_hours' => 'required|numeric|min:1|max:16',
            'weekly_off_days' => 'nullable|array',
        ]);

        Setting::set('attendance_office_latitude', $request->office_latitude, 'hr', 'text');
        Setting::set('attendance_office_longitude', $request->office_longitude, 'hr', 'text');
        Setting::set('attendance_allowed_radius_meters', $request->allowed_radius_meters, 'hr', 'text');
        Setting::set('attendance_require_location', $request->has('require_location') ? '1' : '0', 'hr', 'boolean');
        Setting::set('attendance_enforce_geofence', $request->has('enforce_geofence') ? '1' : '0', 'hr', 'boolean');
        Setting::set('attendance_max_gps_accuracy_meters', $request->max_gps_accuracy_meters, 'hr', 'text');
        Setting::set('attendance_shift_start_time', $request->shift_start_time, 'hr', 'text');
        Setting::set('attendance_shift_end_time', $request->shift_end_time, 'hr', 'text');
        Setting::set('attendance_grace_period_minutes', $request->grace_period_minutes, 'hr', 'text');
        Setting::set('attendance_half_day_hours', $request->half_day_hours, 'hr', 'text');
        Setting::set('attendance_min_full_day_hours', $request->min_full_day_hours, 'hr', 'text');
        Setting::set('attendance_weekly_off_days', implode(',', $request->input('weekly_off_days', ['Sunday'])), 'hr', 'text');

        return redirect()->route('attendance.settings')->with('success', 'Attendance rules & geofence settings updated successfully.');
    }
}
