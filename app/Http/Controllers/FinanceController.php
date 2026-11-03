<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\Request;

class FinanceController extends Controller
{
    // Menampilkan halaman Finance
    public function index()
    {
        $totalIncome = Transaction::where('type', 'income')
            ->sum('amount');

        $totalExpense = Transaction::where('type', 'expense')
            ->sum('amount');

        $balance = $totalIncome - $totalExpense;

        $transactions = Transaction::orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();

        return view('finance.index', compact(
            'totalIncome',
            'totalExpense',
            'balance',
            'transactions'
        ));
    }

    // Menambahkan transaksi baru
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:income,expense',
            'category' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'amount' => 'required|integer|min:1',
            'transaction_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        Transaction::create($validated);

        return redirect()
            ->route('finance.index')
            ->with('success', 'Transaction added successfully!');
    }
}
