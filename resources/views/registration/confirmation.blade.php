@extends('layouts.app')

@section('title', 'Registration Completed')
@section('page-title', 'Registration Status')

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item"><a href="{{ route('orders.index') }}">Registrations</a></li>
    <li class="breadcrumb-item active">Completed</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8 mx-auto">
        
        <div class="card card-success card-outline shadow mb-4">
            <div class="card-body text-center py-5">
                <div class="success-icon mb-4">
                    <i class="fas fa-check-circle fa-5x text-success"></i>
                </div>
                
                <h2 class="font-weight-bold text-success mb-2">Registration Completed!</h2>
                <p class="text-muted">The patient account, test registration, and billing records have been successfully created.</p>
                
                <hr class="w-50 my-4">
                
                <!-- Details grid -->
                <div class="row justify-content-center text-left mb-4">
                    <div class="col-md-8 bg-light border rounded p-4">
                        @php
                            $inv = $order->invoice;
                            $isPaid = $inv && $inv->amount_paid > 0;
                            $docLabel = $isPaid ? 'Receipt No:' : 'Statement No:';
                            $docBtnLabel = $isPaid ? 'Money Receipt' : 'Statement';
                            $docBtnIcon = $isPaid ? 'fa-receipt' : 'fa-file-invoice';
                        @endphp
                        <table class="table table-sm table-borderless m-0">
                            <tr>
                                <td class="text-muted font-weight-bold" style="width: 40%;">Patient:</td>
                                <td class="font-weight-bold text-dark">{{ $order->patient->name }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted font-weight-bold">Patient ID:</td>
                                <td class="font-weight-bold text-primary">{{ $order->patient->patient_id }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted font-weight-bold">Test Request ID:</td>
                                <td class="font-weight-bold text-secondary">{{ $order->order_number }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted font-weight-bold">{{ $docLabel }}</td>
                                <td class="font-weight-bold text-secondary">{{ $inv->invoice_number ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted font-weight-bold">Grand Total:</td>
                                <td class="font-weight-bold text-dark">₹{{ number_format($order->net_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted font-weight-bold">Amount Received:</td>
                                <td class="font-weight-bold text-success">₹{{ number_format($inv->amount_paid ?? 0, 2) }}</td>
                            </tr>
                            @if(($inv->amount_due ?? 0) > 0)
                            <tr>
                                <td class="text-muted font-weight-bold">Outstanding Balance:</td>
                                <td class="font-weight-bold text-danger">₹{{ number_format($inv->amount_due, 2) }}</td>
                            </tr>
                            @endif
                            <tr>
                                <td class="text-muted font-weight-bold">Payment Status:</td>
                                <td>
                                    @php
                                        $paymentStatus = $inv->payment_status ?? 'pending';
                                        $badgeColor = 'danger';
                                        if ($paymentStatus === 'paid') $badgeColor = 'success';
                                        elseif ($paymentStatus === 'partial') $badgeColor = 'warning';
                                    @endphp
                                    <span class="badge badge-{{ $badgeColor }} font-weight-bold px-3 py-2 text-uppercase">
                                        {{ $paymentStatus }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Print Operations -->
                <div class="print-actions bg-light p-4 border rounded mb-4">
                    <h5 class="font-weight-bold mb-3"><i class="fas fa-print mr-2 text-primary"></i>Reception Printing Operations</h5>
                    <div class="row justify-content-center">
                        <div class="col-md-11 d-flex justify-content-between flex-wrap">
                            
                            @if($order->invoice)
                                <a href="{{ route('invoices.patientcopy', $order->invoice->id) }}" class="btn btn-outline-primary btn-lg flex-fill mr-2 mb-2 font-weight-bold" target="_blank" title="Print {{ $docBtnLabel }}">
                                    <i class="fas {{ $docBtnIcon }} mr-1"></i> Print {{ $docBtnLabel }}
                                </a>

                                <a href="{{ route('invoices.patientcopy', $order->invoice->id) }}?action=download" class="btn btn-outline-info btn-lg flex-fill mr-2 mb-2 font-weight-bold" target="_blank" title="Download {{ $docBtnLabel }}">
                                    <i class="fas fa-download mr-1"></i> Download {{ $docBtnLabel }}
                                </a>
                                
                                <a href="{{ route('invoices.labcopy', $order->invoice->id) }}" class="btn btn-outline-warning btn-lg flex-fill mr-2 mb-2 font-weight-bold" target="_blank">
                                    <i class="fas fa-flask mr-1"></i> Lab Copy Slip
                                </a>
                                
                                <button onclick="printBoth('{{ route('invoices.patientcopy', $order->invoice->id) }}', '{{ route('invoices.labcopy', $order->invoice->id) }}')" class="btn btn-success btn-lg flex-fill mb-2 font-weight-bold">
                                    <i class="fas fa-print mr-1"></i> Print Both Copies
                                </button>
                            @else
                                <span class="text-danger font-weight-bold">No receipt or document was generated for this order. Printing unavailable.</span>
                            @endif

                        </div>
                    </div>
                </div>

                <!-- Navigation Operations -->
                <div class="navigation-actions d-flex justify-content-center mt-4">
                    <a href="{{ route('registration.create') }}" class="btn btn-primary btn-lg mr-3 px-4 font-weight-bold">
                        <i class="fas fa-user-plus mr-1"></i> New Registration
                    </a>
                    
                    <a href="{{ route('orders.show', $order->id) }}" class="btn btn-secondary btn-lg px-4 font-weight-bold">
                        <i class="fas fa-eye mr-1"></i> View Order Details
                    </a>
                </div>

            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
function printBoth(patientUrl, labUrl) {
    // Open patient invoice and lab copy in new tabs/windows
    var win1 = window.open(patientUrl, '_blank');
    var win2 = window.open(labUrl, '_blank');
    if (win1) win1.focus();
}
</script>
@endpush
