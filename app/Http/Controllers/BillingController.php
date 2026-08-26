<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class BillingController extends Controller
{
    public function invoiceIndex(Request $request)
    {
        $this->authorize('billing.view');

        $perPage = (int)$request->input('per_page', 15);
        if (!in_array($perPage, [15, 25, 50, 100])) {
            $perPage = 15;
        }

        $invoices = Invoice::with(['patient', 'labOrder'])->latest()->paginate($perPage)->withQueryString();
        return view('billing.invoices_list', compact('invoices'));
    }

    public function paymentsIndex(Request $request)
    {
        $this->authorize('billing.view');

        $filters = [
            'date_range' => $request->input('date_range', 'today'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'payment_method' => $request->input('payment_method', 'all'),
            'payment_status' => $request->input('payment_status', 'all'),
            'search' => $request->input('search'),
        ];

        $data = \App\Services\PaymentService::getCollectionData($filters);

        return view('billing.payments_list', $data);
    }

    public function refundsIndex()
    {
        $this->authorize('billing.refund');
        $refunds = Refund::with(['invoice.patient', 'processor'])->latest()->get();
        return view('billing.refunds_list', compact('refunds'));
    }

    // Collect additional payment for partial/pending invoices
    public function collectPayment(Request $request, $id)
    {
        $this->authorize('billing.create');

        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|in:cash,online',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $invoice = Invoice::findOrFail($id);

        if ($request->amount > $invoice->amount_due) {
            return redirect()->back()->with('error', 'Received amount cannot exceed outstanding balance.');
        }

        try {
            \App\Services\PaymentService::recordPayment(
                $invoice,
                (float) $request->amount,
                $request->payment_method,
                $request->reference_number,
                $request->notes,
                Auth::id()
            );
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Payment collected and invoice updated successfully.');
    }

    // Issue refund
    public function refund(Request $request, $id)
    {
        $this->authorize('billing.refund');

        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:255',
            'payment_method' => 'required|in:cash,online',
            'reference_number' => 'nullable|string|max:100',
        ]);

        $invoice = Invoice::findOrFail($id);

        try {
            \App\Services\PaymentService::recordRefund(
                $invoice,
                (float) $request->amount,
                $request->reason,
                $request->payment_method,
                $request->reference_number,
                Auth::id()
            );
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Refund issued successfully.');
    }

    // Generate Plain Lab Copy A5 size for Collection Room Technicians
    public function printLabCopy($id)
    {
        $this->authorize('billing.view');
        $invoice = Invoice::with(['patient', 'labOrder.orderTests.test'])->findOrFail($id);

        if ($invoice->labOrder && $invoice->labOrder->status === 'cancelled') {
            return redirect()->back()->with('error', 'Lab Copy is not available for a cancelled test request.');
        }

        $pdf = Pdf::loadView('pdf.lab_copy', compact('invoice'))
            ->setPaper([0, 0, 595.28, 420.95]);

        $filename = 'LabCopy_' . str_replace('/', '_', $invoice->labOrder->order_number) . '.pdf';
        return $pdf->stream($filename);
    }

    // Generate Detailed Patient Invoice A4 size
    public function printPatientInvoice($id)
    {
        $this->authorize('billing.view');
        $invoice = Invoice::with(['patient', 'labOrder.orderTests.test', 'payments'])->findOrFail($id);

        $pdf = Pdf::loadView('pdf.invoice', compact('invoice'))
            ->setPaper([0, 0, 595.28, 420.95]);

        $filename = 'Invoice_' . str_replace('/', '_', $invoice->invoice_number) . '.pdf';
        return $pdf->stream($filename);
    }
}
