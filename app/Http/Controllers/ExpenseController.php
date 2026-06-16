<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(): View
    {
        $this->authorize('expenses.view');

        return view('expenses.index', [
            'expenses' => Expense::with('category')->latest('expense_date')->paginate(30),
            'categories' => ExpenseCategory::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, AuditService $audit): RedirectResponse
    {
        $this->authorize('expenses.create');

        $data = $request->validate([
            'expense_category_id' => ['nullable', 'integer'],
            'reference_no' => ['nullable', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'expense_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $expense = Expense::create($data + [
            'business_id' => $request->user()->business_id,
            'branch_id' => $request->user()->branch_id,
            'created_by' => $request->user()->id,
        ]);
        $audit->log('expense.created', $expense, [], $expense->toArray(), $request);

        return back()->with('status', 'expense-saved');
    }

    public function storeCategory(Request $request, AuditService $audit): RedirectResponse
    {
        $this->authorize('expenses.create');

        $category = ExpenseCategory::create($request->validate(['name' => ['required', 'string', 'max:255']]) + [
            'business_id' => $request->user()->business_id,
        ]);
        $audit->log('expense-category.created', $category, [], $category->toArray(), $request);

        return back()->with('status', 'expense-category-saved');
    }
}
