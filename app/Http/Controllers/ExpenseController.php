<?php

namespace App\Http\Controllers;

use App\Models\DocumentSequence;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('expenses.view');

        $perPage = (int)$request->input('per_page', 15);
        if (!in_array($perPage, [15, 25, 50, 100])) {
            $perPage = 15;
        }

        $expenses = Expense::with(['category', 'creator'])->latest()->paginate($perPage)->withQueryString();
        return view('expenses.index', compact('expenses'));
    }

    public function create()
    {
        $this->authorize('expenses.create');
        $categories = ExpenseCategory::where('is_active', true)->get();
        return view('expenses.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $this->authorize('expenses.create');

        $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'payee' => 'required|string|max:255',
            'payment_method' => 'required|in:cash,bank_transfer,card,UPI,cheque',
            'reference_number' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:500',
            'attachment' => 'nullable|file|max:5120', // 5MB max
        ]);

        $expenseNumber = DocumentSequence::generateNext('expense', 'EXP');

        // Handle attachment file upload
        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('expense_attachments', 'public');
        }

        Expense::create([
            'expense_number' => $expenseNumber,
            'expense_category_id' => $request->expense_category_id,
            'amount' => $request->amount,
            'expense_date' => $request->expense_date,
            'payee' => $request->payee,
            'payment_method' => $request->payment_method,
            'reference_number' => $request->reference_number,
            'description' => $request->description,
            'attachment' => $attachmentPath,
            'created_by' => Auth::id(),
        ]);

        return redirect()->route('expenses.index')->with('success', 'Expense log registered successfully with number: ' . $expenseNumber);
    }

    public function edit($id)
    {
        $this->authorize('expenses.edit');
        $expense = Expense::with('category')->findOrFail($id);
        $categories = ExpenseCategory::where('is_active', true)->get();
        return view('expenses.edit', compact('expense', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $this->authorize('expenses.edit');

        $expense = Expense::findOrFail($id);

        $request->validate([
            'expense_category_id' => 'required|exists:expense_categories,id',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'payee' => 'required|string|max:255',
            'payment_method' => 'required|in:cash,bank_transfer,card,UPI,cheque',
            'reference_number' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:500',
            'attachment' => 'nullable|file|max:5120',
        ]);

        $attachmentPath = $expense->attachment;
        if ($request->hasFile('attachment')) {
            if ($expense->attachment && \Illuminate\Support\Facades\Storage::disk('public')->exists($expense->attachment)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($expense->attachment);
            }
            $attachmentPath = $request->file('attachment')->store('expense_attachments', 'public');
        }

        $expense->update([
            'expense_category_id' => $request->expense_category_id,
            'amount' => $request->amount,
            'expense_date' => $request->expense_date,
            'payee' => $request->payee,
            'payment_method' => $request->payment_method,
            'reference_number' => $request->reference_number,
            'description' => $request->description,
            'attachment' => $attachmentPath,
        ]);

        if (function_exists('activity')) {
            activity('expenses')
                ->performedOn($expense)
                ->causedBy(Auth::user())
                ->withProperties(['expense_number' => $expense->expense_number, 'amount' => $expense->amount])
                ->log("Administrator updated expense record {$expense->expense_number}");
        }

        return redirect()->route('expenses.index')->with('success', "Expense {$expense->expense_number} updated successfully.");
    }

    public function destroy(Request $request, $id)
    {
        $this->authorize('expenses.delete');

        $request->validate([
            'deletion_reason' => 'required|string|max:191',
            'deletion_remarks' => 'nullable|string|max:1000',
        ]);

        if ($request->deletion_reason === 'Other' && empty(trim($request->deletion_remarks ?? ''))) {
            return redirect()->back()->withErrors(['deletion_remarks' => 'Remarks are mandatory when "Other" is selected.']);
        }

        $expense = Expense::findOrFail($id);
        $expenseNumber = $expense->expense_number;
        $amount = $expense->amount;

        \Illuminate\Support\Facades\DB::transaction(function () use ($expense, $expenseNumber, $amount, $request) {
            if ($expense->attachment && \Illuminate\Support\Facades\Storage::disk('public')->exists($expense->attachment)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($expense->attachment);
            }

            if (function_exists('activity')) {
                activity('expenses')
                    ->causedBy(Auth::user())
                    ->withProperties([
                        'expense_number' => $expenseNumber,
                        'amount' => $amount,
                        'reason' => $request->deletion_reason,
                        'remarks' => $request->deletion_remarks,
                    ])
                    ->log("Administrator deleted expense {$expenseNumber}: {$request->deletion_reason}");
            }

            $expense->delete();
        });

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => "Expense {$expenseNumber} deleted successfully."]);
        }

        return redirect()->route('expenses.index')->with('success', "Expense {$expenseNumber} deleted successfully.");
    }

    public function bulkDelete(Request $request)
    {
        $this->authorize('expenses.delete');

        $request->validate([
            'expense_ids' => 'required|array|min:1',
            'expense_ids.*' => 'required|integer|exists:expenses,id',
            'deletion_reason' => 'required|string|max:191',
            'deletion_remarks' => 'nullable|string|max:1000',
        ]);

        if ($request->deletion_reason === 'Other' && empty(trim($request->deletion_remarks ?? ''))) {
            return response()->json([
                'success' => false,
                'message' => 'Please provide specific remarks when selecting "Other" as the deletion reason.',
                'errors' => ['deletion_remarks' => ['Remarks are mandatory when "Other" is selected.']],
            ], 422);
        }

        $expenses = Expense::whereIn('id', $request->expense_ids)->get();
        $count = $expenses->count();

        \Illuminate\Support\Facades\DB::transaction(function () use ($expenses, $request) {
            foreach ($expenses as $expense) {
                if ($expense->attachment && \Illuminate\Support\Facades\Storage::disk('public')->exists($expense->attachment)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($expense->attachment);
                }

                if (function_exists('activity')) {
                    activity('expenses')
                        ->causedBy(Auth::user())
                        ->withProperties([
                            'expense_number' => $expense->expense_number,
                            'amount' => $expense->amount,
                            'reason' => $request->deletion_reason,
                            'remarks' => $request->deletion_remarks,
                        ])
                        ->log("Administrator bulk-deleted expense {$expense->expense_number}: {$request->deletion_reason}");
                }

                $expense->delete();
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Successfully deleted {$count} selected expense log(s).",
            'deleted_count' => $count,
        ]);
    }
}
