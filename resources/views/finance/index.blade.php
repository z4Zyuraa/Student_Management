@extends('layouts.app')
@section('title', 'Finance')
@section('content')

<div class="finance-page">

    <!-- Heading -->
    <section class="dashboard-intro">
        <div>
            <span class="eyebrow">PERSONAL FINANCE</span>
            <h1>My Finance <span>✦</span></h1>
            <p>Track your money, manage expenses, and stay in control.</p>
        </div>

        <div class="date-pill">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <rect x="3" y="5" width="18" height="16" rx="2"/>
                <path d="M16 3v4M8 3v4M3 11h18"/>
            </svg>

            {{ now()->format('D, d M Y') }}
        </div>
    </section>


    <!-- Feedback -->
    @if (session('success'))
        <div class="academic-alert success-alert">
            ✓ {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="academic-alert error-alert">
            <strong>Please check your input:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    <!-- Financial Summary -->
    <section class="finance-summary-grid">

        <article class="finance-summary-card balance-card">
            <div class="finance-summary-top">
                <span>Current Balance</span>

                <span class="finance-summary-icon icon-purple">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="15" rx="2"/>
                        <path d="M3 9h18M16 14h2"/>
                    </svg>
                </span>
            </div>

            <h2>
                Rp{{ number_format($balance, 0, ',', '.') }}
            </h2>

            <p>Total income minus total expenses</p>
        </article>


        <article class="finance-summary-card">
            <div class="finance-summary-top">
                <span>Total Income</span>

                <span class="finance-summary-icon icon-green">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 19V5M6 11l6-6 6 6"/>
                    </svg>
                </span>
            </div>

            <h2>
                Rp{{ number_format($totalIncome, 0, ',', '.') }}
            </h2>

            <p class="finance-income-note">All recorded income</p>
        </article>


        <article class="finance-summary-card">
            <div class="finance-summary-top">
                <span>Total Expenses</span>

                <span class="finance-summary-icon icon-orange">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 5v14M6 13l6 6 6-6"/>
                    </svg>
                </span>
            </div>

            <h2>
                Rp{{ number_format($totalExpense, 0, ',', '.') }}
            </h2>

            <p class="finance-expense-note">All recorded expenses</p>
        </article>

    </section>


    <!-- Finance Workspace -->
    <section class="finance-workspace">

        <!-- Transaction Form -->
        <article class="z-panel finance-form-panel">

            <div class="z-panel-heading">
                <div>
                    <h2>Add Transaction</h2>
                    <p>Record your income or expenses.</p>
                </div>

                <span class="finance-form-mark">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </span>
            </div>

            <form
                action="{{ route('finance.transactions.store') }}"
                method="POST"
                class="finance-form">

                @csrf

                <div class="finance-type-group">

                    <label class="finance-type-option">
                        <input
                            type="radio"
                            name="type"
                            value="income"
                            @checked(old('type', 'expense') === 'income')>

                        <span class="finance-type-content income-option">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12 19V5M6 11l6-6 6 6"/>
                            </svg>

                            Income
                        </span>
                    </label>


                    <label class="finance-type-option">
                        <input
                            type="radio"
                            name="type"
                            value="expense"
                            @checked(old('type', 'expense') === 'expense')>

                        <span class="finance-type-content expense-option">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12 5v14M6 13l6 6 6-6"/>
                            </svg>

                            Expense
                        </span>
                    </label>

                </div>


                <div class="academic-field">
                    <label for="transaction-amount">Amount (IDR)</label>

                    <div class="finance-amount-input">
                        <span>Rp</span>

                        <input
                            id="transaction-amount"
                            type="number"
                            name="amount"
                            value="{{ old('amount') }}"
                            min="1"
                            step="1"
                            placeholder="0"
                            required>
                    </div>
                </div>


                <div class="academic-field">
                    <label for="transaction-description">
                        Transaction Name
                    </label>

                    <input
                        id="transaction-description"
                        type="text"
                        name="description"
                        value="{{ old('description') }}"
                        placeholder="Example: Monthly allowance">
                </div>


                <div class="academic-field">
                    <label for="transaction-category">Category</label>

                    <select
                        id="transaction-category"
                        name="category"
                        required>

                        <option value="">Choose a category</option>

                        @foreach ([
                            'Allowance',
                            'Scholarship',
                            'Freelance',
                            'Food',
                            'Transport',
                            'Education',
                            'Bills',
                            'Shopping',
                            'Entertainment',
                            'Health',
                            'Other'
                        ] as $category)

                            <option
                                value="{{ $category }}"
                                @selected(old('category') === $category)>
                                {{ $category }}
                            </option>

                        @endforeach

                    </select>
                </div>


                <div class="academic-field">
                    <label for="transaction-date">Transaction Date</label>

                    <input
                        id="transaction-date"
                        type="date"
                        name="transaction_date"
                        value="{{ old('transaction_date', now()->format('Y-m-d')) }}"
                        required>
                </div>


                <div class="academic-field">
                    <label for="transaction-notes">Notes (Optional)</label>

                    <textarea
                        id="transaction-notes"
                        name="notes"
                        rows="3"
                        placeholder="Add some details...">{{ old('notes') }}</textarea>
                </div>


                <button
                    type="submit"
                    class="academic-primary-btn full-btn">
                    Save Transaction
                </button>

            </form>

        </article>


        <!-- Transaction History -->
        <article class="z-panel finance-history-panel">

            <div class="z-panel-heading">
                <div>
                    <h2>Transaction History</h2>
                    <p>{{ $transactions->count() }} transaction(s) recorded</p>
                </div>
            </div>


            @if ($transactions->isNotEmpty())

                <div class="finance-transaction-list">

                    @foreach ($transactions as $transaction)

                        <div class="finance-transaction-item">

                            <span class="finance-transaction-icon
                                {{ $transaction->type === 'income' ? 'transaction-income' : 'transaction-expense' }}">

                                @if ($transaction->type === 'income')
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 19V5M6 11l6-6 6 6"/>
                                    </svg>
                                @else
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 5v14M6 13l6 6 6-6"/>
                                    </svg>
                                @endif

                            </span>


                            <div class="finance-transaction-detail">
                                <strong>
                                    {{ $transaction->description ?: $transaction->category }}
                                </strong>

                                <span>
                                    {{ $transaction->category }}
                                    ·
                                    {{ $transaction->transaction_date->format('d M Y') }}
                                </span>
                            </div>


                            <div class="finance-transaction-amount
                                {{ $transaction->type === 'income' ? 'amount-income' : 'amount-expense' }}">

                                {{ $transaction->type === 'income' ? '+' : '-' }}Rp{{ number_format($transaction->amount, 0, ',', '.') }}

                            </div>

                        </div>

                    @endforeach

                </div>

            @else

                <div class="academic-empty finance-empty">
                    <span class="empty-symbol">💸</span>

                    <h3>No transactions yet</h3>

                    <p>
                        Your income and expenses will appear here
                        after you save your first transaction.
                    </p>
                </div>

            @endif

        </article>

    </section>

</div>

@endsection