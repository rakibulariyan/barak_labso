@extends('layouts.app')

@section('title', 'Patients Directory')
@section('page-title', 'Patient Management')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Patients</li>
@endsection

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <h5 class="m-0 font-weight-bold text-dark">
            <i class="fas fa-user-injured mr-2 text-primary"></i>Patient Directory
        </h5>
        <div class="d-flex align-items-center ml-auto mt-2 mt-sm-0">
            @if(auth()->user()->hasRole('admin') || auth()->user()->hasPermission('patients.delete'))
                <button type="button" class="btn btn-danger btn-sm mr-2 shadow-sm font-weight-bold" id="btnBulkDeletePatients" disabled>
                    <i class="fas fa-trash-alt mr-1"></i> Bulk Delete (<span id="bulkDeletePatientsCount">0</span>)
                </button>
            @endif
            @can('patients.create')
                <a href="{{ route('registration.create') }}" class="btn btn-primary btn-sm shadow-sm font-weight-bold">
                    <i class="fas fa-user-plus mr-1"></i> Register Patient
                </a>
            @endcan
        </div>
    </div>
    <div class="card-body">
        <table id="patients-table" class="table table-bordered table-striped table-hover w-100">
            <thead>
                <tr>
                    <th width="30" class="text-center align-middle p-2">
                        <input type="checkbox" id="selectAllPatients" class="cursor-pointer" title="Select / Deselect all on this page">
                    </th>
                    <th>Patient ID</th>
                    <th>Full Name</th>
                    <th>Gender</th>
                    <th>Age</th>
                    <th>Mobile</th>
                    <th>City</th>
                    <th>Registration Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Bulk / Single Delete Patient Modal -->
<div class="modal fade" id="bulkDeletePatientsModal" tabindex="-1" role="dialog" aria-labelledby="bulkDeletePatientsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white py-3">
                <h5 class="modal-title font-weight-bold" id="bulkDeletePatientsModalLabel">
                    <i class="fas fa-user-times mr-2"></i> Delete Patient Record(s)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="bulkDeletePatientsForm" method="POST" action="{{ route('patients.bulk-delete') }}">
                @csrf
                <div class="modal-body p-4">
                    <!-- Warning Banner -->
                    <div class="alert alert-warning border-left-warning shadow-sm mb-3">
                        <div class="d-flex align-items-center mb-1">
                            <i class="fas fa-exclamation-triangle fa-lg text-warning mr-2"></i>
                            <strong class="text-dark">Permanent Deletion Warning</strong>
                        </div>
                        <p class="mb-0 text-xs text-dark">
                            You are about to permanently delete <strong id="modal_bulk_patients_count">0</strong> selected patient profile(s).
                            <strong>Patients with active test requests, released diagnostic reports, or financial payment records cannot be deleted under clinical data retention rules.</strong>
                        </p>
                    </div>

                    <!-- Selected Patients List Preview -->
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-xs text-uppercase text-muted mb-1">Selected Patients (<span id="modal_preview_patients_count">0</span>)</label>
                        <div id="modal_selected_patients_list" class="border rounded p-2 bg-light text-sm d-flex flex-wrap" style="max-height: 100px; overflow-y: auto;">
                            <!-- Injected by JavaScript -->
                        </div>
                    </div>

                    <!-- Hidden Inputs Container -->
                    <div id="bulk_patients_hidden_inputs"></div>

                    <!-- Mandatory Deletion Reason -->
                    <div class="form-group mb-3">
                        <label for="patient_deletion_reason" class="font-weight-bold text-sm">
                            Reason for Deletion <span class="text-danger">*</span>
                        </label>
                        <select name="deletion_reason" id="patient_deletion_reason" class="form-control text-sm" required>
                            <option value="">Select Reason ▼</option>
                            <option value="Duplicate patient registration">Duplicate patient registration</option>
                            <option value="Registered by mistake">Registered by mistake</option>
                            <option value="Incorrect patient information">Incorrect patient information</option>
                            <option value="Patient record created for testing purposes">Patient record created for testing purposes</option>
                            <option value="Other">Other</option>
                        </select>
                        <div class="invalid-feedback d-none" id="patient_reason_error">Please select a reason for deletion.</div>
                    </div>

                    <!-- Remarks Textarea -->
                    <div class="form-group mb-0">
                        <label for="patient_deletion_remarks" class="font-weight-bold text-sm">
                            Remarks / Explanation <span class="text-danger d-none" id="patient_remarks_star">*</span>
                        </label>
                        <textarea name="deletion_remarks" id="patient_deletion_remarks" rows="2" class="form-control text-sm" placeholder="Provide justification or context for this deletion..."></textarea>
                        <div class="invalid-feedback d-none" id="patient_remarks_error">Remarks are required when "Other" is selected.</div>
                    </div>
                </div>

                <div class="modal-footer bg-light px-4 py-3 justify-content-between">
                    <button type="button" class="btn btn-secondary px-4 font-weight-bold" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-danger px-4 font-weight-bold" id="btnConfirmBulkDeletePatients">
                        <i class="fas fa-trash-alt mr-1"></i> Confirm Delete
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Current selected patients mapping: { patientId: { patient_id_code, name } }
    var selectedPatients = {};

    var table = $('#patients-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('patients.index') }}",
        order: [[7, 'desc']],
        columns: [
            { 
                data: 'id', 
                name: 'checkbox', 
                orderable: false, 
                searchable: false, 
                className: 'text-center align-middle',
                render: function(data, type, row) {
                    var isChecked = selectedPatients.hasOwnProperty(data) ? 'checked' : '';
                    return '<input type="checkbox" class="patient-row-checkbox cursor-pointer" value="' + data + '" data-patient-id="' + row.patient_id + '" data-name="' + $('<div>').text(row.name).html() + '" ' + isChecked + '>';
                }
            },
            { data: 'patient_id', name: 'patient_id', className: 'font-weight-bold align-middle' },
            { data: 'name', name: 'name', className: 'align-middle' },
            { 
                data: 'gender', 
                name: 'gender',
                className: 'align-middle',
                render: function(data) {
                    return data ? data.charAt(0).toUpperCase() + data.slice(1) : '-';
                }
            },
            { data: 'age', name: 'age', className: 'align-middle' },
            { data: 'mobile', name: 'mobile', className: 'align-middle' },
            { data: 'city', name: 'city', defaultContent: '-', className: 'align-middle' },
            { 
                data: 'created_at', 
                name: 'created_at',
                className: 'align-middle',
                render: function(data) {
                    if(!data) return '-';
                    var date = new Date(data);
                    return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
                }
            },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'align-middle' }
        ]
    });

    function updateBulkDeleteUI() {
        var count = Object.keys(selectedPatients).length;
        $('#bulkDeletePatientsCount').text(count);
        $('#btnBulkDeletePatients').prop('disabled', count === 0);

        // Synchronize header checkbox with visible rows
        var visibleCheckboxes = $('#patients-table tbody input.patient-row-checkbox');
        if (visibleCheckboxes.length > 0 && visibleCheckboxes.length === visibleCheckboxes.filter(':checked').length) {
            $('#selectAllPatients').prop('checked', true);
        } else {
            $('#selectAllPatients').prop('checked', false);
        }
    }

    // Header Select-All Checkbox (Current visible page only)
    $('#selectAllPatients').on('change', function() {
        var isChecked = $(this).is(':checked');
        $('#patients-table tbody input.patient-row-checkbox').each(function() {
            var id = $(this).val();
            var patientCode = $(this).data('patient-id');
            var patientName = $(this).data('name');
            $(this).prop('checked', isChecked);
            if (isChecked) {
                selectedPatients[id] = { code: patientCode, name: patientName };
            } else {
                delete selectedPatients[id];
            }
        });
        updateBulkDeleteUI();
    });

    // Individual Row Checkbox
    $(document).on('change', '.patient-row-checkbox', function() {
        var id = $(this).val();
        var patientCode = $(this).data('patient-id');
        var patientName = $(this).data('name');
        if ($(this).is(':checked')) {
            selectedPatients[id] = { code: patientCode, name: patientName };
        } else {
            delete selectedPatients[id];
        }
        updateBulkDeleteUI();
    });

    // Re-apply selection state when DataTable redraws (search, sort, pagination)
    table.on('draw', function() {
        $('#patients-table tbody input.patient-row-checkbox').each(function() {
            var id = $(this).val();
            if (selectedPatients.hasOwnProperty(id)) {
                $(this).prop('checked', true);
            }
        });
        updateBulkDeleteUI();
    });

    // Open Bulk Delete Modal
    $('#btnBulkDeletePatients').on('click', function(e) {
        e.preventDefault();
        var count = Object.keys(selectedPatients).length;
        if (count === 0) return;

        openDeletePatientModal(selectedPatients);
    });

    // Open Single Delete Modal from Action Column
    $(document).on('click', '.btn-delete-single-patient', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        var patientCode = $(this).data('patient-id');
        var patientName = $(this).data('name');

        var singlePatient = {};
        singlePatient[id] = { code: patientCode, name: patientName };
        openDeletePatientModal(singlePatient);
    });

    function openDeletePatientModal(patientsMap) {
        var ids = Object.keys(patientsMap);
        var count = ids.length;

        $('#modal_bulk_patients_count').text(count);
        $('#modal_preview_patients_count').text(count);

        var badgesHtml = '';
        var hiddenInputsHtml = '';
        $.each(patientsMap, function(id, data) {
            badgesHtml += '<span class="badge badge-secondary m-1 py-1 px-2 font-weight-normal"><i class="fas fa-user mr-1"></i>' + data.name + ' (' + data.code + ')</span>';
            hiddenInputsHtml += '<input type="hidden" name="patient_ids[]" value="' + id + '">';
        });

        $('#modal_selected_patients_list').html(badgesHtml);
        $('#bulk_patients_hidden_inputs').html(hiddenInputsHtml);

        // Reset form controls
        $('#patient_deletion_reason').val('');
        $('#patient_deletion_remarks').val('');
        $('#patient_reason_error').addClass('d-none');
        $('#patient_remarks_error').addClass('d-none');
        $('#patient_remarks_star').addClass('d-none');
        $('#patient_deletion_reason').removeClass('is-invalid');
        $('#patient_deletion_remarks').removeClass('is-invalid');
        $('#btnConfirmBulkDeletePatients').prop('disabled', false).html('<i class="fas fa-trash-alt mr-1"></i> Confirm Delete');

        $('#bulkDeletePatientsModal').modal('show');
    }

    // Toggle Remarks requirement on Reason change
    $('#patient_deletion_reason').on('change', function() {
        var reason = $(this).val();
        $(this).removeClass('is-invalid');
        $('#patient_reason_error').addClass('d-none');

        if (reason === 'Other') {
            $('#patient_remarks_star').removeClass('d-none');
            $('#patient_deletion_remarks').attr('required', true);
        } else {
            $('#patient_remarks_star').addClass('d-none');
            $('#patient_deletion_remarks').removeAttr('required');
        }
    });

    $('#patient_deletion_remarks').on('input', function() {
        $(this).removeClass('is-invalid');
        $('#patient_remarks_error').addClass('d-none');
    });

    // Submit Bulk Delete Patients Form via AJAX
    $('#bulkDeletePatientsForm').on('submit', function(e) {
        e.preventDefault();

        var reason = $('#patient_deletion_reason').val();
        if (!reason) {
            $('#patient_deletion_reason').addClass('is-invalid');
            $('#patient_reason_error').removeClass('d-none');
            $('#patient_deletion_reason').focus();
            return false;
        }

        var remarks = $.trim($('#patient_deletion_remarks').val());
        if (reason === 'Other' && !remarks) {
            $('#patient_deletion_remarks').addClass('is-invalid');
            $('#patient_remarks_error').removeClass('d-none');
            $('#patient_deletion_remarks').focus();
            return false;
        }

        var hiddenIds = $('#bulk_patients_hidden_inputs input[name="patient_ids[]"]');
        if (hiddenIds.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'No Patients Selected',
                text: 'Please select at least one patient record to delete.',
            });
            return false;
        }

        $('#btnConfirmBulkDeletePatients').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Processing...');

        var formData = $(this).serialize();

        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                $('#bulkDeletePatientsModal').modal('hide');

                // Clear selection
                selectedPatients = {};
                updateBulkDeleteUI();

                // Reload DataTables without changing page
                table.ajax.reload(null, false);

                if (response.blocked_count > 0) {
                    var blockedListHtml = '';
                    $.each(response.blocked_details, function(i, item) {
                        blockedListHtml += '<div class="mb-1 text-danger"><strong>' + item.name + ' (' + item.patient_id + '):</strong> ' + item.error + '</div>';
                    });

                    Swal.fire({
                        icon: 'warning',
                        title: 'Partial Deletion Completed',
                        html: '<p class="text-dark mb-2">' + response.message + '</p>' +
                              '<div class="text-left bg-light p-3 rounded border text-xs" style="max-height: 200px; overflow-y: auto;">' +
                              blockedListHtml +
                              '</div>',
                        confirmButtonText: 'Understood'
                    });
                } else {
                    Swal.fire({
                        icon: 'success',
                        title: 'Deleted Successfully',
                        text: response.message,
                        timer: 3000,
                        showConfirmButton: false
                    });
                }
            },
            error: function(xhr) {
                $('#btnConfirmBulkDeletePatients').prop('disabled', false).html('<i class="fas fa-trash-alt mr-1"></i> Confirm Delete');

                var title = 'Deletion Blocked';
                var htmlContent = '';

                if (xhr.responseJSON) {
                    var data = xhr.responseJSON;
                    if (data.blocked_details && data.blocked_details.length > 0) {
                        var blockedListHtml = '';
                        $.each(data.blocked_details, function(i, item) {
                            blockedListHtml += '<div class="mb-1 text-danger"><strong>' + item.name + ' (' + item.patient_id + '):</strong> ' + item.error + '</div>';
                        });

                        htmlContent = '<p class="text-danger font-weight-bold mb-2">' + data.message + '</p>' +
                                      '<div class="text-left bg-light p-3 rounded border text-xs" style="max-height: 200px; overflow-y: auto;">' +
                                      blockedListHtml +
                                      '</div>';
                    } else if (data.message) {
                        htmlContent = '<p class="text-dark">' + data.message + '</p>';
                    }
                } else {
                    htmlContent = 'An unexpected server error occurred. No records were modified.';
                }

                Swal.fire({
                    icon: 'error',
                    title: title,
                    html: htmlContent,
                    confirmButtonText: 'Understood'
                });
            }
        });
    });
});
</script>
<style>
.cursor-pointer { cursor: pointer; }
.border-left-warning {
    border-left: 4px solid #f6c23e !important;
}
</style>
@endpush
