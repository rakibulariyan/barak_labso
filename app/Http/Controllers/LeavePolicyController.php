<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\LeaveBalance;
use App\Models\LeavePolicy;
use App\Models\LeavePolicyRule;
use App\Models\LeaveType;
use App\Services\LeaveBalanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LeavePolicyController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('employees.leave.approve');

        $year = $request->input('year');
        $status = $request->input('status');
        $search = $request->input('search');

        $query = LeavePolicy::with(['rules.leaveType', 'currentEmployees.employee.user', 'creator']);

        if ($year) {
            $query->where('leave_year', $year);
        }

        if ($status !== null && $status !== '') {
            $query->where('is_active', $status == '1');
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $policies = $query->orderByDesc('leave_year')->orderBy('name')->get();
        $availableYears = LeavePolicy::distinct()->pluck('leave_year')->sortDesc();

        return view('employees.leave_policies.index', compact('policies', 'year', 'status', 'search', 'availableYears'));
    }

    public function create()
    {
        $this->authorize('employees.leave.approve');

        $leaveTypes = LeaveType::where('is_active', true)->get();
        return view('employees.leave_policies.create', compact('leaveTypes'));
    }

    public function store(Request $request)
    {
        $this->authorize('employees.leave.approve');

        $request->validate([
            'name' => 'required|string|max:255',
            'leave_year' => 'required|integer|min:2020|max:2050',
            'description' => 'nullable|string|max:1000',
            'is_pro_rata' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'rules' => 'required|array',
            'rules.*.annual_entitlement' => 'required|numeric|min:0|max:365',
            'rules.*.accrual_method' => 'required|in:annual,monthly,manual',
            'rules.*.carry_forward' => 'nullable|boolean',
            'rules.*.max_carry_forward' => 'nullable|numeric|min:0|max:365',
        ]);

        DB::transaction(function () use ($request) {
            $policy = LeavePolicy::create([
                'name' => $request->name,
                'leave_year' => $request->leave_year,
                'description' => $request->description,
                'is_pro_rata' => $request->has('is_pro_rata'),
                'is_active' => $request->has('is_active'),
                'created_by' => Auth::id(),
            ]);

            foreach ($request->rules as $leaveTypeId => $ruleData) {
                LeavePolicyRule::create([
                    'leave_policy_id' => $policy->id,
                    'leave_type_id' => $leaveTypeId,
                    'annual_entitlement' => $ruleData['annual_entitlement'] ?? 0,
                    'accrual_method' => $ruleData['accrual_method'] ?? 'annual',
                    'carry_forward' => isset($ruleData['carry_forward']),
                    'max_carry_forward' => $ruleData['max_carry_forward'] ?? 0,
                    'allow_half_day' => isset($ruleData['allow_half_day']),
                    'requires_approval' => isset($ruleData['requires_approval']),
                ]);
            }

            if (function_exists('activity')) {
                activity('leave_policy')
                    ->performedOn($policy)
                    ->causedBy(Auth::user())
                    ->log("Created leave policy '{$policy->name}' for year {$policy->leave_year}");
            }
        });

        return redirect()->route('leave-policies.index')->with('success', 'Leave Policy created successfully.');
    }

    public function show($id)
    {
        $this->authorize('employees.leave.approve');

        $policy = LeavePolicy::with([
            'rules.leaveType',
            'currentEmployees.employee.user',
            'currentEmployees.employee.department',
            'currentEmployees.employee.designation',
            'creator'
        ])->findOrFail($id);

        return view('employees.leave_policies.show', compact('policy'));
    }

    public function edit($id)
    {
        $this->authorize('employees.leave.approve');

        $policy = LeavePolicy::with('rules')->findOrFail($id);
        $leaveTypes = LeaveType::where('is_active', true)->get();

        return view('employees.leave_policies.edit', compact('policy', 'leaveTypes'));
    }

    public function update(Request $request, $id)
    {
        $this->authorize('employees.leave.approve');

        $policy = LeavePolicy::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'leave_year' => 'required|integer|min:2020|max:2050',
            'description' => 'nullable|string|max:1000',
            'rules' => 'required|array',
            'rules.*.annual_entitlement' => 'required|numeric|min:0|max:365',
            'rules.*.accrual_method' => 'required|in:annual,monthly,manual',
        ]);

        DB::transaction(function () use ($request, $policy) {
            $policy->update([
                'name' => $request->name,
                'leave_year' => $request->leave_year,
                'description' => $request->description,
                'is_pro_rata' => $request->has('is_pro_rata'),
                'is_active' => $request->has('is_active'),
            ]);

            foreach ($request->rules as $leaveTypeId => $ruleData) {
                LeavePolicyRule::updateOrCreate(
                    [
                        'leave_policy_id' => $policy->id,
                        'leave_type_id' => $leaveTypeId,
                    ],
                    [
                        'annual_entitlement' => $ruleData['annual_entitlement'] ?? 0,
                        'accrual_method' => $ruleData['accrual_method'] ?? 'annual',
                        'carry_forward' => isset($ruleData['carry_forward']),
                        'max_carry_forward' => $ruleData['max_carry_forward'] ?? 0,
                        'allow_half_day' => isset($ruleData['allow_half_day']),
                        'requires_approval' => isset($ruleData['requires_approval']),
                    ]
                );
            }

            // Sync balances for all active assigned employees
            $assignments = $policy->currentEmployees()->get();
            foreach ($assignments as $assign) {
                LeaveBalanceService::syncEmployeeBalances($assign->employee_id, $policy->leave_year);
            }

            if (function_exists('activity')) {
                activity('leave_policy')
                    ->performedOn($policy)
                    ->causedBy(Auth::user())
                    ->log("Updated leave policy '{$policy->name}' and re-synced employee balances");
            }
        });

        return redirect()->route('leave-policies.show', $policy->id)->with('success', 'Leave Policy updated and balances synchronized.');
    }

    public function toggle($id)
    {
        $this->authorize('employees.leave.approve');

        $policy = LeavePolicy::findOrFail($id);
        $policy->update(['is_active' => !$policy->is_active]);

        $statusText = $policy->is_active ? 'activated' : 'deactivated';
        return redirect()->route('leave-policies.index')->with('success', "Leave Policy '{$policy->name}' {$statusText}.");
    }

    public function assign(Request $request, $employeeId)
    {
        $this->authorize('employees.leave.approve');

        $request->validate([
            'leave_policy_id' => 'required|exists:leave_policies,id',
            'effective_from' => 'required|date',
        ]);

        LeaveBalanceService::assignPolicyToEmployee(
            $employeeId,
            $request->leave_policy_id,
            $request->effective_from,
            Auth::id()
        );

        return redirect()->back()->with('success', 'Leave Policy successfully assigned and leave balances calculated.');
    }

    public function adjustBalance(Request $request, $employeeId)
    {
        $this->authorize('employees.leave.approve');

        $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'year' => 'required|integer',
            'adjustment_amount' => 'required|numeric|not_in:0',
            'reason' => 'required|string|min:5|max:500',
        ]);

        LeaveBalanceService::adjustBalance(
            $employeeId,
            $request->leave_type_id,
            $request->year,
            (float)$request->adjustment_amount,
            $request->reason,
            Auth::id()
        );

        return redirect()->back()->with('success', 'Leave balance adjusted successfully.');
    }

    public function destroy(Request $request, $id)
    {
        $this->authorize('employees.leave.approve');

        $policy = LeavePolicy::withCount('currentEmployees')->findOrFail($id);

        if ($policy->current_employees_count > 0) {
            $msg = "Cannot delete leave policy '{$policy->name}' because it is currently assigned to {$policy->current_employees_count} active employee(s). Please unassign employees or deactivate the policy instead.";
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }
            return redirect()->route('leave-policies.index')->with('error', $msg);
        }

        $policyName = $policy->name;
        $policyYear = $policy->leave_year;

        DB::transaction(function () use ($policy) {
            $policy->rules()->delete();
            $policy->delete();
        });

        if (function_exists('activity')) {
            activity('leave_policy')
                ->causedBy(Auth::user())
                ->withProperties(['name' => $policyName, 'year' => $policyYear])
                ->log("Administrator deleted unassigned leave policy '{$policyName}' ({$policyYear})");
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => "Leave policy '{$policyName}' deleted successfully."]);
        }

        return redirect()->route('leave-policies.index')->with('success', "Leave policy '{$policyName}' deleted successfully.");
    }
}
