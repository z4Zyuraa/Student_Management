@extends('layouts.app')
@section('title', __('Finance'))
@section('content')

<div class="finance-page">

    <!-- Heading -->
    <section class="dashboard-intro">
        <div>
            <span class="eyebrow">{{ __('PERSONAL FINANCE') }}</span>
            <h1>{{ __('My Finance') }} <span>✦</span></h1>
            <p>{{ __('Track your money, manage expenses, and stay in control.') }}</p>
        </div>

        <div class="date-pill">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <rect x="3" y="5" width="18" height="16" rx="2"/>
                <path d="M16 3v4M8 3v4M3 11h18"/>
            </svg>

            {{ now()->translatedFormat('D, d M Y') }}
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
            <strong>{{ __('Please check your input:') }}</strong>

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
                <span>{{ __('Current Balance') }}</span>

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

            <p>{{ __('Total income minus total expenses') }}</p>
        </article>


        <article class="finance-summary-card">
            <div class="finance-summary-top">
                <span>{{ __('Total Income') }}</span>

                <span class="finance-summary-icon icon-green">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 19V5M6 11l6-6 6 6"/>
                    </svg>
                </span>
            </div>

            <h2>
                Rp{{ number_format($totalIncome, 0, ',', '.') }}
            </h2>

            <p class="finance-income-note">{{ __('All recorded income') }}</p>
        </article>


        <article class="finance-summary-card">
            <div class="finance-summary-top">
                <span>{{ __('Total Expenses') }}</span>

                <span class="finance-summary-icon icon-orange">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 5v14M6 13l6 6 6-6"/>
                    </svg>
                </span>
            </div>

            <h2>
                Rp{{ number_format($totalExpense, 0, ',', '.') }}
            </h2>

            <p class="finance-expense-note">{{ __('All recorded expenses') }}</p>
        </article>

    </section>

    <!-- Monthly Budget -->
    <section class="z-panel finance-budget-panel">
        <div class="finance-budget-heading">
            <div>
                <span class="eyebrow">{{ __('MONTHLY SPENDING') }}</span>
                <h2>{{ __('Monthly Budget') }}</h2>
                <p>{{ __('Track your expenses against a monthly limit.') }}</p>
            </div>
            @if ($budgetStatus === 'exceeded')
                <span class="budget-status budget-exceeded">{{ __('Budget exceeded') }}</span>
            @elseif ($budgetStatus === 'warning')
                <span class="budget-status budget-warning">{{ __('Near budget limit') }}</span>
            @elseif ($budgetStatus === 'on_track')
                <span class="budget-status budget-on-track">{{ __('On track') }}</span>
            @else
                <span class="budget-status">{{ __('Not set') }}</span>
            @endif
        </div>

        <div class="finance-budget-numbers">
            <div>
                <span>{{ __('Spent this month') }}</span>
                <strong>Rp{{ number_format($monthlyExpense, 0, ',', '.') }}</strong>
            </div>
            <div>
                <span>{{ __('Monthly limit') }}</span>
                <strong>{{ $monthlyBudgetAmount > 0 ? 'Rp' . number_format($monthlyBudgetAmount, 0, ',', '.') : __('Not set') }}</strong>
            </div>
        </div>

        @if ($monthlyBudgetAmount > 0)
            <div class="finance-budget-track" role="progressbar" aria-valuenow="{{ min(100, $budgetPercent) }}" aria-valuemin="0" aria-valuemax="100">
                <span style="width: {{ $budgetProgress }}%"></span>
            </div>
            <p class="finance-budget-message">
                @if ($budgetStatus === 'exceeded')
                    {{ __('You have exceeded your monthly budget by Rp:amount.', ['amount' => number_format($monthlyExpense - $monthlyBudgetAmount, 0, ',', '.')]) }}
                @elseif ($budgetStatus === 'warning')
                    {{ __('You have used :percent% of your monthly budget.', ['percent' => $budgetPercent]) }}
                @else
                    {{ __('Rp:amount remaining this month.', ['amount' => number_format($monthlyBudgetAmount - $monthlyExpense, 0, ',', '.')]) }}
                @endif
            </p>
        @else
            <p class="finance-budget-message">{{ __('Set a monthly limit to receive spending warnings when you reach 80% of your budget.') }}</p>
        @endif

        <form action="{{ route('finance.budget.update') }}" method="POST" class="finance-budget-form">
            @csrf
            @method('PUT')
            <label for="monthly-budget-amount">{{ __('Monthly budget (IDR)') }}</label>
            <input id="monthly-budget-amount" type="number" name="monthly_budget_amount" min="1" max="999999999999" step="1" value="{{ old('monthly_budget_amount', $monthlyBudgetAmount ?: '') }}" placeholder="{{ __('Example: 1500000') }}">
            <button type="submit" class="task-update-btn">{{ __('Save Budget') }}</button>
        </form>
    </section>

    <!-- Finance Workspace -->
    <section class="finance-workspace">

        <!-- Transaction Form -->
        <article class="z-panel finance-form-panel" id="transaction-form">

            <div class="z-panel-heading">
                <div>
                    <h2>{{ $editingTransaction ? __('Edit Transaction') : __('Add Transaction') }}</h2>
                    <p>{{ $editingTransaction ? __('Update this financial record.') : __('Record your income or expenses.') }}</p>
                </div>

                <span class="finance-form-mark">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </span>
            </div>

            <form
                action="{{ $editingTransaction ? route('finance.transactions.update', $editingTransaction) : route('finance.transactions.store') }}"
                method="POST"
                class="finance-form">

                @csrf
                @if ($editingTransaction)
                    @method('PATCH')
                @endif

                <div class="finance-type-group">

                    <label class="finance-type-option">
                        <input
                            type="radio"
                            name="type"
                            value="income"
                            @checked(old('type', $editingTransaction?->type ?? 'expense') === 'income')>

                        <span class="finance-type-content income-option">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12 19V5M6 11l6-6 6 6"/>
                            </svg>

                            {{ __('Income') }}
                        </span>
                    </label>


                    <label class="finance-type-option">
                        <input
                            type="radio"
                            name="type"
                            value="expense"
                            @checked(old('type', $editingTransaction?->type ?? 'expense') === 'expense')>

                        <span class="finance-type-content expense-option">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12 5v14M6 13l6 6 6-6"/>
                            </svg>

                            {{ __('Expense') }}
                        </span>
                    </label>

                </div>


                <div class="academic-field">
                    <label for="transaction-amount">{{ __('Amount (IDR)') }}</label>

                    <div class="finance-amount-input">
                        <span>Rp</span>

                        <input
                            id="transaction-amount"
                            type="number"
                            name="amount"
                            value="{{ old('amount', $editingTransaction?->amount) }}"
                            min="1"
                            step="1"
                            placeholder="0"
                            required>
                    </div>
                </div>


                <div class="academic-field">
                    <label for="transaction-description">
                        {{ __('Transaction Name') }}
                    </label>

                    <input
                        id="transaction-description"
                        type="text"
                        name="description"
                        value="{{ old('description', $editingTransaction?->description) }}"
                        placeholder="{{ __('Example: Monthly allowance') }}">
                </div>


                <div class="academic-field">
                    <label for="transaction-category">{{ __('Category') }}</label>

                    <select
                        id="transaction-category"
                        name="category"
                        required>

                        <option value="">{{ __('Choose a category') }}</option>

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
                                value="{{ __($category) }}"
                                @selected(old('category', $editingTransaction?->category) === $category)>
                                {{ __($category) }}
                            </option>

                        @endforeach

                    </select>
                </div>


                <div class="academic-field">
                    <label for="transaction-date">{{ __('Transaction Date') }}</label>

                    <input
                        id="transaction-date"
                        type="date"
                        name="transaction_date"
                        value="{{ old('transaction_date', $editingTransaction?->transaction_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                        required>
                </div>


                <div class="academic-field">
                    <label for="transaction-notes">{{ __('Notes (Optional)') }}</label>

                    <textarea
                        id="transaction-notes"
                        name="notes"
                        rows="3"
                        placeholder="{{ __('Add some details...') }}">{{ old('notes', $editingTransaction?->notes) }}</textarea>
                </div>


                <button
                    type="submit"
                    class="academic-primary-btn full-btn">
                    {{ $editingTransaction ? __('Save Transaction Changes') : __('Save Transaction') }}
                </button>

                @if ($editingTransaction)
                    <a href="{{ route('finance.index') }}" class="text-action">{{ __('Cancel editing') }}</a>
                @endif

            </form>

        </article>


        <!-- Transaction History -->
        <article class="z-panel finance-history-panel">

            <div class="z-panel-heading">
                <div>
                    <h2>{{ __('Transaction History') }}</h2>
                    <p>{{ __('Transactions recorded: :count', ['count' => $transactions->total()]) }}</p>
                </div>
            </div>

            <form action="{{ route('finance.index') }}" method="GET" class="finance-filter-form">
                <input type="search" name="search" value="{{ $search }}" placeholder="{{ __('Search transactions...') }}" aria-label="{{ __('Search transactions') }}">
                <select name="type" aria-label="{{ __('Filter transaction type') }}">
                    <option value="all" @selected($selectedType === 'all')>{{ __('All types') }}</option>
                    <option value="income" @selected($selectedType === 'income')>{{ __('Income') }}</option>
                    <option value="expense" @selected($selectedType === 'expense')>{{ __('Expense') }}</option>
                </select>
                <select name="category" aria-label="{{ __('Filter category') }}">
                    <option value="">{{ __('All categories') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected($selectedCategory === $category)>{{ __($category) }}</option>
                    @endforeach
                </select>
                <input type="month" name="month" value="{{ $selectedMonth }}" aria-label="{{ __('Filter month') }}">
                <button type="submit" class="task-update-btn">{{ __('Filter') }}</button>
                @if ($selectedType !== 'all' || $selectedCategory !== '' || $selectedMonth !== '' || $search !== '')
                    <a href="{{ route('finance.index') }}" class="text-action">{{ __('Clear') }}</a>
                @endif
            </form>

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
                                    {{ $transaction->transaction_date->translatedFormat('d M Y') }}
                                </span>
                            </div>


                            <div class="finance-transaction-amount
                                {{ $transaction->type === 'income' ? 'amount-income' : 'amount-expense' }}">

                                {{ $transaction->type === 'income' ? '+' : '-' }}Rp{{ number_format($transaction->amount, 0, ',', '.') }}

                            </div>

                            <div class="finance-item-actions">
                                <a href="{{ route('finance.index', ['edit_transaction' => $transaction->id]) }}#transaction-form" class="text-action">{{ __('Edit') }}</a>
                                <form action="{{ route('finance.transactions.destroy', $transaction) }}" method="POST" data-confirm="{{ __('Delete this transaction?') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-action delete-action">{{ __('Delete') }}</button>
                                </form>
                            </div>

                        </div>

                    @endforeach

                </div>

            @else

                <div class="academic-empty finance-empty">
                    <span class="empty-symbol">💸</span>

                    <h3>{{ __('No transactions found') }}</h3>

                    <p>
                        {{ __('No records match the current filters. Try changing or clearing your filters.') }}
                    </p>
                </div>

            @endif

            @if ($transactions->hasPages())
                <div class="finance-pagination">
                    {{ $transactions->onEachSide(1)->links() }}
                </div>
            @endif

        </article>

    </section>

</div>

@endsection