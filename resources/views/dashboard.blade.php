<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                    {{ __('Financial Overview') }}
                </h1>
                <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Welcome back, <span class="font-semibold text-gray-700 dark:text-gray-300">{{ Auth::user()->name }}</span>. Here is your current financial pulse.
                </p>
            </div>
            
            <div class="flex items-center gap-3">
                <a href="{{ route('transactions.index', ['open_create' => 1]) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white rounded-xl text-xs sm:text-sm font-semibold shadow-md shadow-indigo-600/20 hover:shadow-lg hover:shadow-indigo-600/30 transition-all duration-200">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                    <span>Record Transaction</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6 sm:space-y-8"> 
        
        {{-- SaaS Plan Pulse Card --}}
        @php
            $dashboardPlan = Auth::user()->currentPlan();
            $planLimitService = app(\App\Services\PlanLimitService::class);
            $dashboardUsage = $planLimitService->getUsage(Auth::user());
        @endphp
        <div class="bg-gradient-to-r from-indigo-900 via-indigo-800 to-violet-900 rounded-3xl p-5 sm:p-6 text-white shadow-lg relative overflow-hidden">
            <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-white/5 rounded-full blur-xl pointer-events-none"></div>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 relative z-10">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-white/10 backdrop-blur-md flex items-center justify-center text-white shrink-0 shadow-inner">
                        <svg class="w-5 h-5 text-indigo-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-indigo-200">Plan Tier:</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-white/20 text-white backdrop-blur-sm">
                                {{ $dashboardPlan->name }}
                            </span>
                            @if($dashboardPlan->isFree())
                                <span class="text-[11px] text-indigo-300">(Free Tier)</span>
                            @else
                                <span class="text-[11px] text-emerald-300 font-semibold">&bull; Active Subscriber</span>
                            @endif
                        </div>
                        <p class="text-xs text-indigo-100/80 mt-1">
                            Monthly transactions: <strong class="text-white">{{ $dashboardUsage['transactions']['used'] }}</strong> / {{ $dashboardUsage['transactions']['unlimited'] ? 'Unlimited' : $dashboardUsage['transactions']['max'] }} &bull; 
                            Accounts: <strong class="text-white">{{ $dashboardUsage['accounts']['used'] }}</strong> / {{ $dashboardUsage['accounts']['unlimited'] ? 'Unlimited' : $dashboardUsage['accounts']['max'] }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <a href="{{ route('subscription.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white text-indigo-900 hover:bg-indigo-50 font-bold text-xs shadow-md transition">
                        <span>{{ $dashboardPlan->isFree() ? 'Upgrade Plan' : 'Manage Subscription' }}</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                    </a>
                </div>
            </div>
        </div>

        <!-- === 4 KPI Stats Grid (2 cols on mobile, 4 on desktop) === -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
            
            <!-- Card 1: Total Balance -->
            <div class="group bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm hover:shadow-md transition-all duration-200">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Balance</span>
                    <div class="p-2 sm:p-2.5 bg-indigo-50 dark:bg-indigo-950/60 rounded-xl text-indigo-600 dark:text-indigo-400 group-hover:scale-105 transition-transform">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                        </svg>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-lg sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                        ৳{{ number_format($totalBalance, 2) }}
                    </p>
                    <p class="text-[11px] sm:text-xs text-indigo-600 dark:text-indigo-400 font-medium">
                        Across {{ $activeAccounts }} active {{ $activeAccounts === 1 ? 'account' : 'accounts' }}
                    </p>
                </div>
            </div>

            <!-- Card 2: Monthly Income -->
            <div class="group bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm hover:shadow-md transition-all duration-200">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Monthly Income</span>
                    <div class="p-2 sm:p-2.5 bg-emerald-50 dark:bg-emerald-950/60 rounded-xl text-emerald-600 dark:text-emerald-400 group-hover:scale-105 transition-transform">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                        </svg>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-lg sm:text-2xl font-black text-emerald-600 dark:text-emerald-400 tracking-tight truncate">
                        ৳{{ number_format($monthlyIncome, 2) }}
                    </p>
                    <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 font-medium">
                        Earned this month
                    </p>
                </div>
            </div>
            
            <!-- Card 3: Monthly Expenses -->
            <div class="group bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm hover:shadow-md transition-all duration-200">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Monthly Expenses</span>
                    <div class="p-2 sm:p-2.5 bg-rose-50 dark:bg-rose-950/60 rounded-xl text-rose-600 dark:text-rose-400 group-hover:scale-105 transition-transform">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"></path>
                        </svg>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-lg sm:text-2xl font-black text-rose-600 dark:text-rose-400 tracking-tight truncate">
                        ৳{{ number_format($monthlyExpense, 2) }}
                    </p>
                    <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 font-medium">
                        Spent this month
                    </p>
                </div>
            </div>

            <!-- Card 4: Savings Rate -->
            <div class="group bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm hover:shadow-md transition-all duration-200">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Savings Rate</span>
                    <div class="p-2 sm:p-2.5 bg-amber-50 dark:bg-amber-950/60 rounded-xl text-amber-600 dark:text-amber-400 group-hover:scale-105 transition-transform">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"></path>
                        </svg>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-lg sm:text-2xl font-black {{ $savingsRate >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} tracking-tight truncate">
                        {{ number_format($savingsRate, 1) }}%
                    </p>
                    <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 font-medium truncate">
                        Net: {{ ($monthlyIncome - $monthlyExpense) >= 0 ? '+' : '' }}৳{{ number_format($monthlyIncome - $monthlyExpense, 0) }}
                    </p>
                </div>
            </div>
        </div>

        {{-- === Command Center Grid: Balanced 2 Columns on Desktop, Clean Stack on Mobile === --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 xl:gap-8 items-start">
            
            {{-- ===== Left / Primary Column (Chart + Recent Transactions) ===== --}}
            <div class="lg:col-span-7 xl:col-span-8 space-y-6">

                @php
                    $chartWidth = 640;
                    $chartHeight = 240;
                    $chartMax = max(1, collect($monthlyTrend)->flatMap(fn ($month) => [$month['income'], $month['expense']])->max() * 1.15);
                    $chartX = fn ($index) => 28 + ($index * (($chartWidth - 48) / max(1, count($monthlyTrend) - 1)));
                    $chartY = fn ($amount) => $chartHeight - 28 - (($amount / $chartMax) * ($chartHeight - 56));
                    $trendPoints = fn ($key) => collect($monthlyTrend)->values()->map(fn ($month, $index) => $chartX($index) . ',' . $chartY($month[$key]))->implode(' ');
                    $expenseTotal = max(1, (float) $monthlyExpense);
                @endphp

                <!-- 1. Cashflow Rhythm Chart -->
                <section class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-5 sm:p-6 shadow-sm overflow-hidden">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/70">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Cashflow Rhythm</span>
                            <h3 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white mt-0.5">Income vs Expenses (6 Months)</h3>
                        </div>
                        <div class="flex items-center gap-4 text-xs font-semibold">
                            <span class="inline-flex items-center gap-1.5 text-gray-600 dark:text-gray-300">
                                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span> Income
                            </span>
                            <span class="inline-flex items-center gap-1.5 text-gray-600 dark:text-gray-300">
                                <span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span> Expenses
                            </span>
                        </div>
                    </div>
                    
                    {{-- Fluid Responsive SVG (scales automatically on mobile without horizontal scroll) --}}
                    <div class="pt-4 w-full">
                        <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" class="w-full h-auto max-h-72 overflow-visible" role="img" aria-label="Income and expenses trend over the last six months">
                            @foreach([0, 0.25, 0.5, 0.75, 1] as $grid)
                                <line x1="28" x2="{{ $chartWidth - 20 }}" y1="{{ $chartY($chartMax * $grid) }}" y2="{{ $chartY($chartMax * $grid) }}" stroke="currentColor" class="text-gray-100 dark:text-gray-700/60" stroke-width="1" />
                            @endforeach
                            <polyline points="{{ $trendPoints('income') }}" fill="none" stroke="#10b981" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                            <polyline points="{{ $trendPoints('expense') }}" fill="none" stroke="#f43f5e" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
                            @foreach($monthlyTrend as $index => $month)
                                <circle cx="{{ $chartX($index) }}" cy="{{ $chartY($month['income']) }}" r="4" fill="#10b981" stroke="white" stroke-width="2" class="dark:stroke-gray-800" />
                                <circle cx="{{ $chartX($index) }}" cy="{{ $chartY($month['expense']) }}" r="4" fill="#f43f5e" stroke="white" stroke-width="2" class="dark:stroke-gray-800" />
                                <text x="{{ $chartX($index) }}" y="{{ $chartHeight - 7 }}" text-anchor="middle" class="fill-gray-400 dark:fill-gray-500 text-[11px] font-medium">{{ $month['label'] }}</text>
                            @endforeach
                        </svg>
                    </div>
                </section>

                <!-- 2. Recent Transactions Section -->
                <section class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl shadow-sm overflow-hidden">
                    <div class="p-5 sm:p-6 border-b border-gray-100 dark:border-gray-700/70 flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Activity</span>
                            <h3 class="text-lg sm:text-xl font-bold text-gray-900 dark:text-white mt-0.5">Recent Transactions</h3>
                        </div>
                        <div class="flex items-center gap-3">
                            <a href="{{ route('transactions.index') }}" class="text-xs sm:text-sm font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 transition">
                                View All &rarr;
                            </a>
                        </div>
                    </div>

                    @if($recentTransactions->isEmpty())
                        <div class="p-8 text-center">
                            <div class="w-12 h-12 rounded-full bg-gray-100 dark:bg-gray-700/60 flex items-center justify-center text-gray-400 mx-auto mb-2">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            </div>
                            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">No transactions recorded yet</p>
                            <p class="text-xs text-gray-400 mt-0.5">Click the "Record Transaction" button to get started.</p>
                        </div>
                    @else
                        {{-- Desktop Table View --}}
                        <div class="hidden sm:block overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700/60">
                                <thead class="bg-gray-50/70 dark:bg-gray-900/30">
                                    <tr>
                                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Category</th>
                                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Account</th>
                                        <th class="px-6 py-3.5 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Amount</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 bg-white dark:bg-gray-800">
                                    @foreach($recentTransactions as $transaction)
                                        @php
                                            $typeName = strtolower($transaction->transactionType?->name ?? '');
                                            $colorClass = match($typeName) {
                                                'income' => 'text-emerald-600 dark:text-emerald-400',
                                                'expense' => 'text-rose-600 dark:text-rose-400',
                                                'transfer' => 'text-sky-600 dark:text-sky-400',
                                                default => 'text-gray-600 dark:text-gray-400'
                                            };
                                            $dotClass = match($typeName) {
                                                'income' => 'bg-emerald-500',
                                                'expense' => 'bg-rose-500',
                                                'transfer' => 'bg-sky-500',
                                                default => 'bg-indigo-500'
                                            };
                                            $sign = $typeName === 'expense' ? '-' : ($typeName === 'income' ? '+' : '');
                                        @endphp
                                        <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-700/20 transition">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">
                                                <div class="flex items-center gap-2">
                                                    <span class="w-2 h-2 rounded-full {{ $dotClass }}"></span>
                                                    <span>{{ $transaction->transaction_date->format('M d, Y') }}</span>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                                    {{ $transaction->category->name ?? ($typeName === 'transfer' ? 'Transfer' : 'Uncategorized') }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs bg-gray-100 dark:bg-gray-700 font-medium">
                                                    {{ $transaction->account->name ?? 'Unknown' }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                                <span class="text-sm font-black {{ $colorClass }}">
                                                    {{ $sign }}৳{{ number_format($transaction->amount, 2) }}
                                                </span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Mobile Cards View (eliminates horizontal scroll on phones) --}}
                        <div class="sm:hidden divide-y divide-gray-100 dark:divide-gray-700/60">
                            @foreach($recentTransactions as $transaction)
                                @php
                                    $typeName = strtolower($transaction->transactionType?->name ?? '');
                                    $colorClass = match($typeName) {
                                        'income' => 'text-emerald-600 dark:text-emerald-400',
                                        'expense' => 'text-rose-600 dark:text-rose-400',
                                        'transfer' => 'text-sky-600 dark:text-sky-400',
                                        default => 'text-gray-600'
                                    };
                                    $bgClass = match($typeName) {
                                        'income' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-300',
                                        'expense' => 'bg-rose-50 text-rose-600 dark:bg-rose-950/60 dark:text-rose-300',
                                        'transfer' => 'bg-sky-50 text-sky-600 dark:bg-sky-950/60 dark:text-sky-300',
                                        default => 'bg-indigo-50 text-indigo-600'
                                    };
                                    $sign = $typeName === 'expense' ? '-' : ($typeName === 'income' ? '+' : '');
                                @endphp
                                <div class="p-4 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-10 h-10 rounded-xl {{ $bgClass }} flex items-center justify-center shrink-0">
                                            @if($typeName === 'income')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path></svg>
                                            @elseif($typeName === 'expense')
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"></path></svg>
                                            @else
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-bold text-sm text-gray-900 dark:text-white truncate">
                                                {{ $transaction->category->name ?? ($typeName === 'transfer' ? 'Transfer' : 'Uncategorized') }}
                                            </p>
                                            <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                                <span>{{ $transaction->transaction_date->format('M d') }}</span>
                                                <span>•</span>
                                                <span class="truncate">{{ $transaction->account->name ?? 'Account' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <span class="font-black text-sm {{ $colorClass }}">
                                            {{ $sign }}৳{{ number_format($transaction->amount, 2) }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

            </div>

            {{-- ===== Right / Secondary Column (Wallets & Accounts + Breakdown + Quick Shortcuts) ===== --}}
            <div class="lg:col-span-5 xl:col-span-4 space-y-6">

                <!-- 1. Quick Shortcuts Bar -->
                <div class="bg-gradient-to-br from-indigo-900 via-indigo-800 to-indigo-950 text-white rounded-2xl p-5 shadow-md">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-indigo-200">Quick Actions</span>
                        <span class="text-[10px] bg-indigo-500/30 text-indigo-200 px-2 py-0.5 rounded-full font-semibold">Shortcuts</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <a href="{{ route('transactions.index', ['open_create' => 1]) }}" class="flex items-center gap-2 p-2.5 rounded-xl bg-white/10 hover:bg-white/20 backdrop-blur transition text-xs font-bold text-white">
                            <span class="w-6 h-6 rounded-lg bg-indigo-500/50 flex items-center justify-center text-white">+</span>
                            <span>Add Entry</span>
                        </a>
                        <a href="{{ route('transactions.debt-loans') }}" class="flex items-center gap-2 p-2.5 rounded-xl bg-white/10 hover:bg-white/20 backdrop-blur transition text-xs font-bold text-white">
                            <span class="w-6 h-6 rounded-lg bg-amber-500/50 flex items-center justify-center text-white">🤝</span>
                            <span>Debt / Loans</span>
                        </a>
                        <a href="{{ route('accounts.index') }}" class="flex items-center gap-2 p-2.5 rounded-xl bg-white/10 hover:bg-white/20 backdrop-blur transition text-xs font-bold text-white">
                            <span class="w-6 h-6 rounded-lg bg-emerald-500/50 flex items-center justify-center text-white">💳</span>
                            <span>Accounts</span>
                        </a>
                        <a href="{{ route('contacts.index') }}" class="flex items-center gap-2 p-2.5 rounded-xl bg-white/10 hover:bg-white/20 backdrop-blur transition text-xs font-bold text-white">
                            <span class="w-6 h-6 rounded-lg bg-sky-500/50 flex items-center justify-center text-white">👥</span>
                            <span>Contacts</span>
                        </a>
                    </div>
                </div>

                <!-- 2. Balance by Account (Wallets) -->
                <section class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-5 sm:p-6 shadow-sm">
                    <div class="flex items-start justify-between gap-2 mb-4">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Wallets & Accounts</span>
                            <h3 class="text-lg font-bold text-gray-900 dark:text-white mt-0.5">Balance by Account</h3>
                        </div>
                        <a href="{{ route('accounts.index') }}" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800">
                            Manage &rarr;
                        </a>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($accounts as $account)
                            <a href="{{ route('transactions.index', ['account_id' => $account->id]) }}"
                               class="group flex items-center justify-between gap-3 p-3 rounded-xl border border-gray-200/70 dark:border-gray-700/70 bg-gray-50/60 dark:bg-gray-900/40 hover:border-indigo-300 dark:hover:border-indigo-600 hover:bg-indigo-50/50 dark:hover:bg-indigo-950/20 transition-all duration-150">
                                <div class="flex min-w-0 items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-indigo-100 dark:bg-indigo-900/60 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
                                        <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-gray-800 dark:text-gray-200">{{ $account->name }}</p>
                                        @if($account->exclude_from_total)
                                            <span class="text-[10px] text-amber-600 dark:text-amber-400 font-medium">Excluded from net</span>
                                        @endif
                                    </div>
                                </div>
                                <span class="shrink-0 text-sm font-black text-gray-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400">
                                    ৳{{ number_format($account->balance, 2) }}
                                </span>
                            </a>
                        @empty
                            <p class="text-sm text-gray-400 py-3 text-center">No accounts created yet.</p>
                        @endforelse
                    </div>
                </section>

                <!-- 3. Where Money Went (Expense Breakdown) -->
                <section class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-5 sm:p-6 shadow-sm">
                    <div class="flex items-start justify-between gap-3 mb-5">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-rose-500">Spending Distribution</span>
                            <h3 class="text-lg font-bold text-gray-900 dark:text-white mt-0.5">Where Money Went</h3>
                        </div>
                        <div class="rounded-xl bg-rose-50 dark:bg-rose-950/40 px-3 py-1.5 text-right">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-rose-500">This Month</span>
                            <p class="text-xs font-black text-rose-600 dark:text-rose-400">৳{{ number_format($monthlyExpense, 0) }}</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        @forelse($expenseBreakdown as $category => $amount)
                            <div>
                                <div class="mb-1.5 flex items-center justify-between text-xs">
                                    <span class="truncate font-semibold text-gray-700 dark:text-gray-300">{{ $category }}</span>
                                    <span class="shrink-0 font-bold text-gray-900 dark:text-white">৳{{ number_format($amount, 0) }} ({{ round(($amount / $expenseTotal) * 100) }}%)</span>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                                    <div class="h-full rounded-full bg-gradient-to-r from-rose-500 to-amber-500 transition-all duration-500" style="width: {{ min(100, ($amount / $expenseTotal) * 100) }}%"></div>
                                </div>
                            </div>
                        @empty
                            <div class="flex min-h-32 items-center justify-center rounded-xl border border-dashed border-gray-200 dark:border-gray-700 text-xs text-gray-400">
                                No expenses recorded this month.
                            </div>
                        @endforelse
                    </div>
                </section>

            </div>

        </div>

    </div>
</x-app-layout>
