@extends('layouts.app')

@section('title', 'Edit Expense - ' . $expense->expense_number)
@section('page-title', 'Edit Administrative Cost')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('expenses.index') }}">Expenses</a></li>
    <li class="breadcrumb-item active">Edit Expense</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12 mb-4">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h5 class="m-0 font-weight-bold text-dark">
                    <i class="fas fa-edit mr-2 text-primary"></i>Edit Expense: {{ $expense->expense_number }}
                </h5>
                <span class="badge badge-light border px-3 py-1 font-weight-bold">
                    Logged by {{ $expense->creator->name ?? 'System' }}
                </span>
            </div>
            
            <form action="{{ route('expenses.update', $expense->id) }}" method="POST" enctype="multipart/form-data" id="expenseEditForm">
                @csrf
                @method('PUT')
                
                <div class="card-body p-4">
                    <!-- Row 1: Category & Amount -->
                    <div class="row">
                        <div class="col-lg-6 mb-3">
                            <div class="form-group mb-0">
                                <label for="expense_category_id" class="font-weight-bold small text-uppercase text-muted">
                                    Expense Category <span class="text-danger">*</span>
                                </label>
                                <select name="expense_category_id" id="expense_category_id" class="form-control @error('expense_category_id') is-invalid @enderror" required>
                                    <option value="">Select Category</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" {{ old('expense_category_id', $expense->expense_category_id) == $cat->id ? 'selected' : '' }}>
                                            {{ $cat->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('expense_category_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-lg-6 mb-3">
                            <div class="form-group mb-0">
                                <label for="amount" class="font-weight-bold small text-uppercase text-muted">
                                    Amount (₹) <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-light font-weight-bold">₹</span>
                                    </div>
                                    <input type="number" step="0.01" min="0.01" name="amount" id="amount" class="form-control @error('amount') is-invalid @enderror" placeholder="0.00" value="{{ old('amount', $expense->amount) }}" required>
                                    @error('amount')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Row 2: Payee & Date -->
                    <div class="row">
                        <div class="col-lg-6 mb-3">
                            <div class="form-group mb-0">
                                <label for="payee" class="font-weight-bold small text-uppercase text-muted">
                                    Payee / Recipient <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="payee" id="payee" class="form-control @error('payee') is-invalid @enderror" placeholder="Vendor Name, Staff Name, Entity" value="{{ old('payee', $expense->payee) }}" required>
                                @error('payee')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-lg-6 mb-3">
                            <div class="form-group mb-0">
                                <label for="expense_date" class="font-weight-bold small text-uppercase text-muted">
                                    Expense Date <span class="text-danger">*</span>
                                </label>
                                <input type="date" name="expense_date" id="expense_date" class="form-control @error('expense_date') is-invalid @enderror" value="{{ old('expense_date', $expense->expense_date ? $expense->expense_date->format('Y-m-d') : '') }}" required>
                                @error('expense_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Row 3: Payment Mode & Reference -->
                    <div class="row">
                        <div class="col-lg-6 mb-3">
                            <div class="form-group mb-0">
                                <label for="payment_method" class="font-weight-bold small text-uppercase text-muted">
                                    Payment Mode <span class="text-danger">*</span>
                                </label>
                                <select name="payment_method" id="payment_method" class="form-control @error('payment_method') is-invalid @enderror" required>
                                    <option value="cash" {{ old('payment_method', $expense->payment_method) == 'cash' ? 'selected' : '' }}>Cash</option>
                                    <option value="bank_transfer" {{ old('payment_method', $expense->payment_method) == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer / NEFT</option>
                                    <option value="UPI" {{ old('payment_method', $expense->payment_method) == 'UPI' ? 'selected' : '' }}>UPI / Google Pay</option>
                                    <option value="card" {{ old('payment_method', $expense->payment_method) == 'card' ? 'selected' : '' }}>Card Payment</option>
                                    <option value="cheque" {{ old('payment_method', $expense->payment_method) == 'cheque' ? 'selected' : '' }}>Cheque</option>
                                </select>
                                @error('payment_method')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-lg-6 mb-3">
                            <div class="form-group mb-0">
                                <label for="reference_number" class="font-weight-bold small text-uppercase text-muted">
                                    Transaction Reference No.
                                </label>
                                <input type="text" name="reference_number" id="reference_number" class="form-control @error('reference_number') is-invalid @enderror" placeholder="UPI Trans ID, Cheque No., NEFT Ref" value="{{ old('reference_number', $expense->reference_number) }}">
                                @error('reference_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Row 4: Description / Purpose (Full Width) -->
                    <div class="row">
                        <div class="col-12 mb-3">
                            <div class="form-group mb-0">
                                <label for="description" class="font-weight-bold small text-uppercase text-muted">
                                    Expense Description / Purpose
                                </label>
                                <textarea name="description" id="description" rows="3" class="form-control @error('description') is-invalid @enderror" placeholder="Enter cost justification, business purpose, notes...">{{ old('description', $expense->description) }}</textarea>
                                @error('description')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Row 5: Receipt / Invoice File Upload -->
                    <div class="row">
                        <div class="col-12">
                            <div class="form-group mb-0">
                                <label for="attachment" class="font-weight-bold small text-uppercase text-muted">
                                    Receipt / Invoice File
                                </label>
                                @if($expense->attachment)
                                    <div class="mb-2 p-2 bg-light rounded border d-flex align-items-center">
                                        <i class="fas fa-file-invoice mr-2 text-primary"></i>
                                        <span class="text-sm font-weight-bold mr-3">Current File Attached</span>
                                        <a href="{{ asset('storage/' . $expense->attachment) }}" target="_blank" class="btn btn-xs btn-outline-primary">
                                            <i class="fas fa-external-link-alt mr-1"></i> View Existing File
                                        </a>
                                        <small class="text-muted ml-3">(Upload a new file below only if you want to replace it)</small>
                                    </div>
                                @endif
                                <div class="custom-file">
                                    <input type="file" name="attachment" id="attachment" class="custom-file-input @error('attachment') is-invalid @enderror">
                                    <label class="custom-file-label" for="attachment">Choose Replacement File (Optional)</label>
                                    @error('attachment')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <small class="text-muted d-block mt-1">Supported: PDF, JPG, JPEG, PNG • Maximum 5 MB</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="card-footer bg-white border-top py-3 d-flex justify-content-between align-items-center">
                    <a href="{{ route('expenses.index') }}" class="btn btn-light border px-4 font-weight-bold">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-primary px-5 font-weight-bold shadow-sm">
                        <i class="fas fa-save mr-2"></i> Update Expense Log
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
    $('#attachment').on('change', function() {
        let fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').addClass("selected").html(fileName || 'Choose File');
    });
});
</script>
@endpush
