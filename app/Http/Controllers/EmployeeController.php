<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Models\SalaryRecord;
use App\Models\LeaveType;
use App\Models\LeaveBalance;
use App\Models\DocumentSequence;
use App\Models\EmployeeSequence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('employees.view');
        
        if ($request->ajax()) {
            $employees = Employee::with(['user', 'department', 'designation']);
            
            return DataTables::of($employees)
                ->addColumn('employee_id', function ($row) {
                    return $row->user->employee_id;
                })
                ->addColumn('status', function ($row) {
                    $status = $row->user->status;
                    $badge = 'success';
                    if ($status === 'inactive') $badge = 'secondary';
                    if ($status === 'suspended') $badge = 'warning';
                    if ($status === 'terminated') $badge = 'danger';
                    return '<span class="badge badge-' . $badge . '">' . ucfirst($status) . '</span>';
                })
                ->addColumn('action', function ($row) {
                    $actions = '<a href="' . route('employees.show', $row->id) . '" class="btn btn-xs btn-info" title="View Profile"><i class="fas fa-eye"></i> View</a>
                                <a href="' . route('employees.edit', $row->id) . '" class="btn btn-xs btn-primary ml-1" title="Edit Employee"><i class="fas fa-edit"></i> Edit</a>';
                    if (auth()->user()->can('employees.delete') && (!$row->user || $row->user->id !== auth()->id())) {
                        $actions .= ' <button type="button" class="btn btn-xs btn-danger ml-1 btn-delete-emp" data-id="' . $row->id . '" data-name="' . e($row->full_name) . '" data-empid="' . e($row->user->employee_id ?? '') . '" title="Delete Employee"><i class="fas fa-trash-alt"></i></button>';
                    }
                    return $actions;
                })
                ->rawColumns(['status', 'action'])
                ->make(true);
        }

        return view('employees.index');
    }

    public function create()
    {
        $this->authorize('employees.create');
        
        $departments = Department::where('is_active', true)->get();
        $designations = Designation::where('is_active', true)->get();
        $roles = Role::all();
        $managers = Employee::all();
        $leavePolicies = \App\Models\LeavePolicy::where('is_active', true)->get();

        return view('employees.create', compact('departments', 'designations', 'roles', 'managers', 'leavePolicies'));
    }

    public function store(Request $request)
    {
        $this->authorize('employees.create');

        $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'gender' => 'required|in:male,female,other',
            'dob' => 'required|date',
            'mobile' => 'required|string|max:15',
            'address' => 'required|string',
            'city' => 'required|string',
            'state' => 'required|string',
            'pincode' => 'required|string|max:10',
            'joining_date' => 'required|date',
            'department_id' => 'required|exists:departments,id',
            'designation_id' => 'required|exists:designations,id',
            'role_id' => 'required|exists:roles,id',
            'reporting_manager_id' => 'nullable|exists:employees,id',
            'employment_type' => 'required|in:full_time,part_time,contract,intern',
            'basic_salary' => 'required|numeric|min:0',
            'hra' => 'required|numeric|min:0',
            'transport_allowance' => 'required|numeric|min:0',
            'other_allowances' => 'required|numeric|min:0',
            'deductions' => 'required|numeric|min:0',
            'photo' => 'nullable|image|max:2048',
            'password_mode' => 'required|in:manual,random',
            'password' => 'required_if:password_mode,manual|nullable|string|min:6|confirmed',
            'generated_password' => 'nullable|string|min:6',
        ]);

        $targetRole = Role::findOrFail($request->role_id);
        if ($targetRole->slug === 'admin' && !Auth::user()?->hasRole('admin')) {
            abort(403, 'Only administrators can assign the Administrator role.');
        }

        $isRandom = $request->password_mode === 'random';
        if ($isRandom) {
            $plainPassword = $request->filled('generated_password')
                ? $request->generated_password
                : \Illuminate\Support\Str::password(12, true, true, true, false);
        } else {
            $plainPassword = $request->password;
        }

        // Generate Employee ID (e.g. E0001, E0002) using database locking to prevent duplicates
        $employeeId = EmployeeSequence::generateNext();

        return DB::transaction(function () use ($request, $employeeId, $plainPassword, $isRandom) {
            // Create User account
            $user = User::create([
                'employee_id' => $employeeId,
                'name'        => $request->full_name,
                'email'       => $request->email,
                'password'    => Hash::make($plainPassword),
                'status'      => 'active',
            ]);

            // Assign role
            $user->roles()->attach($request->role_id);

            // Handle Photo upload
            $photoPath = null;
            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')->store('photos', 'public');
            }

            // Create Employee record
            $employee = Employee::create([
                'user_id' => $user->id,
                'department_id' => $request->department_id,
                'designation_id' => $request->designation_id,
                'reporting_manager_id' => $request->reporting_manager_id,
                'full_name' => $request->full_name,
                'photo' => $photoPath,
                'gender' => $request->gender,
                'dob' => $request->dob,
                'mobile' => $request->mobile,
                'address' => $request->address,
                'city' => $request->city,
                'state' => $request->state,
                'pincode' => $request->pincode,
                'joining_date' => $request->joining_date,
                'employment_type' => $request->employment_type,
            ]);

            // Create Salary History Record
            SalaryRecord::create([
                'employee_id' => $employee->id,
                'basic_salary' => $request->basic_salary,
                'hra' => $request->hra,
                'transport_allowance' => $request->transport_allowance,
                'other_allowances' => $request->other_allowances,
                'deductions' => $request->deductions,
                'effective_from' => $request->joining_date,
                'is_current' => true,
                'created_by' => auth()->id(),
            ]);

            // Assign Leave Policy if selected
            if ($request->filled('leave_policy_id')) {
                \App\Services\LeaveBalanceService::assignPolicyToEmployee(
                    $employee->id,
                    $request->leave_policy_id,
                    $request->joining_date,
                    auth()->id()
                );
            }

            // Audit logging (Never log plaintext passwords)
            if (function_exists('activity')) {
                activity('employee')
                    ->performedOn($employee)
                    ->causedBy(auth()->user())
                    ->withProperties([
                        'employee_id' => $employeeId,
                        'full_name' => $employee->full_name,
                        'role_id' => $request->role_id,
                    ])
                    ->log("Administrator created employee {$employee->full_name} (ID: {$employeeId})");
            }

            // Flash one-time credentials for UI display
            session()->flash('new_employee_credentials', [
                'full_name' => $employee->full_name,
                'employee_id' => $employeeId,
                'is_random' => $isRandom,
                'temporary_password' => $isRandom ? $plainPassword : null,
                'login_identifier' => $employeeId,
            ]);

            return redirect()->route('employees.show', $employee->id)->with('success', 'Employee registered successfully with ID: ' . $employeeId);
        });
    }

    public function resetPassword(Request $request, $id)
    {
        $this->authorize('employees.edit');

        $request->validate([
            'password_mode' => 'required|in:manual,random',
            'password' => 'required_if:password_mode,manual|nullable|string|min:6|confirmed',
            'generated_password' => 'nullable|string|min:6',
        ]);

        $employee = Employee::with('user')->findOrFail($id);
        $user = $employee->user;

        $targetRole = Role::findOrFail($request->role_id);
        if ($targetRole->slug === 'admin' && !Auth::user()?->hasRole('admin')) {
            abort(403, 'Only administrators can assign the Administrator role.');
        }

        $isRandom = $request->password_mode === 'random';
        if ($isRandom) {
            $plainPassword = $request->filled('generated_password')
                ? $request->generated_password
                : \Illuminate\Support\Str::password(12, true, true, true, false);
        } else {
            $plainPassword = $request->password;
        }

        $user->update([
            'password' => Hash::make($plainPassword),
        ]);

        // Audit Log (Never log plaintext password!)
        if (function_exists('activity')) {
            activity('employee')
                ->performedOn($employee)
                ->causedBy(auth()->user())
                ->withProperties([
                    'employee_id' => $user->employee_id,
                    'mode' => $request->password_mode,
                ])
                ->log("Administrator reset password for employee {$employee->full_name} (ID: {$user->employee_id})");
        }

        if ($isRandom) {
            session()->flash('password_reset_credentials', [
                'full_name' => $employee->full_name,
                'employee_id' => $user->employee_id,
                'temporary_password' => $plainPassword,
            ]);
        }

        return redirect()->route('employees.show', $employee->id)->with('success', 'Password reset successfully for employee ' . $user->employee_id);
    }

    public function show($id)
    {
        $this->authorize('employees.view');
        
        $employee = Employee::with([
            'user.roles',
            'department',
            'designation',
            'manager',
            'salaryRecords.creator',
            'attendances.status',
            'currentLeavePolicy.policy.rules.leaveType',
            'leaveBalances.leaveType',
            'leaveApplications.leaveType',
            'documents.uploader',
            'activeIdCard'
        ])->findOrFail($id);

        if ($employee->currentLeavePolicy) {
            \App\Services\LeaveBalanceService::syncEmployeeBalances($employee->id);
            $employee->load('leaveBalances.leaveType');
        }

        $activeCard = $employee->activeIdCard;
        $qrCodeDataUri = $activeCard ? \App\Services\EmployeeIdCardService::getCardQrPngDataUri($activeCard, 6, 2) : null;
        $leaveTypes = LeaveType::where('is_active', true)->get();
        $availablePolicies = \App\Models\LeavePolicy::where('is_active', true)->get();
        $labLogo = \App\Models\Setting::get('lab_logo');

        return view('employees.show', compact('employee', 'leaveTypes', 'availablePolicies', 'activeCard', 'qrCodeDataUri', 'labLogo'));
    }

    public function edit($id)
    {
        $this->authorize('employees.edit');
        
        $employee = Employee::with(['user', 'currentSalary', 'currentLeavePolicy'])->findOrFail($id);
        $departments = Department::where('is_active', true)->get();
        $designations = Designation::where('is_active', true)->get();
        $roles = Role::all();
        $managers = Employee::where('id', '!=', $employee->id)->get();
        $leavePolicies = \App\Models\LeavePolicy::where('is_active', true)->get();

        return view('employees.edit', compact('employee', 'departments', 'designations', 'roles', 'managers', 'leavePolicies'));
    }

    public function update(Request $request, $id)
    {
        $this->authorize('employees.edit');

        $employee = Employee::findOrFail($id);
        $user = $employee->user;

        $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'gender' => 'required|in:male,female,other',
            'dob' => 'required|date',
            'mobile' => 'required|string|max:15',
            'address' => 'required|string',
            'city' => 'required|string',
            'state' => 'required|string',
            'pincode' => 'required|string|max:10',
            'department_id' => 'required|exists:departments,id',
            'designation_id' => 'required|exists:designations,id',
            'role_id' => 'required|exists:roles,id',
            'reporting_manager_id' => 'nullable|exists:employees,id',
            'employment_type' => 'required|in:full_time,part_time,contract,intern',
            'status' => 'required|in:active,inactive,suspended,terminated',
            'photo' => 'nullable|image|max:2048',
        ]);

        $targetRole = Role::findOrFail($request->role_id);
        $actor = Auth::user();
        $targetIsAdmin = $user->hasRole('admin');

        if (($targetIsAdmin || $targetRole->slug === 'admin') && !$actor?->hasRole('admin')) {
            abort(403, 'Only administrators can modify Administrator accounts or assign the Administrator role.');
        }

        if ($user->id === $actor?->id && !$user->roles->contains('id', $targetRole->id)) {
            abort(403, 'You cannot modify your own role assignment.');
        }

        if ($targetIsAdmin && $user->status === 'active' && ($targetRole->slug !== 'admin' || $request->status !== 'active')) {
            $otherActiveAdmins = User::where('id', '!=', $user->id)
                ->where('status', 'active')
                ->whereHas('roles', fn($q) => $q->where('slug', 'admin'))
                ->count();
            if ($otherActiveAdmins === 0) {
                return redirect()->back()->withInput()->with('error', 'Cannot demote or deactivate the last active Administrator account.');
            }
        }

        DB::transaction(function () use ($request, $employee, $user) {
            // Update User details
            $user->update([
                'name' => $request->full_name,
                'email' => $request->email,
                'status' => $request->status,
            ]);

            // Sync role
            $user->roles()->sync($request->role_id);
            $user->flushRbacCache();

            if ($request->status !== 'active' && \Illuminate\Support\Facades\Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            // Handle Photo upload
            $photoPath = $employee->photo;
            if ($request->hasFile('photo')) {
                if ($photoPath) {
                    Storage::disk('public')->delete($photoPath);
                }
                $photoPath = $request->file('photo')->store('photos', 'public');
            }

            // Update Employee record
            $employee->update([
                'department_id' => $request->department_id,
                'designation_id' => $request->designation_id,
                'reporting_manager_id' => $request->reporting_manager_id,
                'full_name' => $request->full_name,
                'photo' => $photoPath,
                'gender' => $request->gender,
                'dob' => $request->dob,
                'mobile' => $request->mobile,
                'address' => $request->address,
                'city' => $request->city,
                'state' => $request->state,
                'pincode' => $request->pincode,
                'employment_type' => $request->employment_type,
            ]);

            // Assign/Update Leave Policy if changed
            if ($request->filled('leave_policy_id')) {
                $currentAssign = $employee->currentLeavePolicy;
                if (!$currentAssign || $currentAssign->leave_policy_id != $request->leave_policy_id) {
                    \App\Services\LeaveBalanceService::assignPolicyToEmployee(
                        $employee->id,
                        $request->leave_policy_id,
                        now()->format('Y-m-d'),
                        auth()->id()
                    );
                }
            }
        });

        return redirect()->route('employees.show', $employee->id)->with('success', 'Employee profile updated successfully.');
    }

    public function updateSalary(Request $request, $id)
    {
        $this->authorize('employees.salary.edit');

        $request->validate([
            'basic_salary' => 'required|numeric|min:0',
            'hra' => 'required|numeric|min:0',
            'transport_allowance' => 'required|numeric|min:0',
            'other_allowances' => 'required|numeric|min:0',
            'deductions' => 'required|numeric|min:0',
            'effective_from' => 'required|date',
            'remarks' => 'nullable|string|max:255',
        ]);

        $employee = Employee::findOrFail($id);

        DB::transaction(function () use ($request, $employee) {
            // Set all existing salary records for this employee as not current
            SalaryRecord::where('employee_id', $employee->id)
                ->update([
                    'is_current' => false,
                    'effective_to' => date('Y-m-d', strtotime($request->effective_from . ' -1 day'))
                ]);

            // Create new salary record
            SalaryRecord::create([
                'employee_id' => $employee->id,
                'basic_salary' => $request->basic_salary,
                'hra' => $request->hra,
                'transport_allowance' => $request->transport_allowance,
                'other_allowances' => $request->other_allowances,
                'deductions' => $request->deductions,
                'effective_from' => $request->effective_from,
                'is_current' => true,
                'remarks' => $request->remarks,
                'created_by' => auth()->id(),
            ]);
        });

        return redirect()->route('employees.show', $employee->id)->with('success', 'Salary revised successfully.');
    }

    public function uploadDocument(Request $request, $id)
    {
        $this->authorize('employees.edit');

        $request->validate([
            'document_type' => 'required|string|max:100',
            'file' => 'required|file|max:5120', // 5MB max
        ]);

        $employee = Employee::findOrFail($id);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filePath = $file->store('employee_docs/' . $employee->id, 'public');

            \App\Models\EmployeeDocument::create([
                'employee_id' => $employee->id,
                'document_type' => $request->document_type,
                'file_path' => $filePath,
                'original_name' => $file->getClientOriginalName(),
                'uploaded_by' => auth()->id(),
            ]);

            return redirect()->route('employees.show', $employee->id)->with('success', 'Document uploaded successfully.');
        }

        return redirect()->route('employees.show', $employee->id)->with('error', 'Failed to upload document.');
    }

    public function generateIdCard($id)
    {
        $this->authorize('employees.view');

        $employee = Employee::with(['user', 'department', 'designation'])->findOrFail($id);
        
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.idcard', compact('employee'))
            ->setPaper([0, 0, 240, 380], 'portrait');
            
        return $pdf->download($employee->user->employee_id . '_idcard.pdf');
    }

    public function updateStatus(Request $request, $id)
    {
        $this->authorize('employees.edit');

        $request->validate([
            'status' => 'required|in:active,inactive,suspended,terminated',
        ]);

        $employee = Employee::with('user')->findOrFail($id);
        $user = $employee->user;
        $oldStatus = $user->status;
        $newStatus = $request->status;

        if ($user->hasRole('admin') && !Auth::user()?->hasRole('admin')) {
            abort(403, 'Only administrators can change the status of an Administrator account.');
        }

        if ($user->hasRole('admin') && $oldStatus === 'active' && $newStatus !== 'active') {
            $otherActiveAdmins = User::where('id', '!=', $user->id)
                ->where('status', 'active')
                ->whereHas('roles', fn($q) => $q->where('slug', 'admin'))
                ->count();
            if ($otherActiveAdmins === 0) {
                return redirect()->route('employees.show', $employee->id)->with('error', 'Cannot deactivate the last active Administrator account.');
            }
        }

        $user->update(['status' => $newStatus]);
        if ($newStatus !== 'active' && \Illuminate\Support\Facades\Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        if (function_exists('activity')) {
            activity('employee')
                ->performedOn($employee)
                ->causedBy(auth()->user())
                ->withProperties([
                    'employee_id' => $user->employee_id,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                ])
                ->log("Administrator changed status for employee {$employee->full_name} ({$user->employee_id}) from '{$oldStatus}' to '{$newStatus}'");
        }

        return redirect()->route('employees.show', $employee->id)->with('success', "Employee status updated to " . ucfirst($newStatus) . " successfully.");
    }

    public function destroy($id)
    {
        $this->authorize('employees.delete');

        $employee = Employee::with('user')->findOrFail($id);
        $user = $employee->user;

        if ($user && $user->id === Auth::id()) {
            return redirect()->route('employees.index')->with('error', 'You cannot delete your own employee or user account.');
        }

        if ($user && $user->hasRole('admin')) {
            if (!Auth::user()?->hasRole('admin')) {
                abort(403, 'Only administrators can delete an Administrator account.');
            }
            if ($user->status === 'active') {
                $otherActiveAdmins = User::where('id', '!=', $user->id)
                    ->where('status', 'active')
                    ->whereHas('roles', fn($q) => $q->where('slug', 'admin'))
                    ->count();
                if ($otherActiveAdmins === 0) {
                    return redirect()->route('employees.index')->with('error', 'Cannot delete the last active Administrator account.');
                }
            }
        }

        if ($user) {
            $user->update(['status' => 'inactive']);
            if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        }
        $employee->delete(); // Soft delete

        if (function_exists('activity')) {
            activity('employee')
                ->performedOn($employee)
                ->causedBy(auth()->user())
                ->withProperties(['employee_id' => $user->employee_id ?? $employee->id])
                ->log("Administrator deleted employee {$employee->full_name}");
        }

        return redirect()->route('employees.index')->with('success', 'Employee deleted successfully.');
    }
}
