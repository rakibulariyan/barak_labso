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

        // 1. Determine Date Range
        $dateRange = $request->input('date_range', 'today'); // default is today
        $dateFrom = null;
        $dateTo = null;

        $now = \Carbon\Carbon::now('Asia/Kolkata');

        switch ($dateRange) {
            case 'today':
                $dateFrom = $now->copy()->startOfDay();
                $dateTo = $now->copy()->endOfDay();
                break;
            case 'yesterday':
                $dateFrom = $now->copy()->subDay()->startOfDay();
                $dateTo = $now->copy()->subDay()->endOfDay();
                break;
            case 'this_week':
                $dateFrom = $now->copy()->startOfWeek();
                $dateTo = $now->copy()->endOfWeek();
                break;
            case 'this_month':
                $dateFrom = $now->copy()->startOfMonth();
                $dateTo = $now->copy()->endOfMonth();
                break;
            case 'last_month':
                $dateFrom = $now->copy()->subMonth()->startOfMonth();
                $dateTo = $now->copy()->subMonth()->endOfMonth();
                break;
            case 'custom':
                if ($request->filled('date_from')) {
                    $dateFrom = \Carbon\Carbon::parse($request->input('date_from'))->startOfDay();
                }
                if ($request->filled('date_to')) {
                    $dateTo = \Carbon\Carbon::parse($request->input('date_to'))->endOfDay();
                }
                break;
        }

        // Base queries for Payments and Refunds
        $paymentQuery = Payment::with(['invoice.patient', 'invoice.labOrder', 'receiver']);
        $refundQuery = Refund::query();

        if ($dateFrom && $dateTo) {
            $paymentQuery->whereBetween('created_at', [$dateFrom, $dateTo]);
            $refundQuery->whereBetween('created_at', [$dateFrom, $dateTo]);
        }

        // 2. Filter by Payment Method
        $method = $request->input('payment_method', 'all');
        if ($method && $method !== 'all') {
            $paymentQuery->where('payment_method', $method);
            $refundQuery->where('payment_method', $method);
        }

        // 3. Filter by Invoice Payment Status
        $status = $request->input('payment_status', 'all');
        if ($status && $status !== 'all') {
            $paymentQuery->whereHas('invoice', function ($q) use ($status) {
                $q->where('payment_status', $status);
            });
        }

        // 4. Search Filter
        $search = $request->input('search');
        if ($search) {
            $paymentQuery->where(function ($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                  ->orWhereHas('invoice', function ($invQ) use ($search) {
                      $invQ->where('invoice_number', 'like', "%{$search}%")
                           ->orWhereHas('patient', function ($patQ) use ($search) {
                               $patQ->where('name', 'like', "%{$search}%")
                                    ->orWhere('patient_id', 'like', "%{$search}%");
                           })
                           ->orWhereHas('labOrder', function ($ordQ) use ($search) {
                               $ordQ->where('order_number', 'like', "%{$search}%");
                           });
                  });
            });
        }

        // Get matching payments and refunds
        $payments = $paymentQuery->latest()->get();
        $refunds = $refundQuery->get();

        // Calculate KPI Statistics
        // Cash Collection = (Payments with method cash in range) - (Refunds with method cash in range)
        $cashPaymentsSum = $payments->filter(function($p) {
            return strtolower($p->payment_method) === 'cash';
        })->sum('amount');
        $cashRefundsSum = $refunds->filter(function($r) {
            return strtolower($r->payment_method) === 'cash';
        })->sum('amount');
        $cashCollection = max(0, $cashPaymentsSum - $cashRefundsSum);

        // Online Collection = (Payments with method online in range) - (Refunds with method online in range)
        // Count non-cash methods (UPI, card, online) as online
        $onlinePaymentsSum = $payments->filter(function($p) {
            return strtolower($p->payment_method) !== 'cash';
        })->sum('amount');
        $onlineRefundsSum = $refunds->filter(function($r) {
            return strtolower($r->payment_method) !== 'cash';
        })->sum('amount');
        $onlineCollection = max(0, $onlinePaymentsSum - $onlineRefundsSum);

        // Total Collection = Cash Collection + Online Collection
        $totalCollection = $cashCollection + $onlineCollection;

        // Pending Balance = sum of amount_due of relevant invoices (created within date range)
        $invoiceQuery = Invoice::query();
        if ($dateFrom && $dateTo) {
            $invoiceQuery->whereBetween('created_at', [$dateFrom, $dateTo]);
        }
        if ($status && $status !== 'all') {
            $invoiceQuery->where('payment_status', $status);
        }
        if ($search) {
            $invoiceQuery->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('patient', function ($patQ) use ($search) {
                      $patQ->where('name', 'like', "%{$search}%")
                           ->orWhere('patient_id', 'like', "%{$search}%");
                  })
                  ->orWhereHas('labOrder', function ($ordQ) use ($search) {
                      $ordQ->where('order_number', 'like', "%{$search}%");
                  });
            });
        }
        $pendingBalance = $invoiceQuery->sum('amount_due');

        $dateFromStr = $dateFrom ? $dateFrom->format('Y-m-d') : '';
        $dateToStr = $dateTo ? $dateTo->format('Y-m-d') : '';

        return view('billing.payments_list', compact(
            'payments',
            'totalCollection',
            'onlineCollection',
            'cashCollection',
            'pendingBalance',
            'dateRange',
            'dateFromStr',
            'dateToStr',
            'method',
            'status',
            'search'
        ));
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

        DB::transaction(function () use ($request, $invoice) {
            $newPaid = $invoice->amount_paid + $request->amount;
            $newDue = max(0, $invoice->total - $newPaid);
            
            $status = 'partial';
            if ($newDue <= 0) {
                $status = 'paid';
            }

            $invoice->update([
                'amount_paid' => $newPaid,
                'amount_due' => $newDue,
                'payment_status' => $status
            ]);

            Payment::create([
                'invoice_id' => $invoice->id,
                'amount' => $request->amount,
                'payment_method' => $request->payment_method,
                'reference_number' => $request->reference_number,
                'payment_date' => date('Y-m-d'),
                'notes' => $request->notes,
                'received_by' => Auth::id()
            ]);
        });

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
        ]);

        $invoice = Invoice::findOrFail($id);

        if ($request->amount > $invoice->amount_paid) {
            return redirect()->back()->with('error', 'Refund amount cannot exceed total payments received.');
        }

        DB::transaction(function () use ($request, $invoice) {
            $newPaid = max(0, $invoice->amount_paid - $request->amount);
            $newDue = max(0, $invoice->total - $newPaid);

            $status = 'partial';
            if ($newPaid <= 0) {
                $status = 'pending';
            }

            $invoice->update([
                'amount_paid' => $newPaid,
                'amount_due' => $newDue,
                'payment_status' => $status
            ]);

            Refund::create([
                'invoice_id' => $invoice->id,
                'amount' => $request->amount,
                'reason' => $request->reason,
                'payment_method' => $request->payment_method,
                'refund_date' => date('Y-m-d'),
                'processed_by' => Auth::id()
            ]);
        });

        return redirect()->back()->with('success', 'Refund issued successfully.');
    }

    // Generate Plain Lab Copy A5 size for Collection Room Technicians
    public function printLabCopy($id)
    {
        $this->authorize('billing.view');
        $invoice = Invoice::with(['patient', 'labOrder.orderTests.test'])->findOrFail($id);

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
