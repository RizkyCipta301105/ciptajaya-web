<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveExpenseRequest;
use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(): View
    {
        return view('admin.expenses.index', [
            'expenses' => Expense::query()
                ->orderByDesc('spent_on')
                ->orderByDesc('id')
                ->paginate(20),
            'monthTotal' => (int) Expense::query()
                ->spentBetween(now('Asia/Jakarta')->startOfMonth(), now('Asia/Jakarta'))
                ->sum('amount'),
        ]);
    }

    public function create(): View
    {
        return view('admin.expenses.form', [
            'expense' => new Expense(['spent_on' => now('Asia/Jakarta')->startOfDay()]),
            'categories' => Expense::categoryLabels(),
        ]);
    }

    public function store(SaveExpenseRequest $request): RedirectResponse
    {
        $expense = Expense::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('admin.expenses.index')
            ->with('success', "Pengeluaran {$expense->categoryLabel()} tanggal {$expense->spent_on->translatedFormat('j F Y')} sudah dicatat.");
    }

    public function edit(Expense $expense): View
    {
        return view('admin.expenses.form', [
            'expense' => $expense,
            'categories' => Expense::categoryLabels(),
        ]);
    }

    public function update(SaveExpenseRequest $request, Expense $expense): RedirectResponse
    {
        $expense->update($request->validated());

        return redirect()
            ->route('admin.expenses.index')
            ->with('success', "Pengeluaran {$expense->categoryLabel()} tanggal {$expense->spent_on->translatedFormat('j F Y')} sudah diperbarui.");
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $label = "{$expense->categoryLabel()} tanggal {$expense->spent_on->translatedFormat('j F Y')}";
        $expense->delete();

        return redirect()
            ->route('admin.expenses.index')
            ->with('success', "Pengeluaran {$label} sudah dihapus.");
    }
}
