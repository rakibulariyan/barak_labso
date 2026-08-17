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
}
