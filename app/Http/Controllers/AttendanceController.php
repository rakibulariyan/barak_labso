<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceStatus;
use App\Models\Department;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    public function manage(Request $request)
    {
        $this->authorize('employees.attendance.manage');

        $date = $request->input('date', date('Y-m-d'));
        $departmentId = $request->input('department_id');

        $departments = Department::where('is_active', true)->get();
        $statuses = AttendanceStatus::where('is_active', true)->get();

        $query = Employee::with(['attendances' => function($q) use ($date) {
            $q->whereDate('date', $date);
        }, 'attendances.status', 'department', 'designation']);

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        $employees = $query->get();

        return view('employees.attendance_manage', compact('employees', 'departments', 'statuses', 'date', 'departmentId'));
    }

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
            Attendance::updateOrCreate(
                [
                    'employee_id' => $employeeId,
                    'date' => $date
                ],
                [
                    'status_id' => $data['status_id'],
                    'check_in' => $data['check_in'] ?: null,
                    'check_out' => $data['check_out'] ?: null,
                    'remarks' => $data['remarks'] ?: null,
                    'marked_by' => Auth::id()
                ]
            );
        }

        return redirect()->route('attendance.manage', ['date' => $date])->with('success', 'Attendance marked successfully for date ' . date('d-M-Y', strtotime($date)));
    }

    public function myAttendance(Request $request)
    {
        $employee = Auth::user()->employee;
        if (!$employee) {
            return redirect()->route('dashboard')->with('error', 'Employee HR profile not found.');
        }

        $month = $request->input('month', date('m'));
        $year = $request->input('year', date('Y'));

        $attendances = Attendance::with('status')
            ->where('employee_id', $employee->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->orderBy('date')
            ->get();

        return view('portal.attendance', compact('attendances', 'month', 'year'));
    }
}
