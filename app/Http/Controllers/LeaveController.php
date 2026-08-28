<?php

namespace App\Http\Controllers;

use App\Models\LeaveApplication;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Services\LeaveBalanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LeaveController extends Controller
{
    // Admin: List all leave applications
    public function manage()
    {
        $this->authorize('employees.leave.approve');

        $pending = LeaveApplication::with(['employee.user', 'employee.department', 'leaveType'])
            ->where('status', 'pending')
            ->orderBy('from_date')
            ->get();

        $processed = LeaveApplication::with(['employee.user', 'employee.department', 'leaveType', 'reviewer'])
            ->whereIn('status', ['approved', 'rejected', 'cancelled'])
            ->orderByDesc('updated_at')
            ->take(100)
            ->get();

        return view('employees.leaves_manage', compact('pending', 'processed'));
    }

    // Admin: Approve a leave application
    public function approve(Request $request, $id)
    {
        $this->authorize('employees.leave.approve');

        $application = LeaveApplication::with('employee.user', 'leaveType')->findOrFail($id);
        
        if ($application->status !== 'pending') {
            return redirect()->route('leaves.manage')->with('error', 'This leave request has already been processed.');
        }

        DB::transaction(function () use ($request, $application) {
            $application->update([
                'status' => 'approved',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'admin_remarks' => $request->admin_remarks,
            ]);

            // Re-sync employee balances
            $year = (int)date('Y', strtotime($application->from_date));
            LeaveBalanceService::syncEmployeeBalances($application->employee_id, $year);

            // Create in-app notification for employee
            if ($application->employee && $application->employee->user_id) {
                \App\Models\InAppNotification::create([
                    'user_id' => $application->employee->user_id,
                    'title' => 'Leave Request Approved',
                    'message' => 'Your request for ' . $application->leaveType->name . ' (' . $application->total_days . ' days from ' . $application->from_date->format('d-M-Y') . ') has been approved.',
                    'action_url' => route('portal.leave'),
                ]);
            }

            if (function_exists('activity')) {
                activity('leave_request')
                    ->performedOn($application)
                    ->causedBy(Auth::user())
                    ->withProperties([
                        'employee_id' => $application->employee->user->employee_id ?? $application->employee_id,
                        'leave_type' => $application->leaveType->name ?? '',
                        'days' => $application->total_days,
                    ])
                    ->log("Approved leave request for employee {$application->employee->full_name}");
            }
        });

        return redirect()->route('leaves.manage')->with('success', 'Leave application approved successfully.');
    }

    // Admin: Reject a leave application
    public function reject(Request $request, $id)
    {
        $this->authorize('employees.leave.approve');

        $application = LeaveApplication::with('employee.user', 'leaveType')->findOrFail($id);

        if ($application->status !== 'pending') {
            return redirect()->route('leaves.manage')->with('error', 'This leave request has already been processed.');
        }

        DB::transaction(function () use ($request, $application) {
            $application->update([
                'status' => 'rejected',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'admin_remarks' => $request->admin_remarks,
            ]);

            // Re-sync employee balances to free up pending quota
            $year = (int)date('Y', strtotime($application->from_date));
            LeaveBalanceService::syncEmployeeBalances($application->employee_id, $year);

            // Create notification for employee
            if ($application->employee && $application->employee->user_id) {
                \App\Models\InAppNotification::create([
                    'user_id' => $application->employee->user_id,
                    'title' => 'Leave Request Rejected',
                    'message' => 'Your request for ' . $application->leaveType->name . ' from ' . $application->from_date->format('d-M-Y') . ' was not approved.',
                    'action_url' => route('portal.leave'),
                ]);
            }

            if (function_exists('activity')) {
                activity('leave_request')
                    ->performedOn($application)
                    ->causedBy(Auth::user())
                    ->withProperties([
                        'employee_id' => $application->employee->user->employee_id ?? $application->employee_id,
                        'reason' => $request->admin_remarks,
                    ])
                    ->log("Rejected leave request for employee {$application->employee->full_name}");
            }
        });

        return redirect()->route('leaves.manage')->with('success', 'Leave application marked as rejected.');
    }

    // Employee: Show leave applying portal view
    public function myLeavePortal()
    {
        $employee = Auth::user()->employee;
        if (!$employee) {
            return redirect()->route('dashboard')->with('error', 'Employee HR profile not found.');
        }

        $year = (int)date('Y');
        
        // Sync & calculate balances based on assigned policy
        if ($employee->currentLeavePolicy) {
            LeaveBalanceService::syncEmployeeBalances($employee->id, $year);
        }

        $employee->load([
            'currentLeavePolicy.policy.rules.leaveType',
            'leaveBalances.leaveType',
            'leaveApplications.leaveType'
        ]);

        $currentPolicy = $employee->currentLeavePolicy ? $employee->currentLeavePolicy->policy : null;
        $balances = $employee->leaveBalances->where('year', $year);

        // Allowed leave types from policy rules with available balances
        if ($currentPolicy) {
            $leaveTypes = $currentPolicy->rules->map(function($rule) use ($balances) {
                $type = $rule->leaveType;
                if ($type) {
                    $bal = $balances->firstWhere('leave_type_id', $type->id);
                    $type->available_remaining = $bal ? $bal->remaining : 0;
                    $type->allow_half_day_rule = $rule->allow_half_day;
                }
                return $type;
            })->filter();
        } else {
            $leaveTypes = collect();
        }

        $applications = $employee->leaveApplications()->with('leaveType')->orderByDesc('created_at')->get();

        return view('portal.leave', compact('employee', 'currentPolicy', 'balances', 'leaveTypes', 'applications', 'year'));
    }

    // Employee: Submit leave application
    public function apply(Request $request)
    {
        $employee = Auth::user()->employee;
        if (!$employee) {
            return redirect()->route('dashboard')->with('error', 'Employee HR profile not found.');
        }

        if (!$employee->currentLeavePolicy) {
            return redirect()->route('portal.leave')->with('error', 'You do not currently have an assigned Leave Policy. Please contact administration.');
        }

        $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'from_date' => 'required|date|after_or_equal:today',
            'to_date' => 'required|date|after_or_equal:from_date',
            'duration_type' => 'nullable|in:full_day,half_day',
            'reason' => 'required|string|min:5|max:1000',
            'attachment' => 'nullable|file|max:3072',
        ]);

        $fromDate = Carbon::parse($request->from_date);
        $toDate = Carbon::parse($request->to_date);

        if ($request->duration_type === 'half_day' && $fromDate->isSameDay($toDate)) {
            $totalDays = 0.5;
        } else {
            $totalDays = (float)($fromDate->diffInDays($toDate) + 1);
        }

        // Check for overlapping pending or approved leave requests
        $overlap = LeaveApplication::where('employee_id', $employee->id)
            ->whereIn('status', ['pending', 'approved'])
            ->where(function ($q) use ($request) {
                $q->whereBetween('from_date', [$request->from_date, $request->to_date])
                  ->orWhereBetween('to_date', [$request->from_date, $request->to_date])
                  ->orWhere(function ($sub) use ($request) {
                      $sub->where('from_date', '<=', $request->from_date)
                          ->where('to_date', '>=', $request->to_date);
                  });
            })
            ->exists();

        if ($overlap) {
            return redirect()->route('portal.leave')->with('error', 'You already have a leave request covering one or more selected dates.');
        }

        // Upload attachment if present
        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('leave_attachments', 'public');
        }

        // Sync & Verify Available Balance
        $year = (int)$fromDate->year;
        LeaveBalanceService::syncEmployeeBalances($employee->id, $year);

        $balance = LeaveBalance::where('employee_id', $employee->id)
            ->where('leave_type_id', $request->leave_type_id)
            ->where('year', $year)
            ->first();

        if ($balance) {
            if ($totalDays > $balance->remaining) {
                $formattedRem = LeaveBalanceService::formatDays($balance->remaining);
                $formattedReq = LeaveBalanceService::formatDays($totalDays);
                return redirect()->route('portal.leave')->with('error', "Insufficient leave balance. Requested: {$formattedReq}, Available Remaining: {$formattedRem}.");
            }
        }

        $application = LeaveApplication::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $request->leave_type_id,
            'from_date' => $request->from_date,
            'to_date' => $request->to_date,
            'total_days' => $totalDays,
            'reason' => $request->reason,
            'attachment' => $attachmentPath,
            'status' => 'pending'
        ]);

        // Re-sync balances so pending days are counted immediately
        LeaveBalanceService::syncEmployeeBalances($employee->id, $year);

        if (function_exists('activity')) {
            activity('leave_request')
                ->performedOn($application)
                ->causedBy(Auth::user())
                ->withProperties([
                    'employee_id' => Auth::user()->employee_id,
                    'leave_type_id' => $request->leave_type_id,
                    'total_days' => $totalDays,
                ])
                ->log("Submitted leave request for {$totalDays} days");
        }

        return redirect()->route('portal.leave')->with('success', 'Leave application submitted successfully for ' . LeaveBalanceService::formatDays($totalDays) . '.');
    }
}
