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

    // Apply or modify discount on an existing invoice
    public function applyDiscount(Request $request, $id)
    {
        $this->authorize('billing.edit');

        $request->validate([
            'discount_amount' => 'required|numeric|min:0',
            'discount_type' => 'required|in:flat,percentage',
            'reason' => 'required|string|max:255',
            'issue_refund' => 'nullable|boolean',
            'refund_method' => 'nullable|in:cash,online',
            'refund_reference' => 'nullable|string|max:100',
        ]);

        $invoice = Invoice::with('labOrder')->findOrFail($id);
        $order = $invoice->labOrder;
        if (!$order) {
            return redirect()->back()->with('error', 'Associated test request order record not found.');
        }

        try {
            $result = \App\Services\DiscountService::applyDiscountToOrderAndInvoice(
                $order,
                (float) $request->discount_amount,
                $request->discount_type,
                $request->reason,
                Auth::id(),
                $request->boolean('issue_refund'),
                $request->input('refund_method', 'cash'),
                $request->input('refund_reference')
            );

            $msg = "Discount of ₹" . number_format($result['invoice']->discount_amount, 2) . " applied successfully.";
            if (!empty($result['refund'])) {
                $msg .= " An overpayment refund of ₹" . number_format($result['refund']->amount, 2) . " was automatically issued.";
            } elseif ($result['excessPaid'] > 0) {
                $msg .= " Note: An excess payment of ₹" . number_format($result['excessPaid'], 2) . " exists on this invoice.";
            }

            return redirect()->back()->with('success', $msg);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    // Apply discount directly via Order ID
    public function applyOrderDiscount(Request $request, $id)
    {
        $this->authorize('billing.edit');

        $order = \App\Models\LabOrder::with('invoice')->findOrFail($id);
        if (!$order->invoice) {
            return redirect()->back()->with('error', 'Invoice record not found for this test request order.');
        }

        return $this->applyDiscount($request, $order->invoice->id);
    }

    // Generate Plain Lab Copy (Half-A4 size, 2 copies per A4 portrait sheet)
    public function printLabCopy(Request $request, $id)
    {
        $this->authorize('billing.view');

        if ($request->filled('ids')) {
            $ids = array_filter(explode(',', $request->query('ids')));
            $invoices = Invoice::with(['patient', 'labOrder.orderTests.test', 'items'])
                ->whereIn('id', $ids)
                ->get();
            if ($invoices->isEmpty()) {
                $invoices = collect([Invoice::with(['patient', 'labOrder.orderTests.test', 'items'])->findOrFail($id)]);
            }
        } else {
            $invoice = Invoice::with(['patient', 'labOrder.orderTests.test', 'items'])->findOrFail($id);
            if ($invoice->labOrder && $invoice->labOrder->status === 'cancelled') {
                return redirect()->back()->with('error', 'Lab Copy is not available for a cancelled test request.');
            }
            $invoices = collect([$invoice]);
        }

        $pdf = Pdf::loadView('pdf.lab_copy', [
            'invoices' => $invoices,
            'invoice' => $invoices->first(),
        ])->setPaper('a4', 'portrait');

        $filename = 'LabCopy_' . str_replace('/', '_', $invoices->first()->labOrder->order_number ?? $invoices->first()->invoice_number) . '.pdf';
        return $pdf->stream($filename);
    }

    // Generate Detailed Patient Invoice / Receipt (Half-A4 size, 2 invoices per A4 portrait sheet)
    public function printPatientInvoice(Request $request, $id)
    {
        $this->authorize('billing.view');

        if ($request->filled('ids')) {
            $ids = array_filter(explode(',', $request->query('ids')));
            $invoices = Invoice::with(['patient', 'labOrder.orderTests.test', 'items', 'payments'])
                ->whereIn('id', $ids)
                ->get();
            if ($invoices->isEmpty()) {
                $invoices = collect([Invoice::with(['patient', 'labOrder.orderTests.test', 'items', 'payments'])->findOrFail($id)]);
            }
        } else {
            $invoices = collect([Invoice::with(['patient', 'labOrder.orderTests.test', 'items', 'payments'])->findOrFail($id)]);
        }

        $pdf = Pdf::loadView('pdf.invoice', [
            'invoices' => $invoices,
            'invoice' => $invoices->first(),
        ])->setPaper('a4', 'portrait')->setOption('isPhpEnabled', true);

        $firstInv = $invoices->first();
        $isUnpaid = ($firstInv->amount_paid <= 0);
        $prefix = $isUnpaid ? 'Statement_' : 'Receipt_';
        $filename = $prefix . str_replace('/', '_', $firstInv->invoice_number) . '.pdf';

        if ($request->query('action') === 'download' || $request->query('download') == 1) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }
}
