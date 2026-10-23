@extends('layouts.app')

@section('title', 'Test Departments')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800 font-weight-bold">Test Departments</h1>
            <p class="text-muted mb-0">Manage laboratory diagnostic disciplines (Biochemistry, Hematology, etc.).</p>
        </div>
        <div>
            @can('settings.edit')
                <button type="button" class="btn btn-primary btn-custom" data-toggle="modal" data-target="#addDeptModal">
                    <i class="fas fa-plus mr-2"></i> Add Department
                </button>
            @endcan
        </div>
    </div>

    <!-- Departments List -->
    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr class="bg-light">
                        <th style="width: 25%;">Code</th>
                        <th style="width: 40%;">Department Name</th>
                        <th style="width: 20%;">Status</th>
                        @can('settings.edit')
                            <th style="width: 15%; text-align: right;">Actions</th>
                        @endcan
                    </tr>
                </thead>
                <tbody>
                    @forelse($departments as $dept)
                        <tr>
                            <td class="font-weight-bold text-primary">{{ $dept->code }}</td>
                            <td>{{ $dept->name }}</td>
                            <td>
                                @if($dept->is_active)
                                    <span class="badge badge-pill badge-success">Active</span>
                                @else
                                    <span class="badge badge-pill badge-danger">Inactive</span>
                                @endif
                            </td>
                            @can('settings.edit')
                                <td class="text-right">
                                    <button type="button" class="btn btn-sm btn-light text-primary mr-1" 
                                            onclick="openEditModal({{ json_encode($dept) }})">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <form action="{{ route('test-departments.toggle', $dept->id) }}" method="POST" class="d-inline-block">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-light {{ $dept->is_active ? 'text-warning' : 'text-success' }}" title="{{ $dept->is_active ? 'Deactivate' : 'Activate' }}">
                                            <i class="fas fa-power-off"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route('test-departments.destroy', $dept->id) }}" method="POST" class="d-inline-block ml-1" onsubmit="return confirm('Are you sure you want to delete or deactivate department {{ addslashes($dept->name) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light text-danger" title="Delete / Deactivate Department">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">
                                <i class="fas fa-network-wired fa-3x mb-3 text-light"></i>
                                <p class="mb-0">No test departments configured.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('components.pagination', ['paginator' => $departments, 'itemName' => 'departments'])
    </div>
</div>

<!-- Modal: Add Department -->
<div class="modal fade" id="addDeptModal" tabindex="-1" role="dialog" aria-labelledby="addDeptModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('test-departments.store') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="addDeptModalLabel">Add Test Department</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="add_name" class="font-weight-bold">Department Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="add_name" class="form-control" placeholder="e.g. Clinical Serology" required>
                    </div>
                    <div class="form-group">
                        <label for="add_code" class="font-weight-bold">Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" id="add_code" class="form-control" style="text-transform: uppercase;" placeholder="e.g. SERO" required>
                        <small class="text-muted">A unique short abbreviation code.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Department</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Department -->
<div class="modal fade" id="editDeptModal" tabindex="-1" role="dialog" aria-labelledby="editDeptModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="editDeptForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="editDeptModalLabel">Edit Test Department</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_name" class="font-weight-bold">Department Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_code" class="font-weight-bold">Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" id="edit_code" class="form-control" style="text-transform: uppercase;" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_status" class="font-weight-bold">Status</label>
                        <select name="is_active" id="edit_status" class="form-control">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openEditModal(dept) {
        let action = "{{ route('test-departments.update', ':id') }}".replace(':id', dept.id);
        $('#editDeptForm').attr('action', action);
        $('#edit_name').val(dept.name);
        $('#edit_code').val(dept.code);
        $('#edit_status').val(dept.is_active ? '1' : '0');
        $('#editDeptModal').modal('show');
    }

    document.getElementById('add_code').addEventListener('input', function() {
        this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
    });

    document.getElementById('edit_code').addEventListener('input', function() {
        this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
    });
</script>
@endpush
