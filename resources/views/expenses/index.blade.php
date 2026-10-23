@extends('layouts.app')

@section('title', 'Expenses Directory')
@section('page-title', 'Administrative Cost Tracking')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Expenses</li>
@endsection

@section('content')
<div class="card card-primary card-outline shadow-sm border-0">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <div class="d-flex align-items-center">
            <h5 class="m-0 font-weight-bold text-dark"><i class="fas fa-receipt mr-2 text-primary"></i>All Recorded Expenses</h5>
            @can('expenses.delete')
                <button type="button" id="btnBulkDeleteExpenses" class="btn btn-danger btn-sm ml-3 font-weight-bold shadow-sm" disabled>
                    <i class="fas fa-trash-alt mr-1"></i> Bulk Delete
                    <span id="selectedExpensesBadge" class="badge badge-light ml-1 text-danger font-weight-bold">0</span>
                </button>
            @endcan
        </div>
        @can('expenses.create')
            <a href="{{ route('expenses.create') }}" class="btn btn-primary btn-sm ml-auto font-weight-bold shadow-sm">
                <i class="fas fa-plus mr-1"></i> Log Expense
            </a>
        @endcan
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover mb-0 text-sm align-middle" id="expenses-table">
                <thead class="bg-light">
                    <tr>
                        @can('expenses.delete')
                            <th style="width: 40px;" class="text-center">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="selectAllExpenses">
                                    <label class="custom-control-label" for="selectAllExpenses"></label>
                                </div>
                            </th>
                        @endcan
                        <th>Expense Number</th>
                        <th>Category</th>
                        <th>Amount (₹)</th>
                        <th>Expense Date</th>
                        <th>Payee</th>
                        <th>Payment Mode</th>
                        <th>Ref Number</th>
                        <th>Attachment</th>
                        <th>Created By</th>
                        <th class="text-center" style="width: 120px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $exp)
                        <tr id="expense-row-{{ $exp->id }}">
                            @can('expenses.delete')
                                <td class="text-center">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input expense-checkbox" 
                                            id="expense_check_{{ $exp->id }}" 
                                            value="{{ $exp->id }}"
                                            data-number="{{ $exp->expense_number }}"
                                            data-amount="{{ number_format($exp->amount, 2) }}"
                                            data-payee="{{ $exp->payee }}">
                                        <label class="custom-control-label" for="expense_check_{{ $exp->id }}"></label>
                                    </div>
                                </td>
                            @endcan
                            <td class="font-weight-bold text-primary">{{ $exp->expense_number }}</td>
                            <td><span class="badge badge-light border">{{ $exp->category->name ?? 'Uncategorized' }}</span></td>
                            <td class="font-weight-bold text-danger">₹{{ number_format($exp->amount, 2) }}</td>
                            <td>{{ $exp->expense_date ? $exp->expense_date->format('d-M-Y') : '—' }}</td>
                            <td class="font-weight-bold">{{ $exp->payee }}</td>
                            <td><span class="badge badge-light border">{{ strtoupper($exp->payment_method) }}</span></td>
                            <td>{{ $exp->reference_number ?? '-' }}</td>
                            <td>
                                @if($exp->attachment)
                                    <a href="{{ asset('storage/' . $exp->attachment) }}" target="_blank" class="btn btn-xs btn-outline-secondary">
                                        <i class="fas fa-download mr-1"></i> View file
                                    </a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $exp->creator->name ?? 'System' }}</td>
                            <td class="text-center text-nowrap">
                                <div class="btn-group btn-group-sm">
                                    @can('expenses.edit')
                                        <a href="{{ route('expenses.edit', $exp->id) }}" class="btn btn-outline-primary btn-xs px-2 shadow-none" title="Edit Expense" data-toggle="tooltip">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    @endcan
                                    @can('expenses.delete')
                                        <button type="button" class="btn btn-outline-danger btn-xs px-2 shadow-none ml-1 btn-delete-single-expense" 
                                            data-id="{{ $exp->id }}" 
                                            data-number="{{ $exp->expense_number }}"
                                            data-amount="{{ number_format($exp->amount, 2) }}"
                                            data-payee="{{ $exp->payee }}"
                                            title="Delete Expense" data-toggle="tooltip">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->hasPermission('expenses.delete') ? 11 : 10 }}" class="text-center text-muted py-5">
                                <i class="fas fa-receipt fa-3x mb-3 text-muted opacity-5"></i>
                                <p class="mb-0 font-weight-bold">No expenses logged.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @include('components.pagination', ['paginator' => $expenses, 'itemName' => 'expenses'])
</div>

<!-- Modal: Bulk / Single Delete Expenses Confirmation -->
@can('expenses.delete')
<div class="modal fade" id="bulkDeleteExpensesModal" tabindex="-1" role="dialog" aria-labelledby="bulkDeleteExpensesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form id="bulkDeleteExpensesForm" method="POST" action="{{ route('expenses.bulk-delete') }}">
            @csrf
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-danger text-white py-3">
                    <h5 class="modal-title font-weight-bold" id="bulkDeleteExpensesModalLabel">
                        <i class="fas fa-exclamation-triangle mr-2"></i> Delete Expense Records
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-sm text-dark mb-3">
                        You are about to delete <strong class="text-danger"><span id="modal_bulk_expenses_count">0</span></strong> expense record(s). This action will remove the financial entry, cleanup attached receipts, and record an audit log.
                    </p>

                    <!-- Selected Expense Badges Preview -->
                    <div class="mb-3">
                        <label class="font-weight-bold text-xs text-uppercase text-muted d-block mb-1">
                            Selected Records (<span id="modal_preview_expenses_count">0</span>):
                        </label>
                        <div id="modal_selected_expenses_list" class="p-2 bg-light rounded border" style="max-height: 120px; overflow-y: auto;">
                            <!-- Dynamically populated badges -->
                        </div>
                    </div>

                    <!-- Hidden container for IDs -->
                    <div id="bulk_expenses_hidden_inputs"></div>

                    <!-- Mandatory Deletion Reason -->
                    <div class="form-group mb-3">
                        <label for="expense_deletion_reason" class="font-weight-bold text-sm">
                            Reason for Deletion <span class="text-danger">*</span>
                        </label>
                        <select name="deletion_reason" id="expense_deletion_reason" class="form-control form-control-sm" required>
                            <option value="">-- Select a reason --</option>
                            <option value="Duplicate expense entry">Duplicate expense entry</option>
                            <option value="Incorrect payee or amount entered">Incorrect payee or amount entered</option>
                            <option value="Test / dummy record">Test / dummy record</option>
                            <option value="Cancelled transaction">Cancelled transaction</option>
                            <option value="Other">Other (specify remarks below)</option>
                        </select>
                        <div class="invalid-feedback d-none" id="expense_reason_error">Please select a reason for deletion.</div>
                    </div>

                    <!-- Optional / Mandatory Remarks -->
                    <div class="form-group mb-0">
                        <label for="expense_deletion_remarks" class="font-weight-bold text-sm">
                            Additional Remarks <span id="expense_remarks_star" class="text-danger d-none">*</span>
                        </label>
                        <textarea name="deletion_remarks" id="expense_deletion_remarks" class="form-control form-control-sm" rows="2" placeholder="Provide extra justification or context (mandatory if reason is 'Other')..."></textarea>
                        <div class="invalid-feedback d-none" id="expense_remarks_error">Remarks are required when selecting "Other" as reason.</div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 justify-content-between">
                    <button type="button" class="btn btn-secondary btn-sm px-3 font-weight-bold" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </button>
                    <button type="submit" id="btnConfirmBulkDeleteExpenses" class="btn btn-danger btn-sm px-4 font-weight-bold">
                        <i class="fas fa-trash-alt mr-1"></i> Confirm Delete
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endcan

@endsection

@push('scripts')
<script>
$(document).ready(function() {
    var selectedExpenses = {};

    function updateBulkDeleteUI() {
        var count = Object.keys(selectedExpenses).length;
        $('#selectedExpensesBadge').text(count);
        if (count > 0) {
            $('#btnBulkDeleteExpenses').prop('disabled', false).removeClass('btn-secondary').addClass('btn-danger');
        } else {
            $('#btnBulkDeleteExpenses').prop('disabled', true).removeClass('btn-danger').addClass('btn-secondary');
        }

        var totalOnPage = $('.expense-checkbox').length;
        var checkedOnPage = $('.expense-checkbox:checked').length;
        $('#selectAllExpenses').prop('checked', totalOnPage > 0 && totalOnPage === checkedOnPage);
    }

    // Select all on current page
    $('#selectAllExpenses').on('change', function() {
        var isChecked = $(this).is(':checked');
        $('.expense-checkbox').each(function() {
            var id = $(this).val();
            var number = $(this).data('number');
            var payee = $(this).data('payee');
            var amount = $(this).data('amount');

            $(this).prop('checked', isChecked);
            if (isChecked) {
                selectedExpenses[id] = { number: number, payee: payee, amount: amount };
            } else {
                delete selectedExpenses[id];
            }
        });
        updateBulkDeleteUI();
    });

    // Individual checkbox click
    $(document).on('change', '.expense-checkbox', function() {
        var id = $(this).val();
        var number = $(this).data('number');
        var payee = $(this).data('payee');
        var amount = $(this).data('amount');

        if ($(this).is(':checked')) {
            selectedExpenses[id] = { number: number, payee: payee, amount: amount };
        } else {
            delete selectedExpenses[id];
        }
        updateBulkDeleteUI();
    });

    function openDeleteExpenseModal(expensesMap) {
        var ids = Object.keys(expensesMap);
        var count = ids.length;

        $('#modal_bulk_expenses_count').text(count);
        $('#modal_preview_expenses_count').text(count);

        var badgesHtml = '';
        var hiddenInputsHtml = '';
        $.each(expensesMap, function(id, data) {
            badgesHtml += '<span class="badge badge-secondary m-1 py-1 px-2 font-weight-normal"><i class="fas fa-receipt mr-1"></i>' + data.number + ' - ₹' + data.amount + ' (' + data.payee + ')</span>';
            hiddenInputsHtml += '<input type="hidden" name="expense_ids[]" value="' + id + '">';
        });

        $('#modal_selected_expenses_list').html(badgesHtml);
        $('#bulk_expenses_hidden_inputs').html(hiddenInputsHtml);

        // Reset inputs
        $('#expense_deletion_reason').val('');
        $('#expense_deletion_remarks').val('');
        $('#expense_reason_error').addClass('d-none');
        $('#expense_remarks_error').addClass('d-none');
        $('#expense_remarks_star').addClass('d-none');
        $('#expense_deletion_reason').removeClass('is-invalid');
        $('#expense_deletion_remarks').removeClass('is-invalid');
        $('#btnConfirmBulkDeleteExpenses').prop('disabled', false).html('<i class="fas fa-trash-alt mr-1"></i> Confirm Delete');

        $('#bulkDeleteExpensesModal').modal('show');
    }

    // Open Bulk Delete Modal
    $('#btnBulkDeleteExpenses').on('click', function(e) {
        e.preventDefault();
        var count = Object.keys(selectedExpenses).length;
        if (count === 0) return;
        openDeleteExpenseModal(selectedExpenses);
    });

    // Open Single Delete Modal
    $(document).on('click', '.btn-delete-single-expense', function(e) {
        e.preventDefault();
        var id = $(this).data('id');
        var number = $(this).data('number');
        var payee = $(this).data('payee');
        var amount = $(this).data('amount');

        var single = {};
        single[id] = { number: number, payee: payee, amount: amount };
        openDeleteExpenseModal(single);
    });

    // Toggle remarks required
    $('#expense_deletion_reason').on('change', function() {
        var reason = $(this).val();
        $(this).removeClass('is-invalid');
        $('#expense_reason_error').addClass('d-none');

        if (reason === 'Other') {
            $('#expense_remarks_star').removeClass('d-none');
            $('#expense_deletion_remarks').attr('required', true);
        } else {
            $('#expense_remarks_star').addClass('d-none');
            $('#expense_deletion_remarks').removeAttr('required');
        }
    });

    $('#expense_deletion_remarks').on('input', function() {
        $(this).removeClass('is-invalid');
        $('#expense_remarks_error').addClass('d-none');
    });

    // Submit Delete Form via AJAX
    $('#bulkDeleteExpensesForm').on('submit', function(e) {
        e.preventDefault();

        var reason = $('#expense_deletion_reason').val();
        if (!reason) {
            $('#expense_deletion_reason').addClass('is-invalid');
            $('#expense_reason_error').removeClass('d-none');
            $('#expense_deletion_reason').focus();
            return false;
        }

        var remarks = $.trim($('#expense_deletion_remarks').val());
        if (reason === 'Other' && !remarks) {
            $('#expense_deletion_remarks').addClass('is-invalid');
            $('#expense_remarks_error').removeClass('d-none');
            $('#expense_deletion_remarks').focus();
            return false;
        }

        var ids = [];
        $('#bulk_expenses_hidden_inputs input[name="expense_ids[]"]').each(function() {
            ids.push($(this).val());
        });

        if (ids.length === 0) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'warning', title: 'No Selection', text: 'Please select at least one expense record to delete.' });
            } else {
                alert('Please select at least one expense record to delete.');
            }
            return false;
        }

        $('#btnConfirmBulkDeleteExpenses').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Deleting...');

        $.ajax({
            url: "{{ route('expenses.bulk-delete') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                expense_ids: ids,
                deletion_reason: reason,
                deletion_remarks: remarks
            },
            success: function(res) {
                $('#bulkDeleteExpensesModal').modal('hide');
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Deleted Successfully',
                        text: res.message || 'Selected expenses have been deleted.',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(function() {
                        window.location.reload();
                    });
                } else {
                    window.location.reload();
                }
            },
            error: function(xhr) {
                $('#btnConfirmBulkDeleteExpenses').prop('disabled', false).html('<i class="fas fa-trash-alt mr-1"></i> Confirm Delete');
                var errMsg = 'Unable to delete selected expenses.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errMsg = xhr.responseJSON.message;
                }
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Deletion Failed', text: errMsg });
                } else {
                    alert(errMsg);
                }
            }
        });
    });
});
</script>
@endpush
