@extends('layouts.app')

@section('title', 'Employee Profile')
@section('page-title')
    Profile: {{ $employee->full_name }}
@endsection

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('employees.index') }}">Employees</a></li>
    <li class="breadcrumb-item active">{{ $employee->full_name }}</li>
@endsection

@section('content')
<div class="row">
    <!-- Profile Left Card -->
    <div class="col-md-4">
        <div class="card card-primary card-outline text-center py-4">
            <div class="card-body">
                <img src="{{ $employee->photo ? asset('storage/' . $employee->photo) : 'https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/img/avatar5.png' }}" class="img-circle elevation-2 mb-3" alt="Staff Photo" style="width: 120px; height: 120px; object-fit: cover;">
                <h4 class="font-weight-bold mb-1">{{ $employee->full_name }}</h4>
                <p class="text-muted mb-2">{{ $employee->designation->name ?? 'Staff' }}</p>
                <div class="mb-3">
                    <span class="badge badge-info px-3 py-1 font-weight-bold">{{ $employee->user->employee_id }}</span>
                    @php
                        $status = $employee->user->status;
                        $badge = 'success';
                        if ($status === 'inactive') $badge = 'secondary';
                        if ($status === 'suspended') $badge = 'warning';
                        if ($status === 'terminated') $badge = 'danger';
                    @endphp
                    <span class="badge badge-{{ $badge }} px-3 py-1 font-weight-bold ml-1">{{ ucfirst($status) }}</span>
                </div>
                <div class="dropdown-divider mb-3"></div>
                <div class="text-left">
                    <p class="mb-2"><strong>Department:</strong> <span class="float-right text-muted">{{ $employee->department->name ?? 'N/A' }}</span></p>
                    <p class="mb-2"><strong>Reporting to:</strong> <span class="float-right text-muted">{{ $employee->manager->full_name ?? 'None' }}</span></p>
                    <p class="mb-2"><strong>Employment Type:</strong> <span class="float-right text-muted">{{ ucfirst(str_replace('_', ' ', $employee->employment_type)) }}</span></p>
                    <p class="mb-2"><strong>Joining Date:</strong> <span class="float-right text-muted">{{ $employee->joining_date ? $employee->joining_date->format('d-M-Y') : 'N/A' }}</span></p>
                </div>
            </div>
        </div>

        <!-- Contact card -->
        <div class="card card-secondary card-outline">
            <div class="card-header">
                <h6 class="m-0 font-weight-bold text-secondary"><i class="fas fa-address-book mr-2"></i>Contact Info</h6>
            </div>
            <div class="card-body text-sm">
                <p class="mb-2"><strong>Mobile:</strong> <span class="float-right text-muted">{{ $employee->mobile }}</span></p>
                <p class="mb-2"><strong>Email:</strong> <span class="float-right text-muted">{{ $employee->user->email }}</span></p>
                <p class="mb-2"><strong>Address:</strong> <span class="d-block text-muted mt-1">{{ $employee->address }}, {{ $employee->city }}, {{ $employee->state }} - {{ $employee->pincode }}</span></p>
            </div>
        </div>
    </div>

    <!-- Profile Right Tabs -->
    <div class="col-md-8">
        <div class="card card-primary card-outline card-tabs">
            <div class="card-header p-0 pt-1">
                <ul class="nav nav-tabs" id="profile-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="details-tab" data-toggle="pill" href="#details" role="tab"><i class="fas fa-info-circle mr-1"></i> Details</a>
                    </li>
                    @can('employees.salary.view')
                        <li class="nav-item">
                            <a class="nav-link" id="salary-tab" data-toggle="pill" href="#salary" role="tab"><i class="fas fa-coins mr-1"></i> Salary History</a>
                        </li>
                    @endcan
                    <li class="nav-item">
                        <a class="nav-link" id="attendance-tab" data-toggle="pill" href="#attendance" role="tab"><i class="fas fa-calendar-check mr-1"></i> Attendance</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="leaves-tab" data-toggle="pill" href="#leaves" role="tab"><i class="fas fa-umbrella-beach mr-1"></i> Leaves</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="documents-tab" data-toggle="pill" href="#documents" role="tab"><i class="fas fa-file-invoice mr-1"></i> Documents</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="idcard-tab" data-toggle="pill" href="#idcard" role="tab"><i class="fas fa-address-card mr-1"></i> ID Card</a>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content" id="profile-tabs-content">
                    <!-- Details Tab -->
                    <div class="tab-pane fade show active" id="details" role="tabpanel">
                        <h5 class="font-weight-bold mb-3 border-bottom pb-2">Full Profile Attributes</h5>
                        <div class="row mb-3">
                            <div class="col-sm-4"><strong>Gender:</strong></div>
                            <div class="col-sm-8 text-muted">{{ ucfirst($employee->gender) }}</div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-sm-4"><strong>Date of Birth:</strong></div>
                            <div class="col-sm-8 text-muted">{{ $employee->dob ? $employee->dob->format('d-M-Y') : 'N/A' }}</div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-sm-4"><strong>Registered Account Role:</strong></div>
                            <div class="col-sm-8 text-muted">{{ $employee->user->roles->first() ? $employee->user->roles->first()->name : 'N/A' }}</div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-sm-4"><strong>Last Login IP / Time:</strong></div>
                            <div class="col-sm-8 text-muted">{{ $employee->user->last_login_at ? $employee->user->last_login_at->format('d-M-Y H:i') : 'Never Logged In' }}</div>
                        </div>
                    </div>

                    <!-- Salary Tab -->
                    @can('employees.salary.view')
                        <div class="tab-pane fade" id="salary" role="tabpanel">
                            @can('employees.salary.edit')
                                <button type="button" class="btn btn-primary btn-sm mb-4 float-right" data-toggle="modal" data-target="#salaryModal">
                                    <i class="fas fa-plus mr-1"></i> Revise Salary
                                </button>
                            @endcan
                            <h5 class="font-weight-bold mb-3 border-bottom pb-2">Salary Configurations History</h5>
                            
                            <table class="table table-bordered table-striped text-sm">
                                <thead>
                                    <tr>
                                        <th>Basic</th>
                                        <th>HRA</th>
                                        <th>Allowances</th>
                                        <th>Deductions</th>
                                        <th>Net Salary</th>
                                        <th>Effective From</th>
                                        <th>Effective To</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($employee->salaryRecords as $sal)
                                        <tr>
                                            <td>₹{{ number_format($sal->basic_salary, 2) }}</td>
                                            <td>₹{{ number_format($sal->hra, 2) }}</td>
                                            <td>₹{{ number_format($sal->transport_allowance + $sal->other_allowances, 2) }}</td>
                                            <td>₹{{ number_format($sal->deductions, 2) }}</td>
                                            <td class="font-weight-bold text-success">₹{{ number_format($sal->net_salary, 2) }}</td>
                                            <td>{{ $sal->effective_from->format('d-M-Y') }}</td>
                                            <td>{{ $sal->effective_to ? $sal->effective_to->format('d-M-Y') : 'Present' }}</td>
                                            <td>
                                                @if($sal->is_current)
                                                    <span class="badge badge-success">Current</span>
                                                @else
                                                    <span class="badge badge-secondary">Past</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endcan

                    <!-- Attendance Tab -->
                    <div class="tab-pane fade" id="attendance" role="tabpanel">
                        <h5 class="font-weight-bold mb-3 border-bottom pb-2">Recent Attendance Log</h5>
                        <table class="table table-bordered table-striped text-sm">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Check In</th>
                                    <th>Check Out</th>
                                    <th>Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($employee->attendances as $att)
                                    <tr>
                                        <td>{{ $att->date->format('d-M-Y') }}</td>
                                        <td><span class="badge badge-{{ $att->status->color }}">{{ $att->status->name }}</span></td>
                                        <td>{{ $att->check_in ? date('h:i A', strtotime($att->check_in)) : '-' }}</td>
                                        <td>{{ $att->check_out ? date('h:i A', strtotime($att->check_out)) : '-' }}</td>
                                        <td>{{ $att->remarks ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">No attendance logs logged yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Leaves Tab -->
                    <div class="tab-pane fade" id="leaves" role="tabpanel">
                        <h5 class="font-weight-bold mb-3 border-bottom pb-2">Annual Leave Balances</h5>
                        <div class="row mb-4">
                            @foreach($employee->leaveBalances as $bal)
                                <div class="col-md-4">
                                    <div class="info-box bg-light">
                                        <span class="info-box-icon bg-info text-white"><i class="fas fa-umbrella-beach"></i></span>
                                        <div class="info-box-content text-sm">
                                            <span class="info-box-text font-weight-bold">{{ $bal->leaveType->name }}</span>
                                            <span class="info-box-number">
                                                Allocated: {{ $bal->allocated }}<br>
                                                Remaining: <span class="text-success font-weight-bold">{{ $bal->allocated - $bal->used }}</span>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <h5 class="font-weight-bold mb-3 border-bottom pb-2">Leave Request History</h5>
                        <table class="table table-bordered table-striped text-sm">
                            <thead>
                                <tr>
                                    <th>Leave Type</th>
                                    <th>From</th>
                                    <th>To</th>
                                    <th>Total Days</th>
                                    <th>Status</th>
                                    <th>Reason</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($employee->leaveApplications as $appl)
                                    <tr>
                                        <td>{{ $appl->leaveType->name }}</td>
                                        <td>{{ $appl->from_date->format('d-M-Y') }}</td>
                                        <td>{{ $appl->to_date->format('d-M-Y') }}</td>
                                        <td>{{ $appl->total_days }}</td>
                                        <td>
                                            @php
                                                $lbl = 'warning';
                                                if($appl->status === 'approved') $lbl = 'success';
                                                if($appl->status === 'rejected') $lbl = 'danger';
                                            @endphp
                                            <span class="badge badge-{{ $lbl }}">{{ ucfirst($appl->status) }}</span>
                                        </td>
                                        <td>{{ $appl->reason }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">No leave requests found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Documents Tab -->
                    <div class="tab-pane fade" id="documents" role="tabpanel">
                        <button type="button" class="btn btn-primary btn-sm mb-4 float-right" data-toggle="modal" data-target="#docModal">
                            <i class="fas fa-upload mr-1"></i> Upload File
                        </button>
                        <h5 class="font-weight-bold mb-3 border-bottom pb-2">Verification & Qualification Documents</h5>
                        <table class="table table-bordered table-striped text-sm">
                            <thead>
                                <tr>
                                    <th>File Name</th>
                                    <th>Document Type</th>
                                    <th>Upload Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($employee->documents as $doc)
                                    <tr>
                                        <td>{{ $doc->original_name }}</td>
                                        <td><span class="badge badge-info">{{ $doc->document_type }}</span></td>
                                        <td>{{ $doc->created_at->format('d-M-Y') }}</td>
                                        <td>
                                            <a href="{{ asset('storage/' . $doc->file_path) }}" target="_blank" class="btn btn-xs btn-outline-primary">
                                                <i class="fas fa-download mr-1"></i> View/Download
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">No document files uploaded yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- ID Card Tab -->
                    <div class="tab-pane fade" id="idcard" role="tabpanel">
                        <h5 class="font-weight-bold mb-3 border-bottom pb-2">Employee ID Card Preview</h5>
                        <div class="d-flex justify-content-center">
                            <!-- Card Preview Block -->
                            <div class="card shadow p-4 text-center" style="width: 250px; border: 2px solid #34495e; border-radius: 12px; background: #fff;">
                                <h6 class="font-weight-bold mb-3 text-uppercase text-primary" style="letter-spacing: 1px;">
                                    {{ \App\Models\Setting::get('lab_name', 'Barak Pathology Lab') }}
                                </h6>
                                <div class="text-center mb-3">
                                    <img src="{{ $employee->photo ? asset('storage/' . $employee->photo) : 'https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/img/avatar5.png' }}" class="img-thumbnail rounded-circle" style="width: 100px; height: 100px; object-fit: cover;">
                                </div>
                                <h5 class="font-weight-bold mb-0 text-dark">{{ $employee->full_name }}</h5>
                                <p class="text-xs text-muted mb-3">{{ $employee->designation->name ?? 'Staff' }}</p>
                                
                                <div class="text-left text-xs mb-3 border-top pt-2">
                                    <p class="mb-1"><strong>ID:</strong> <span class="float-right">{{ $employee->user->employee_id }}</span></p>
                                    <p class="mb-1"><strong>Dept:</strong> <span class="float-right">{{ $employee->department->name ?? 'N/A' }}</span></p>
                                    <p class="mb-1"><strong>Joined:</strong> <span class="float-right">{{ $employee->joining_date ? $employee->joining_date->format('d-M-Y') : 'N/A' }}</span></p>
                                </div>
                                <div class="border-top pt-2 text-center">
                                    <i class="fas fa-qrcode fa-3x text-muted"></i>
                                </div>
                            </div>
                        </div>
                        <div class="text-center mt-3">
                            <a href="{{ route('employees.idcard.download', $employee->id) }}" class="btn btn-success">
                                <i class="fas fa-file-pdf mr-2"></i> Print/Download PDF ID Card
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Revise Salary -->
@can('employees.salary.edit')
<div class="modal fade" id="salaryModal" tabindex="-1" role="dialog" aria-labelledby="salaryModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form action="{{ route('employees.salary.update', $employee->id) }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="salaryModalLabel">Revise Staff Salary Configuration</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    @php
                        $current = $employee->currentSalary;
                    @endphp
                    <div class="form-group">
                        <label for="basic_salary">Basic Salary <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="basic_salary" id="basic_salary" class="form-control" value="{{ $current ? $current->basic_salary : 0 }}" required>
                    </div>
                    <div class="form-group">
                        <label for="hra">HRA Allowance <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="hra" id="hra" class="form-control" value="{{ $current ? $current->hra : 0 }}" required>
                    </div>
                    <div class="form-group">
                        <label for="transport_allowance">Transport Allowance <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="transport_allowance" id="transport_allowance" class="form-control" value="{{ $current ? $current->transport_allowance : 0 }}" required>
                    </div>
                    <div class="form-group">
                        <label for="other_allowances">Other Allowances <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="other_allowances" id="other_allowances" class="form-control" value="{{ $current ? $current->other_allowances : 0 }}" required>
                    </div>
                    <div class="form-group">
                        <label for="deductions">Deductions <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="deductions" id="deductions" class="form-control" value="{{ $current ? $current->deductions : 0 }}" required>
                    </div>
                    <div class="form-group">
                        <label for="effective_from">Effective From Date <span class="text-danger">*</span></label>
                        <input type="date" name="effective_from" id="effective_from" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="form-group">
                        <label for="remarks">Revision Reason/Remarks</label>
                        <input type="text" name="remarks" id="remarks" class="form-control" placeholder="Annual Appraisal, Promotion, etc.">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Revision</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endcan

<!-- Modal: Upload Document -->
<div class="modal fade" id="docModal" tabindex="-1" role="dialog" aria-labelledby="docModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form action="{{ route('employees.document.upload', $employee->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="docModalLabel">Upload Verification/Qualification Document</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="document_type">Document Label/Type <span class="text-danger">*</span></label>
                        <select name="document_type" id="document_type" class="form-control" required>
                            <option value="">Select Document Label</option>
                            <option value="ID Proof (Aadhar/PAN)">ID Proof (Aadhar/PAN)</option>
                            <option value="Academic Qualification Degree">Academic Qualification Degree</option>
                            <option value="Experience Certificate">Experience Certificate</option>
                            <option value="Joining Agreement / Contract">Joining Agreement / Contract</option>
                            <option value="Other Certification">Other Certification</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="file">Choose Document File <span class="text-danger">*</span></label>
                        <input type="file" name="file" id="file" class="form-control-file" required>
                        <small class="text-muted d-block mt-1">Supported: PDF, Images (Max: 5MB)</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Upload File</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
