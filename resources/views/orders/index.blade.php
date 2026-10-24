@extends('layouts.app')

@section('title', 'Test Requests')
@section('page-title', 'Test Requests Directory')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Test Requests</li>
@endsection

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <h5 class="m-0 font-weight-bold text-dark">
            <i class="fas fa-file-medical mr-2 text-primary"></i>All Registrations
        </h5>
        <div class="d-flex align-items-center ml-auto mt-2 mt-sm-0">
            @if(auth()->user()->hasRole('admin') || auth()->user()->hasPermission('orders.delete'))
                <button type="button" class="btn btn-danger btn-sm mr-2 shadow-sm font-weight-bold" id="btnBulkDelete" disabled>
                    <i class="fas fa-trash-alt mr-1"></i> Bulk Delete (<span id="bulkDeleteCount">0</span>)
                </button>
            @endif
            @can('orders.create')
                <a href="{{ route('registration.create') }}" class="btn btn-primary btn-sm shadow-sm font-weight-bold">
                    <i class="fas fa-user-plus mr-1"></i> New Registration
                </a>
            @endcan
        </div>
    </div>
    <div class="card-body">
        <table id="orders-table" class="table table-bordered table-striped table-hover w-100">
            <thead>
                <tr>
                    <th width="30" class="text-center align-middle p-2">
                        <input type="checkbox" id="selectAllOrders" class="cursor-pointer" title="Select / Deselect all on this page">
                    </th>
                    <th>Test Request ID</th>
                    <th>Patient Name</th>
                    <th>Referral Partner</th>
                    <th>Billing & Payment</th>
                    <th>Status</th>
                    <th>Registered By</th>
                    <th>Request Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<!-- Bulk / Single Delete Modal -->
<div class="modal fade" id="bulkDeleteModal" tabindex="-1" role="dialog" aria-labelledby="bulkDeleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white py-3">
                <h5 class="modal-title font-weight-bold" id="bulkDeleteModalLabel">
                    <i class="fas fa-trash-alt mr-2"></i> Delete Test Request(s)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="bulkDeleteForm" method="POST" action="{{ route('orders.bulk-delete') }}">
                @csrf
                <div class="modal-body p-4">
                    <!-- Warning Banner -->
                    <div class="alert alert-warning border-left-warning shadow-sm mb-3">
                        <div class="d-flex align-items-center mb-1">
                            <i class="fas fa-exclamation-triangle fa-lg text-warning mr-2"></i>
                            <strong class="text-dark">Permanent Deletion Warning</strong>
                        </div>
                        <p class="mb-0 text-xs text-dark">
                            You are about to permanently delete <strong id="modal_bulk_count">0</strong> selected test request(s).
                            All associated test line items, results, report records, and request billing/payment details will be permanently removed.
                            <strong>Master test catalogue (tests table) and patient identity records (name, profile, contact) will NOT be deleted.</strong>
                        </p>
                    </div>

                    <!-- Selected Orders List Preview -->
                    <div class="form-group mb-3">
                        <label class="font-weight-bold text-xs text-uppercase text-muted mb-1">Selected Requests (<span id="modal_preview_count">0</span>)</label>
                        <div id="modal_selected_list" class="border rounded p-2 bg-light text-sm d-flex flex-wrap" style="max-height: 100px; overflow-y: auto;">
                            <!-- Injected by JavaScript -->
                        </div>
                    </div>

                    <!-- Hidden Inputs Container -->
                    <div id="bulk_hidden_inputs"></div>

                    <!-- Mandatory Deletion Reason -->
                    <div class="form-group mb-3">
                        <label for="bulk_deletion_reason" class="font-weight-bold text-sm">
                            Reason for Deletion <span class="text-danger">*</span>
                        </label>
                        <select name="deletion_reason" id="bulk_deletion_reason" class="form-control text-sm" required>
                            <option value="">Select Reason ▼</option>
                            <option value="Duplicate registration">Duplicate registration</option>
                            <option value="Incorrect patient registration">Incorrect patient registration</option>
                            <option value="Test request entered by mistake">Test request entered by mistake</option>
                            <option value="Request cancelled by the patient">Request cancelled by the patient</option>
                            <option value="Other">Other</option>
                        </select>
                        <div class="invalid-feedback d-none" id="bulk_reason_error">Please select a reason for deletion.</div>
                    </div>

                    <!-- Remarks Textarea -->
                    <div class="form-group mb-0">
                        <label for="bulk_deletion_remarks" class="font-weight-bold text-sm">
                            Remarks / Explanation <span class="text-danger d-none" id="bulk_remarks_star">*</span>
                        </label>
                        <textarea name="deletion_remarks" id="bulk_deletion_remarks" rows="2" class="form-control text-sm" placeholder="Provide justification or context for this deletion..."></textarea>
                        <div class="invalid-feedback d-none" id="bulk_remarks_error">Remarks are required when "Other" is selected.</div>
                    </div>
                </div>

                <div class="modal-footer bg-light px-4 py-3 justify-content-between">
                    <button type="button" class="btn btn-secondary px-4 font-weight-bold" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-danger px-4 font-weight-bold" id="btnConfirmBulkDelete">
                        <i class="fas fa-trash-alt mr-1"></i> Confirm Delete
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Cancel Test(s) Modal -->
<div class="modal fade" id="cancelTestsModal" tabindex="-1" role="dialog" aria-labelledby="cancelTestsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white py-3">
                <h5 class="modal-title font-weight-bold" id="cancelTestsModalLabel">
                    <i class="fas fa-times-circle mr-2"></i> Cancel Test(s)
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="cancelTestsForm" method="POST" action="">
                @csrf
                <div class="modal-body p-4">
                    <!-- Order & Patient Summary -->
                    <div class="p-3 bg-light rounded border mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-xs text-uppercase font-weight-bold text-muted">Test Request:</span>
                            <span class="font-weight-bold text-dark" id="modal_order_number">—</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-xs text-uppercase font-weight-bold text-muted">Patient:</span>
                            <span class="font-weight-bold text-dark" id="modal_patient_name">—</span>
                        </div>
                    </div>

                    <!-- Tests Selection List -->
                    <div class="form-group mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="font-weight-bold text-xs text-uppercase text-muted mb-0">Select Tests to Cancel</label>
                            <div>
                                <button type="button" class="btn btn-xs btn-outline-primary mr-1" id="modalSelectAllBtn">Select All</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary" id="modalClearBtn">Clear Selection</button>
                            </div>
                        </div>

                        <div id="modal_tests_container" class="border rounded p-2" style="max-height: 220px; overflow-y: auto; background-color: #fafbfc;">
                            <div class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Loading tests...</div>
                        </div>

                        <div class="d-flex flex-column mt-2">
                            <span class="text-xs font-weight-bold text-muted" id="modal_selected_counter">Selected: 0 of 0 tests</span>
                            <span class="text-xs text-danger font-weight-bold mt-1 d-none" id="modal_all_warning">You are about to cancel all tests in this request.</span>
                            <span class="text-xs text-warning text-dark font-weight-bold mt-1 d-none" id="modal_partial_warning"></span>
                        </div>
                    </div>

                    <hr class="my-3">

                    <!-- Cancellation Reason (Mandatory) -->
                    <div class="form-group mb-3">
                        <label for="modal_cancellation_reason" class="font-weight-bold text-sm">
                            Cancellation Reason <span class="text-danger">*</span>
                        </label>
                        <select name="cancellation_reason" id="modal_cancellation_reason" class="form-control text-sm" required>
                            <option value="">Select Reason ▼</option>
                            <option value="Patient requested cancellation">Patient requested cancellation</option>
                            <option value="Duplicate registration">Duplicate registration</option>
                            <option value="Incorrect test/order">Incorrect test/order</option>
                            <option value="Sample not collected">Sample not collected</option>
                            <option value="Patient did not attend">Patient did not attend</option>
                            <option value="Payment issue">Payment issue</option>
                            <option value="Test unavailable">Test unavailable</option>
                            <option value="Registered by mistake">Registered by mistake</option>
                            <option value="Other">Other</option>
                        </select>
                        <div class="invalid-feedback d-none" id="reason_error">Please select a cancellation reason.</div>
                    </div>

                    <!-- Reason Details (Required if Other) -->
                    <div class="form-group mb-0 d-none" id="reason_details_group">
                        <label for="modal_cancellation_details" class="font-weight-bold text-sm">
                            Reason Details <span class="text-danger" id="details_req_star">*</span>
                        </label>
                        <textarea name="cancellation_details" id="modal_cancellation_details" rows="2" class="form-control text-sm" placeholder="Please specify the cancellation reason..."></textarea>
                        <div class="invalid-feedback d-none" id="details_error">Reason details are required when "Other" is selected.</div>
                    </div>
                </div>

                <div class="modal-footer bg-light px-4 py-3 justify-content-between">
                    <button type="button" class="btn btn-secondary px-4 font-weight-bold" data-dismiss="modal">
                        <i class="fas fa-arrow-left mr-1"></i> Back
                    </button>
                    <button type="submit" class="btn btn-danger px-4 font-weight-bold" id="modalConfirmBtn">
                        <i class="fas fa-times mr-1"></i> Confirm Cancellation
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
    // Current selected orders mapping: { orderId: orderNumber }
    var selectedOrders = {};

    var table = $('#orders-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('orders.index') }}",
        order: [[7, 'desc']],
        columns: [
            { 
                data: 'id', 
                name: 'checkbox', 
                orderable: false, 
                searchable: false, 
                className: 'text-center align-middle',
                render: function(data, type, row) {
                    var isChecked = selectedOrders.hasOwnProperty(data) ? 'checked' : '';
                    return '<input type="checkbox" class="order-row-checkbox cursor-pointer" value="' + data + '" data-order-number="' + row.order_number + '" ' + isChecked + '>';
                }
            },
            { data: 'order_number', name: 'order_number', className: 'font-weight-bold align-middle' },
            { data: 'patient.name', name: 'patient.name', className: 'align-middle' },
            { data: 'referral_partner.name', name: 'referralPartner.name', defaultContent: 'Direct', className: 'align-middle' },
            { 
                data: 'net_amount', 
                name: 'net_amount',
                className: 'align-middle',
                render: function(data, type, row) {
                    var total = '₹' + parseFloat(data).toFixed(2);
                    if (row.invoice) {
                        var statusBadge = 'badge-danger';
                        var statusText = 'Pending';
                        if (row.invoice.payment_status === 'paid') {
                            statusBadge = 'badge-success';
                            statusText = 'Paid';
                        } else if (row.invoice.payment_status === 'partial') {
                            statusBadge = 'badge-warning';
                            statusText = 'Partial';
                        }
                        var due = parseFloat(row.invoice.amount_due || 0);
                        var dueHtml = due > 0 
                            ? '<div class="text-xs text-danger font-weight-bold mt-1">Due: ₹' + due.toFixed(2) + '</div>'
                            : '<div class="text-xs text-success mt-1">Settled</div>';
                        return '<div class="font-weight-bold text-dark">' + total + '</div>' +
                               '<span class="badge ' + statusBadge + ' text-uppercase px-2" style="font-size: 0.65rem;">' + statusText + '</span> ' +
                               dueHtml;
                    }
                    return '<div class="font-weight-bold text-dark">' + total + '</div>';
                }
            },
            { 
                data: 'status', 
                name: 'status',
                className: 'align-middle',
                render: function(data) {
                    var badge = 'secondary';
                    if (data === 'processing') badge = 'info';
                    if (data === 'resulted') badge = 'primary';
                    if (data === 'verified') badge = 'warning';
                    if (data === 'released') badge = 'success';
                    if (data === 'cancelled') badge = 'danger';
                    return '<span class="badge badge-' + badge + '">' + data.charAt(0).toUpperCase() + data.slice(1) + '</span>';
                }
            },
            { data: 'creator.name', name: 'creator.name', className: 'align-middle' },
            { 
                data: 'created_at', 
                name: 'created_at',
                className: 'align-middle',
                render: function(data) {
                    if(!data) return '-';
                    var date = new Date(data);
                    return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
                }
            },
            { data: 'action', name: 'action', orderable: false, searchable: false, className: 'align-middle' }
        ]
    });

    function updateBulkDeleteUI() {
        var count = Object.keys(selectedOrders).length;
        $('#bulkDeleteCount').text(count);
        $('#btnBulkDelete').prop('disabled', count === 0);

        // Synchronize header checkbox with visible rows
        var visibleCheckboxes = $('#orders-table tbody input.order-row-checkbox');
        if (visibleCheckboxes.length > 0 && visibleCheckboxes.length === visibleCheckboxes.filter(':checked').length) {
            $('#selectAllOrders').prop('checked', true);
        } else {
            $('#selectAllOrders').prop('checked', false);
        }
    }

    // Header Select-All Checkbox (Current visible page only)
    $('#selectAllOrders').on('change', function() {
        var isChecked = $(this).is(':checked');
        $('#orders-table tbody input.order-row-checkbox').each(function() {
            var id = $(this).val();
            var orderNum = $(this).data('order-number');
            $(this).prop('checked', isChecked);
            if (isChecked) {
                selectedOrders[id] = orderNum;
            } else {
                delete selectedOrders[id];
            }
        });
        updateBulkDeleteUI();
    });

    // Individual Row Checkbox
    $(document).on('change', '.order-row-checkbox', function() {
        var id = $(this).val();
        var orderNum = $(this).data('order-number');
        if ($(this).is(':checked')) {
            selectedOrders[id] = orderNum;
        } else {
            delete selectedOrders[id];
        }
        updateBulkDeleteUI();
    });

    // Re-apply selection state when DataTable redraws (search, sort, pagination)
    table.on('draw', function() {
        $('#orders-table tbody input.order-row-checkbox').each(function() {
            var id = $(this).val();
            if (selectedOrders.hasOwnProperty(id)) {
                $(this).prop('checked', true);
            }
        });
        updateBulkDeleteUI();
    });

    // Open Bulk Delete Modal
    $('#btnBulkDelete').on('click', function(e) {
        e.preventDefault();
        var count = Object.keys(selectedOrders).length;
        if (count === 0) return;

        openDeleteModal(selectedOrders);
    });

    // Open Single Delete Modal from Action Column
    $(document).on('click', '.btn-delete-single-order', function(e) {
        e.preventDefault();
        var orderId = $(this).data('id');
        var orderNumber = $(this).data('order-number');

        var singleOrder = {};
        singleOrder[orderId] = orderNumber;
        openDeleteModal(singleOrder);
    });

    function openDeleteModal(ordersMap) {
        var ids = Object.keys(ordersMap);
        var count = ids.length;

        $('#modal_bulk_count').text(count);
        $('#modal_preview_count').text(count);

        // Build preview badges
        var badgesHtml = '';
        var hiddenInputsHtml = '';
        $.each(ordersMap, function(id, orderNumber) {
            badgesHtml += '<span class="badge badge-secondary m-1 py-1 px-2 font-weight-normal"><i class="fas fa-file-alt mr-1"></i>' + orderNumber + '</span>';
            hiddenInputsHtml += '<input type="hidden" name="order_ids[]" value="' + id + '">';
        });

        $('#modal_selected_list').html(badgesHtml);
        $('#bulk_hidden_inputs').html(hiddenInputsHtml);

        // Reset form controls
        $('#bulk_deletion_reason').val('');
        $('#bulk_deletion_remarks').val('');
        $('#bulk_reason_error').addClass('d-none');
        $('#bulk_remarks_error').addClass('d-none');
        $('#bulk_remarks_star').addClass('d-none');
        $('#bulk_deletion_reason').removeClass('is-invalid');
        $('#bulk_deletion_remarks').removeClass('is-invalid');
        $('#btnConfirmBulkDelete').prop('disabled', false).html('<i class="fas fa-trash-alt mr-1"></i> Confirm Delete');

        $('#bulkDeleteModal').modal('show');
    }

    // Toggle Remarks requirement on Reason change
    $('#bulk_deletion_reason').on('change', function() {
        var reason = $(this).val();
        $(this).removeClass('is-invalid');
        $('#bulk_reason_error').addClass('d-none');

        if (reason === 'Other') {
            $('#bulk_remarks_star').removeClass('d-none');
            $('#bulk_deletion_remarks').attr('required', true);
        } else {
            $('#bulk_remarks_star').addClass('d-none');
            $('#bulk_deletion_remarks').removeAttr('required');
        }
    });

    $('#bulk_deletion_remarks').on('input', function() {
        $(this).removeClass('is-invalid');
        $('#bulk_remarks_error').addClass('d-none');
    });

    // Submit Bulk Delete Form via AJAX
    $('#bulkDeleteForm').on('submit', function(e) {
        e.preventDefault();

        var reason = $('#bulk_deletion_reason').val();
        if (!reason) {
            $('#bulk_deletion_reason').addClass('is-invalid');
            $('#bulk_reason_error').removeClass('d-none');
            $('#bulk_deletion_reason').focus();
            return false;
        }

        var remarks = $.trim($('#bulk_deletion_remarks').val());
        if (reason === 'Other' && !remarks) {
            $('#bulk_deletion_remarks').addClass('is-invalid');
            $('#bulk_remarks_error').removeClass('d-none');
            $('#bulk_deletion_remarks').focus();
            return false;
        }

        var hiddenIds = $('#bulk_hidden_inputs input[name="order_ids[]"]');
        if (hiddenIds.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'No Requests Selected',
                text: 'Please select at least one test request to delete.',
            });
            return false;
        }

        $('#btnConfirmBulkDelete').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Deleting...');

        var formData = $(this).serialize();

        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                $('#bulkDeleteModal').modal('hide');

                // Clear selection
                selectedOrders = {};
                updateBulkDeleteUI();

                // Reload DataTables without changing page
                table.ajax.reload(null, false);

                Swal.fire({
                    icon: 'success',
                    title: 'Deleted Successfully',
                    text: response.message,
                    timer: 3000,
                    showConfirmButton: false
                });
            },
            error: function(xhr) {
                $('#btnConfirmBulkDelete').prop('disabled', false).html('<i class="fas fa-trash-alt mr-1"></i> Confirm Delete');

                var title = 'Deletion Blocked';
                var htmlContent = '';

                if (xhr.responseJSON) {
                    var data = xhr.responseJSON;
                    if (data.ineligible_errors && data.ineligible_errors.length > 0) {
                        htmlContent = '<p class="text-danger font-weight-bold mb-2">' + data.message + '</p>' +
                                      '<div class="text-left bg-light p-3 rounded border text-xs text-dark" style="max-height: 200px; overflow-y: auto;">' +
                                      data.ineligible_errors.join('<br>') +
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

    // ==========================================
    // Existing Single Request Cancel Modal Logic
    // ==========================================
    var currentTotalActive = 0;

    function updateCancelSelectedCounters() {
        var checkedCount = $('#modal_tests_container input.modal-test-checkbox:checked').length;
        $('#modal_selected_counter').text('Selected: ' + checkedCount + ' of ' + currentTotalActive + ' tests');

        if (checkedCount === currentTotalActive && currentTotalActive > 0) {
            $('#modal_all_warning').removeClass('d-none');
            $('#modal_partial_warning').addClass('d-none');
        } else if (checkedCount > 0) {
            $('#modal_all_warning').addClass('d-none');
            $('#modal_partial_warning').text('You are about to cancel ' + checkedCount + ' of ' + currentTotalActive + ' tests.').removeClass('d-none');
        } else {
            $('#modal_all_warning').addClass('d-none');
            $('#modal_partial_warning').addClass('d-none');
        }
    }

    // Trigger Cancel Modal
    $(document).on('click', '.btn-cancel-order', function(e) {
        e.preventDefault();
        var orderId = $(this).data('id');
        var cancelUrl = "{{ url('orders') }}/" + orderId + "/cancel";
        var infoUrl = "{{ url('orders') }}/" + orderId + "/cancellation-info";

        $('#cancelTestsForm').attr('action', cancelUrl);
        $('#modal_order_number').text('Loading...');
        $('#modal_patient_name').text('Loading...');
        $('#modal_tests_container').html('<div class="text-center py-3 text-muted"><i class="fas fa-spinner fa-spin mr-1"></i> Loading tests...</div>');
        $('#modal_cancellation_reason').val('');
        $('#modal_cancellation_details').val('');
        $('#reason_details_group').addClass('d-none');
        $('#modal_all_warning').addClass('d-none');
        $('#modal_partial_warning').addClass('d-none');
        $('#modalConfirmBtn').prop('disabled', false).html('<i class="fas fa-times mr-1"></i> Confirm Cancellation');

        $('#cancelTestsModal').modal('show');

        $.ajax({
            url: infoUrl,
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                $('#modal_order_number').text(res.order_number);
                $('#modal_patient_name').text(res.patient_name + ' (ID: ' + res.patient_id + ')');

                var html = '';
                var activeCount = 0;

                if (res.tests && res.tests.length > 0) {
                    $.each(res.tests, function(i, t) {
                        var isEnabled = t.can_cancel;
                        if (isEnabled) activeCount++;

                        var statusBadge = '';
                        if (t.is_cancelled) {
                            statusBadge = '<span class="badge badge-danger float-right">Cancelled</span>';
                        } else if (t.is_verified) {
                            statusBadge = '<span class="badge badge-success float-right">Verified</span>';
                        } else {
                            statusBadge = '<span class="text-muted float-right">₹' + parseFloat(t.price).toFixed(2) + '</span>';
                        }

                        html += '<div class="custom-control custom-checkbox py-2 px-3 mb-1 bg-white border rounded test-item-row' + (!isEnabled ? ' opacity-75' : '') + '">' +
                                    '<input type="checkbox" name="order_test_ids[]" value="' + t.id + '" class="custom-control-input modal-test-checkbox" id="modal_test_' + t.id + '"' + (!isEnabled ? ' disabled' : '') + '>' +
                                    '<label class="custom-control-label font-weight-normal text-sm w-100' + (isEnabled ? ' cursor-pointer' : ' text-muted') + '" for="modal_test_' + t.id + '">' +
                                        '<strong>' + t.test_code + '</strong> — ' + t.test_name + ' ' +
                                        statusBadge +
                                    '</label>' +
                                '</div>';
                    });
                } else {
                    html = '<div class="text-center py-3 text-muted">No tests found for this order.</div>';
                }

                currentTotalActive = activeCount;
                $('#modal_tests_container').html(html);
                updateCancelSelectedCounters();

                if (currentTotalActive === 0) {
                    $('#modalConfirmBtn').prop('disabled', true);
                    $('#modal_tests_container').append('<div class="alert alert-warning py-1 px-2 mt-2 mb-0 text-xs">All tests in this order are already cancelled or verified.</div>');
                }
            },
            error: function() {
                $('#modal_tests_container').html('<div class="text-center py-3 text-danger"><i class="fas fa-exclamation-circle mr-1"></i> Failed to load tests.</div>');
            }
        });
    });

    $(document).on('change', '.modal-test-checkbox', function() {
        updateCancelSelectedCounters();
    });

    $('#modalSelectAllBtn').click(function() {
        $('#modal_tests_container input.modal-test-checkbox:not(:disabled)').prop('checked', true);
        updateCancelSelectedCounters();
    });

    $('#modalClearBtn').click(function() {
        $('#modal_tests_container input.modal-test-checkbox').prop('checked', false);
        updateCancelSelectedCounters();
    });

    $('#modal_cancellation_reason').change(function() {
        var val = $(this).val();
        if (val === 'Other') {
            $('#reason_details_group').removeClass('d-none');
            $('#modal_cancellation_details').attr('required', true);
        } else {
            $('#reason_details_group').addClass('d-none');
            $('#modal_cancellation_details').removeAttr('required');
        }
        $('#reason_error').addClass('d-none');
    });

    // Form Submit Handler for Test Cancellation
    $('#cancelTestsForm').submit(function(e) {
        e.preventDefault();

        var checkedBoxes = $('#modal_tests_container input.modal-test-checkbox:checked');
        if (checkedBoxes.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'No Tests Selected',
                text: 'Please select at least one test to cancel.',
            });
            return false;
        }

        var reason = $('#modal_cancellation_reason').val();
        if (!reason) {
            $('#reason_error').removeClass('d-none');
            $('#modal_cancellation_reason').focus();
            return false;
        }

        if (reason === 'Other' && !$.trim($('#modal_cancellation_details').val())) {
            $('#details_error').removeClass('d-none');
            $('#modal_cancellation_details').focus();
            return false;
        }

        $('#modalConfirmBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Cancelling...');

        var formAction = $(this).attr('action');
        var formData = $(this).serialize();

        $.ajax({
            url: formAction,
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                $('#cancelTestsModal').modal('hide');
                table.ajax.reload(null, false);
                Swal.fire({
                    icon: 'success',
                    title: 'Cancelled Successfully',
                    text: response.message,
                    timer: 2500,
                    showConfirmButton: false
                });
            },
            error: function(xhr) {
                $('#modalConfirmBtn').prop('disabled', false).html('<i class="fas fa-times mr-1"></i> Confirm Cancellation');
                var msg = 'Failed to cancel test(s). Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Cancellation Failed',
                    text: msg,
                });
            }
        });
    });
});
</script>
<style>
.cursor-pointer { cursor: pointer; }
.opacity-75 { opacity: 0.65; }
.border-left-warning {
    border-left: 4px solid #f6c23e !important;
}
</style>
@endpush
