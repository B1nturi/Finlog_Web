<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-3xl text-gray-900 dark:text-gray-100 leading-tight">
            {{ 'Financial Overview' }}
        </h2>
    </x-slot>

    <div class="space-y-8"> 
        
        <!-- === Stats Grid === -->
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
            
            <!-- Card 1: Total Balance -->
            <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 overflow-hidden shadow-lg sm:rounded-xl p-5 hover:shadow-xl transition duration-300">
                <div class="flex items-center space-x-4">
                    <div class="p-3 bg-indigo-100 dark:bg-indigo-900/50 rounded-full text-indigo-600 dark:text-indigo-300">
                        <!-- Wallet Icon -->
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Balance</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">৳{{ number_format($totalBalance, 2) }}</p>
                    </div>
                </div>
            </div>

            <!-- Card 2: Monthly Income -->
            <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 overflow-hidden shadow-lg sm:rounded-xl p-5 hover:shadow-xl transition duration-300">
                <div class="flex items-center space-x-4">
                    <div class="p-3 bg-green-100 dark:bg-green-900/50 rounded-full text-green-600 dark:text-green-300">
                        <!-- Trending Up Icon -->
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Monthly Income</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">৳{{ number_format($monthlyIncome, 2) }}</p>
                    </div>
                </div>
            </div>
            
            <!-- Card 3: Monthly Expenses -->
            <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 overflow-hidden shadow-lg sm:rounded-xl p-5 hover:shadow-xl transition duration-300">
                <div class="flex items-center space-x-4">
                    <div class="p-3 bg-red-100 dark:bg-red-900/50 rounded-full text-red-600 dark:text-red-300">
                        <!-- Trending Down Icon -->
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"></path></svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Monthly Expenses</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">৳{{ number_format($monthlyExpense, 2) }}</p>
                    </div>
                </div>
            </div>

            <!-- Card 4: Savings Rate -->
            <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 overflow-hidden shadow-lg sm:rounded-xl p-5 hover:shadow-xl transition duration-300">
                <div class="flex items-center space-x-4">
                    <div class="p-3 bg-yellow-100 dark:bg-yellow-900/50 rounded-full text-yellow-600 dark:text-yellow-300">
                        <!-- Piggy Bank / Chart Icon -->
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"></path></svg>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Savings Rate</p>
                        <p class="text-2xl font-bold {{ $savingsRate >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                            {{ number_format($savingsRate, 1) }}%
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- === Balance by Account === --}}
        <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-lg dark:border-gray-700 dark:bg-gray-800">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-500 dark:text-indigo-400">Your money</p>
                    <h3 class="mt-1 text-xl font-bold text-gray-900 dark:text-gray-100">Balance by account</h3>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Total across all accounts: <span class="font-bold text-gray-900 dark:text-gray-100">৳{{ number_format($totalBalance, 2) }}</span></p>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @forelse($accounts as $account)
                    <a href="{{ route('transactions.index', ['account_id' => $account->id]) }}" class="group flex items-center justify-between gap-4 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 transition hover:border-indigo-300 hover:bg-indigo-50 dark:border-gray-700 dark:bg-gray-900/50 dark:hover:border-indigo-700 dark:hover:bg-indigo-950/30">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-600 dark:bg-indigo-900/50 dark:text-indigo-300">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                </svg>
                            </span>
                            <span class="truncate text-sm font-semibold text-gray-800 dark:text-gray-200">{{ $account->name }}</span>
                        </div>
                        <span class="shrink-0 text-base font-black text-gray-900 group-hover:text-indigo-700 dark:text-gray-100 dark:group-hover:text-indigo-300">৳{{ number_format($account->balance, 2) }}</span>
                    </a>
                @empty
                    <p class="text-sm text-gray-500 dark:text-gray-400">No accounts created yet.</p>
                @endforelse
            </div>
        </section>

        @php
            $chartWidth = 640;
            $chartHeight = 240;
            $chartMax = max(1, collect($monthlyTrend)->flatMap(fn ($month) => [$month['income'], $month['expense']])->max() * 1.15);
            $chartX = fn ($index) => 28 + ($index * (($chartWidth - 48) / max(1, count($monthlyTrend) - 1)));
            $chartY = fn ($amount) => $chartHeight - 28 - (($amount / $chartMax) * ($chartHeight - 56));
            $trendPoints = fn ($key) => collect($monthlyTrend)->values()->map(fn ($month, $index) => $chartX($index) . ',' . $chartY($month[$key]))->implode(' ');
            $expenseTotal = max(1, (float) $monthlyExpense);
        @endphp

        {{-- === Visual Insights === --}}
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1.65fr)_minmax(300px,0.85fr)]">
            <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-800">
                <div class="flex flex-col gap-2 border-b border-gray-100 px-6 py-5 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-500 dark:text-indigo-400">Cashflow rhythm</p>
                        <h3 class="mt-1 text-xl font-bold text-gray-900 dark:text-gray-100">Income vs expenses</h3>
                    </div>
                    <div class="flex items-center gap-4 text-xs font-semibold text-gray-500 dark:text-gray-400">
                        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>Income</span>
                        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span>Expenses</span>
                    </div>
                </div>
                <div class="px-4 pb-5 pt-4 sm:px-6">
                    <div class="overflow-x-auto">
                        <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" class="h-64 min-w-[560px] w-full" role="img" aria-label="Income and expenses over the last six months">
                            @foreach([0, 0.25, 0.5, 0.75, 1] as $grid)
                                <line x1="28" x2="{{ $chartWidth - 20 }}" y1="{{ $chartY($chartMax * $grid) }}" y2="{{ $chartY($chartMax * $grid) }}" stroke="currentColor" class="text-gray-100 dark:text-gray-700" stroke-width="1" />
                            @endforeach
                            <polyline points="{{ $trendPoints('income') }}" fill="none" stroke="#10b981" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                            <polyline points="{{ $trendPoints('expense') }}" fill="none" stroke="#f43f5e" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                            @foreach($monthlyTrend as $index => $month)
                                <circle cx="{{ $chartX($index) }}" cy="{{ $chartY($month['income']) }}" r="4" fill="#10b981" stroke="white" stroke-width="2" />
                                <circle cx="{{ $chartX($index) }}" cy="{{ $chartY($month['expense']) }}" r="4" fill="#f43f5e" stroke="white" stroke-width="2" />
                                <text x="{{ $chartX($index) }}" y="{{ $chartHeight - 7 }}" text-anchor="middle" class="fill-gray-400 text-[11px] dark:fill-gray-500">{{ $month['label'] }}</text>
                            @endforeach
                        </svg>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-lg dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-rose-500 dark:text-rose-400">This month</p>
                        <h3 class="mt-1 text-xl font-bold text-gray-900 dark:text-gray-100">Where money went</h3>
                    </div>
                    <div class="rounded-xl bg-rose-50 px-3 py-2 text-right dark:bg-rose-950/40">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-rose-500">Total</p>
                        <p class="text-sm font-black text-rose-600 dark:text-rose-400">৳{{ number_format($monthlyExpense, 0) }}</p>
                    </div>
                </div>
                <div class="mt-7 space-y-5">
                    @forelse($expenseBreakdown as $category => $amount)
                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
                                <span class="truncate font-semibold text-gray-700 dark:text-gray-300">{{ $category }}</span>
                                <span class="shrink-0 font-bold text-gray-900 dark:text-gray-100">৳{{ number_format($amount, 0) }}</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                                <div class="h-full rounded-full bg-rose-500" style="width: {{ min(100, ($amount / $expenseTotal) * 100) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <div class="flex min-h-40 items-center justify-center rounded-xl border border-dashed border-gray-200 text-sm text-gray-400 dark:border-gray-700 dark:text-gray-500">
                            No expenses recorded this month.
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        <!-- === Main Content: Recent Activity === -->
        <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 overflow-hidden shadow-lg sm:rounded-xl">
            <div class="p-8">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-bold text-gray-900 dark:text-gray-100">Recent Transactions</h3>
                    <a href="{{ route('transactions.index') }}" class="text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-800">View All &rarr;</a>
                </div>

                @if($recentTransactions->isEmpty())
                    <p class="text-gray-500 dark:text-gray-400">No transactions found.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700/50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Category</th>
                                    <th class="px-6 py-3 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Account</th>
                                    <th class="px-6 py-3 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach($recentTransactions as $transaction)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/25 transition">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">
                                            {{ $transaction->transaction_date->format('d M, Y') }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                                {{ $transaction->category->name ?? 'Uncategorized' }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">
                                            {{ $transaction->account->name ?? 'Unknown' }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right">
                                            @php
                                                $typeName = strtolower($transaction->transactionType?->name ?? '');
                                                $colorClass = match($typeName) {
                                                    'income' => 'text-green-600 dark:text-green-400',
                                                    'expense' => 'text-red-600 dark:text-red-400',
                                                    'transfer' => 'text-blue-600 dark:text-blue-400',
                                                    default => 'text-gray-600'
                                                };
                                                $sign = $typeName === 'expense' ? '-' : '+';
                                                if($typeName === 'transfer') $sign = '';
                                            @endphp
                                            <span class="text-sm font-bold {{ $colorClass }}">
                                                {{ $sign }}৳{{ number_format($transaction->amount, 2) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>