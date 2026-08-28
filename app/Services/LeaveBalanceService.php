<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeLeavePolicy;
use App\Models\LeaveApplication;
use App\Models\LeaveBalance;
use App\Models\LeaveBalanceAdjustment;
use App\Models\LeavePolicy;
use App\Models\LeavePolicyRule;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LeaveBalanceService
{
    /**
     * Format days count cleanly (e.g. "12 days", "7.5 days", "1 day", "0 days").
     */
    public static function formatDays(float $days): string
    {
        $val = (floor($days) == $days) ? (int)$days : round($days, 1);
        return $val . ($val == 1 ? ' day' : ' days');
    }

    /**
     * Assign a Leave Policy to an employee and initialize calculated balances.
     */
    public static function assignPolicyToEmployee(int $employeeId, int $policyId, string $effectiveFrom, ?int $assignedBy = null): EmployeeLeavePolicy
    {
        return DB::transaction(function () use ($employeeId, $policyId, $effectiveFrom, $assignedBy) {
            $employee = Employee::findOrFail($employeeId);
            $policy = LeavePolicy::with('rules.leaveType')->findOrFail($policyId);

            // Deactivate existing active policies
            EmployeeLeavePolicy::where('employee_id', $employeeId)
                ->where('is_current', true)
                ->update([
                    'is_current' => false,
                    'effective_to' => Carbon::parse($effectiveFrom)->subDay()->format('Y-m-d'),
                ]);

            // Create new assignment
            $assignment = EmployeeLeavePolicy::create([
                'employee_id' => $employeeId,
                'leave_policy_id' => $policyId,
                'effective_from' => $effectiveFrom,
                'is_current' => true,
                'assigned_by' => $assignedBy,
            ]);

            // Sync/Initialize balances for the policy year
            self::syncEmployeeBalances($employeeId, $policy->leave_year);

            if (function_exists('activity')) {
                activity('leave_policy')
                    ->performedOn($policy)
                    ->causedBy(auth()->user())
                    ->withProperties([
                        'employee_id' => $employee->user->employee_id ?? $employee->id,
                        'policy_name' => $policy->name,
                        'effective_from' => $effectiveFrom,
                    ])
                    ->log("Assigned leave policy '{$policy->name}' to employee {$employee->full_name}");
            }

            return $assignment;
        });
    }

    /**
     * Recalculate and synchronize leave balances for an employee based on assigned policy.
     */
    public static function syncEmployeeBalances(int $employeeId, ?int $year = null): Collection
    {
        $year = $year ?: (int)date('Y');
        $employee = Employee::with(['currentLeavePolicy.policy.rules.leaveType'])->find($employeeId);

        if (!$employee || !$employee->currentLeavePolicy || !$employee->currentLeavePolicy->policy) {
            return collect();
        }

        $policy = $employee->currentLeavePolicy->policy;
        $joiningDate = $employee->joining_date ? Carbon::parse($employee->joining_date) : Carbon::create($year, 1, 1);
        $currentMonth = (int)date('n'); // 1 to 12

        $syncedBalances = collect();

        foreach ($policy->rules as $rule) {
            $entitlement = (float)$rule->annual_entitlement;

            // Pro-Rata calculation if employee joined in this leave year
            if ($policy->is_pro_rata && $joiningDate->year == $year) {
                $joiningMonth = (int)$joiningDate->month;
                $activeMonths = max(1, 12 - $joiningMonth + 1);
                $allocated = round(($entitlement / 12) * $activeMonths, 1);
            } else {
                $allocated = $entitlement;
            }

            // Accrual schedule calculation
            if ($rule->accrual_method === 'monthly') {
                if ($joiningDate->year == $year && $joiningDate->month > $currentMonth) {
                    $accrued = 0.0;
                } else {
                    $startMonth = ($joiningDate->year == $year) ? (int)$joiningDate->month : 1;
                    $elapsedMonths = max(0, min(12, $currentMonth - $startMonth + 1));
                    $accrued = min($allocated, round(($entitlement / 12) * $elapsedMonths, 1));
                }
            } else {
                // Annual allotment upfront
                $accrued = $allocated;
            }

            // Calculate used days from approved requests in this year
            $usedDays = (float)LeaveApplication::where('employee_id', $employeeId)
                ->where('leave_type_id', $rule->leave_type_id)
                ->where('status', 'approved')
                ->whereYear('from_date', $year)
                ->sum('total_days');

            // Calculate pending days from unreviewed requests in this year
            $pendingDays = (float)LeaveApplication::where('employee_id', $employeeId)
                ->where('leave_type_id', $rule->leave_type_id)
                ->where('status', 'pending')
                ->whereYear('from_date', $year)
                ->sum('total_days');

            $balance = LeaveBalance::updateOrCreate(
                [
                    'employee_id' => $employeeId,
                    'leave_type_id' => $rule->leave_type_id,
                    'year' => $year,
                ],
                [
                    'allocated' => $allocated,
                    'accrued' => $accrued,
                    'used' => $usedDays,
                    'pending' => $pendingDays,
                ]
            );

            $syncedBalances->push($balance);
        }

        return $syncedBalances;
    }

    /**
     * Perform an administrative manual adjustment on an employee's leave balance.
     */
    public static function adjustBalance(int $employeeId, int $leaveTypeId, int $year, float $adjustmentAmount, string $reason, int $userId): LeaveBalance
    {
        return DB::transaction(function () use ($employeeId, $leaveTypeId, $year, $adjustmentAmount, $reason, $userId) {
            $balance = LeaveBalance::firstOrCreate(
                [
                    'employee_id' => $employeeId,
                    'leave_type_id' => $leaveTypeId,
                    'year' => $year,
                ],
                [
                    'allocated' => 0,
                    'accrued' => 0,
                    'used' => 0,
                    'pending' => 0,
                    'adjusted' => 0,
                ]
            );

            $prevBalance = $balance->remaining;
            $balance->adjusted += $adjustmentAmount;
            $balance->save();

            $newBalance = $balance->remaining;

            LeaveBalanceAdjustment::create([
                'employee_id' => $employeeId,
                'leave_type_id' => $leaveTypeId,
                'year' => $year,
                'previous_balance' => $prevBalance,
                'adjustment_amount' => $adjustmentAmount,
                'new_balance' => $newBalance,
                'reason' => $reason,
                'adjusted_by' => $userId,
            ]);

            if (function_exists('activity')) {
                activity('leave_balance')
                    ->performedOn($balance)
                    ->causedBy(auth()->user())
                    ->withProperties([
                        'employee_id' => $balance->employee->user->employee_id ?? $employeeId,
                        'adjustment' => $adjustmentAmount,
                        'reason' => $reason,
                        'new_remaining' => $newBalance,
                    ])
                    ->log("Adjusted leave balance by {$adjustmentAmount} days for employee {$balance->employee->full_name}");
            }

            return $balance;
        });
    }
}
