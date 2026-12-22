<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminExpenseFilterRequest;
use App\Http\Requests\Admin\SaveExpenseRequest;
use App\Models\Expense;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(AdminExpenseFilterRequest $request): View
    {
        $filters = $request->validated();
        $activeCategory = (string) ($filters['kategori'] ?? '');
        $activeMonth = (string) ($filters['bulan'] ?? '');
        $search = trim((string) ($filters['q'] ?? ''));

        $query = Expense::query();

        if ($activeCategory !== '') {
            $query->where('category', $activeCategory);
        }

        if ($activeMonth !== '') {
            $month = Carbon::createFromFormat('!Y-m', $activeMonth, Order::TIMEZONE);
            $query->spentBetween($month->copy()->startOfMonth(), $month->copy()->endOfMonth());
        }

        if ($search !== '') {
            $like = "%{$search}%";
            $query->where('notes', 'like', $like);
        }

        $isFiltered = $activeCategory !== '' || $activeMonth !== '' || $search !== '';
        $hasAnyExpense = Expense::query()->exists();
        $filteredTotal = (int) (clone $query)->sum('amount');

        $nowJakarta = now(Order::TIMEZONE);

        return view('admin.expenses.index', [
            'expenses' => $query
                ->orderByDesc('spent_on')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString(),
            'monthTotal' => (int) Expense::query()
                ->spentBetween($nowJakarta->copy()->startOfMonth(), $nowJakarta)
                ->sum('amount'),
            'filteredTotal' => $filteredTotal,
            'hasAnyExpense' => $hasAnyExpense,
            'isFiltered' => $isFiltered,
            'categories' => Expense::categoryLabels(),
            'activeCategory' => $activeCategory,
            'activeMonth' => $activeMonth,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.expenses.form', [
            'expense' => new Expense(['spent_on' => now(Order::TIMEZONE)->startOfDay()]),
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
