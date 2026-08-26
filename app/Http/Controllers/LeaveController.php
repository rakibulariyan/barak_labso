<?php

namespace App\Http\Controllers;

use App\Models\LeaveApplication;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LeaveController extends Controller
{
    // Admin: List all leave applications
    public function manage()
    {
        $this->authorize('employees.leave.approve');

        $pending = LeaveApplication::with(['employee.user', 'leaveType'])
            ->where('status', 'pending')
            ->orderBy('from_date')
            ->get();

        $processed = LeaveApplication::with(['employee.user', 'leaveType', 'reviewer'])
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

        $application = LeaveApplication::findOrFail($id);
        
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

            // Adjust leave balance
            $year = date('Y', strtotime($application->from_date));
            $balance = LeaveBalance::where('employee_id', $application->employee_id)
                ->where('leave_type_id', $application->leave_type_id)
                ->where('year', $year)
                ->first();

            if ($balance) {
                $balance->used += $application->total_days;
                $balance->save();
            }

            // Create notification for employee
            \App\Models\InAppNotification::create([
                'user_id' => $application->employee->user_id,
                'title' => 'Leave Request Approved',
                'message' => 'Your request for ' . $application->leaveType->name . ' from ' . $application->from_date->format('d-M-Y') . ' has been approved.',
                'action_url' => route('portal.leave'),
            ]);
        });

        return redirect()->route('leaves.manage')->with('success', 'Leave application approved.');
    }

    // Admin: Reject a leave application
    public function reject(Request $request, $id)
    {
        $this->authorize('employees.leave.approve');

        $application = LeaveApplication::findOrFail($id);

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

            // Create notification for employee
            \App\Models\InAppNotification::create([
                'user_id' => $application->employee->user_id,
                'title' => 'Leave Request Rejected',
                'message' => 'Your request for ' . $application->leaveType->name . ' from ' . $application->from_date->format('d-M-Y') . ' has been rejected.',
                'action_url' => route('portal.leave'),
            ]);
        });

        return redirect()->route('leaves.manage')->with('success', 'Leave application rejected.');
    }

    // Employee: Show leave applying portal view
    public function myLeavePortal()
    {
        $employee = Auth::user()->employee;
        if (!$employee) {
            return redirect()->route('dashboard')->with('error', 'Employee HR profile not found.');
        }

        $year = date('Y');
        $balances = LeaveBalance::with('leaveType')
            ->where('employee_id', $employee->id)
            ->where('year', $year)
            ->get();

        $leaveTypes = LeaveType::where('is_active', true)->get();

        $applications = LeaveApplication::with('leaveType')
            ->where('employee_id', $employee->id)
            ->orderByDesc('created_at')
            ->get();

        return view('portal.leave', compact('balances', 'leaveTypes', 'applications'));
    }

    // Employee: Submit leave application
    public function apply(Request $request)
    {
        $employee = Auth::user()->employee;
        if (!$employee) {
            return redirect()->route('dashboard')->with('error', 'Employee HR profile not found.');
        }

        $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'from_date' => 'required|date|after_or_equal:today',
            'to_date' => 'required|date|after_or_equal:from_date',
            'reason' => 'required|string',
            'attachment' => 'nullable|file|max:2048',
        ]);

        $fromDate = strtotime($request->from_date);
        $toDate = strtotime($request->to_date);
        $totalDays = (($toDate - $fromDate) / 86400) + 1; // inclusive count

        // Upload attachment
        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('leave_attachments', 'public');
        }

        // Verify balance
        $year = date('Y', $fromDate);
        $balance = LeaveBalance::where('employee_id', $employee->id)
            ->where('leave_type_id', $request->leave_type_id)
            ->where('year', $year)
            ->first();

        if ($balance) {
            $remaining = $balance->allocated - $balance->used;
            if ($totalDays > $remaining) {
                return redirect()->route('portal.leave')->with('error', 'Insufficient leave balance. Requested: ' . $totalDays . ' days, Available: ' . $remaining . ' days.');
            }
        }

        LeaveApplication::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $request->leave_type_id,
            'from_date' => $request->from_date,
            'to_date' => $request->to_date,
            'total_days' => $totalDays,
            'reason' => $request->reason,
            'attachment' => $attachmentPath,
            'status' => 'pending'
        ]);

        return redirect()->route('portal.leave')->with('success', 'Leave application submitted successfully for ' . $totalDays . ' days.');
    }
}
