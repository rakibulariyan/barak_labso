@extends('layouts.app')

@section('title', 'Test Requests')
@section('page-title', 'Test Requests Directory')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Test Requests</li>
@endsection

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="m-0 font-weight-bold"><i class="fas fa-file-medical mr-2 text-primary"></i>All Registrations</h5>
        @can('orders.create')
            <a href="{{ route('registration.create') }}" class="btn btn-primary btn-sm ml-auto">
                <i class="fas fa-user-plus mr-1"></i> New Registration
            </a>
        @endcan
    </div>
    <div class="card-body">
        <table id="orders-table" class="table table-bordered table-striped table-hover w-100">
            <thead>
                <tr>
                    <th>Test Request ID</th>
                    <th>Patient Name</th>
                    <th>Referral Partner</th>
                    <th>Net Amount</th>
                    <th>Status</th>
                    <th>Registered By</th>
                    <th>Request Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
        </table>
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
    var table = $('#orders-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('orders.index') }}",
        order: [[6, 'desc']],
        columns: [
            { data: 'order_number', name: 'order_number', className: 'font-weight-bold' },
            { data: 'patient.name', name: 'patient.name' },
            { data: 'referral_partner.name', name: 'referralPartner.name', defaultContent: 'Direct' },
            { 
                data: 'net_amount', 
                name: 'net_amount',
                render: function(data) {
                    return '₹' + parseFloat(data).toFixed(2);
                }
            },
            { 
                data: 'status', 
                name: 'status',
                render: function(data) {
                    var badge = 'secondary';
                    if (data === 'processing') badge = 'info';
                    if (data === 'released') badge = 'success';
                    if (data === 'cancelled') badge = 'danger';
                    return '<span class="badge badge-' + badge + '">' + data.charAt(0).toUpperCase() + data.slice(1) + '</span>';
                }
            },
            { data: 'creator.name', name: 'creator.name' },
            { 
                data: 'created_at', 
                name: 'created_at',
                render: function(data) {
                    if(!data) return '-';
                    var date = new Date(data);
                    return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
                }
            },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ]
    });

    var currentTotalActive = 0;

    function updateSelectedCounters() {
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
                updateSelectedCounters();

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
        updateSelectedCounters();
    });

    $('#modalSelectAllBtn').click(function() {
        $('#modal_tests_container input.modal-test-checkbox:not(:disabled)').prop('checked', true);
        updateSelectedCounters();
    });

    $('#modalClearBtn').click(function() {
        $('#modal_tests_container input.modal-test-checkbox').prop('checked', false);
        updateSelectedCounters();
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

    // Form Submit Handler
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
</style>
@endpush
