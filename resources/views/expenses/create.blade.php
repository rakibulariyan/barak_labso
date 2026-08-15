@extends('layouts.app')

@section('title', 'Log Expense')
@section('page-title', 'Log Administrative Cost')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('expenses.index') }}">Expenses</a></li>
    <li class="breadcrumb-item active">New Expense</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-7 mx-auto">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h5 class="m-0 font-weight-bold"><i class="fas fa-receipt mr-2 text-primary"></i>Expense Details</h5>
            </div>
            <div class="card-body">
                <form action="{{ route('expenses.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="expense_category_id">Expense Category <span class="text-danger">*</span></label>
                                <select name="expense_category_id" id="expense_category_id" class="form-control" required>
                                    <option value="">Select Category</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="amount">Amount (₹) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="amount" id="amount" class="form-control" required min="0.01">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="payee">Payee / Recipient <span class="text-danger">*</span></label>
                                <input type="text" name="payee" id="payee" class="form-control" placeholder="Vendor Name, Staff Name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="expense_date">Expense Date <span class="text-danger">*</span></label>
                                <input type="date" name="expense_date" id="expense_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="payment_method">Payment Mode <span class="text-danger">*</span></label>
                                <select name="payment_method" id="payment_method" class="form-control" required>
                                    <option value="cash">Cash</option>
                                    <option value="bank_transfer">Bank Transfer / NEFT</option>
                                    <option value="UPI">UPI / Google Pay</option>
                                    <option value="card">Card Payment</option>
                                    <option value="cheque">Cheque</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="reference_number">Transaction Reference No.</label>
                                <input type="text" name="reference_number" id="reference_number" class="form-control" placeholder="UPI Trans ID, Cheque No., NEFT Ref">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description">Expense Description / Purpose</label>
                        <textarea name="description" id="description" rows="2" class="form-control" placeholder="Enter cost justification..."></textarea>
                    </div>

                    <div class="form-group">
                        <label for="attachment">Upload Receipt/Invoice File</label>
                        <input type="file" name="attachment" id="attachment" class="form-control-file">
                        <small class="text-muted d-block mt-1">Supported: PDF, Images (Max: 5MB)</small>
                    </div>

                    <div class="text-right">
                        <a href="{{ route('expenses.index') }}" class="btn btn-secondary mr-2">Cancel</a>
                        <button type="submit" class="btn btn-primary px-5 font-weight-bold">Save Expense Log</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
