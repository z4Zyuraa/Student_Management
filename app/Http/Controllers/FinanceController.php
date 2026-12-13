<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class FinanceController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        // Keep lifetime totals independent of the history filters, but calculate
        // all three summary values in one database aggregation query.
        $now = now();
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $monthEnd = $now->copy()->endOfMonth()->toDateString();

        $financeSummary = Transaction::where('user_id', $userId)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0) AS total_income, '
                . 'COALESCE(SUM(CASE WHEN type = ? THEN amount ELSE 0 END), 0) AS total_expense, '
                . 'COALESCE(SUM(CASE WHEN type = ? AND transaction_date BETWEEN ? AND ? THEN amount ELSE 0 END), 0) AS monthly_expense',
                ['income', 'expense', 'expense', $monthStart, $monthEnd]
            )
            ->first();

        $totalIncome = (int) ($financeSummary->total_income ?? 0);
        $totalExpense = (int) ($financeSummary->total_expense ?? 0);
        $monthlyExpense = (int) ($financeSummary->monthly_expense ?? 0);
        $balance = $totalIncome - $totalExpense;

        $preferences = $request->user()->preferences()->firstOrCreate([]);
        $monthlyBudgetAmount = (int) ($preferences->monthly_budget_amount ?? 0);
        $budgetPercent = $monthlyBudgetAmount > 0
            ? (int) round(($monthlyExpense / $monthlyBudgetAmount) * 100)
            : 0;
        $budgetProgress = min(100, $budgetPercent);
        $budgetStatus = $monthlyBudgetAmount <= 0
            ? 'not_set'
            : ($monthlyExpense > $monthlyBudgetAmount ? 'exceeded' : ($budgetPercent >= 80 ? 'warning' : 'on_track'));

        $selectedType = $request->query('type', 'all');
        if (! in_array($selectedType, ['all', 'income', 'expense'], true)) {
            $selectedType = 'all';
        }

        $selectedCategory = trim((string) $request->query('category', ''));
        $search = trim((string) $request->query('search', ''));
        $selectedMonth = (string) $request->query('month', '');
        $monthStart = null;
        $monthEnd = null;

        if (preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
            try {
                $month = Carbon::createFromFormat('Y-m', $selectedMonth);
                $monthStart = $month->copy()->startOfMonth()->toDateString();
                $monthEnd = $month->copy()->endOfMonth()->toDateString();
            } catch (\Throwable) {
                $selectedMonth = '';
            }
        } else {
            $selectedMonth = '';
        }

        $categories = Transaction::where('user_id', $userId)
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $transactionsQuery = Transaction::where('user_id', $userId);

        if ($selectedType !== 'all') {
            $transactionsQuery->where('type', $selectedType);
        }

        if ($selectedCategory !== '') {
            $transactionsQuery->where('category', $selectedCategory);
        }

        if ($monthStart && $monthEnd) {
            $transactionsQuery->whereBetween('transaction_date', [$monthStart, $monthEnd]);
        }

        if ($search !== '') {
            $transactionsQuery->where(function ($query) use ($search) {
                $query->where('description', 'like', '%' . $search . '%')
                    ->orWhere('category', 'like', '%' . $search . '%')
                    ->orWhere('notes', 'like', '%' . $search . '%');
            });
        }

        // Only load one page of history at a time. Keep the active filters
        // when users move between pages.
        $transactions = $transactionsQuery
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $editingTransaction = null;
        if ($request->filled('edit_transaction')) {
            $editingTransaction = Transaction::where('user_id', $userId)
                ->findOrFail((int) $request->query('edit_transaction'));
        }

        return view('finance.index', compact(
            'totalIncome',
            'totalExpense',
            'balance',
            'transactions',
            'monthlyExpense',
            'monthlyBudgetAmount',
            'budgetPercent',
            'budgetProgress',
            'budgetStatus',
            'selectedType',
            'selectedCategory',
            'selectedMonth',
            'search',
            'categories',
            'editingTransaction'
        ));
    }

    public function store(Request $request)
    {
        $validated = $this->validatedTransaction($request);
        $request->user()->transactions()->create($validated);

        return redirect()
            ->route('finance.index')
            ->with('success', 'Transaction added successfully!');
    }

    public function update(Request $request, Transaction $transaction)
    {
        abort_unless((int) $transaction->user_id === (int) $request->user()->id, 404);

        $transaction->update($this->validatedTransaction($request));

        return redirect()
            ->route('finance.index')
            ->with('success', 'Transaction updated successfully!');
    }

    public function destroy(Request $request, Transaction $transaction)
    {
        abort_unless((int) $transaction->user_id === (int) $request->user()->id, 404);

        $transaction->delete();

        return redirect()
            ->route('finance.index')
            ->with('success', 'Transaction deleted successfully!');
    }

    public function updateBudget(Request $request)
    {
        $validated = $request->validate([
            'monthly_budget_amount' => ['nullable', 'integer', 'min:1', 'max:999999999999'],
        ]);

        $preferences = $request->user()->preferences()->firstOrCreate([]);
        $preferences->update([
            'monthly_budget_amount' => $validated['monthly_budget_amount'] ?? null,
        ]);

        return redirect()
            ->route('finance.index')
            ->with('success', 'Monthly budget preference saved successfully!');
    }

    private function validatedTransaction(Request $request): array
    {
        return $request->validate([
            'type' => 'required|in:income,expense',
            'category' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'amount' => 'required|integer|min:1|max:999999999999',
            'transaction_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);
    }
}
