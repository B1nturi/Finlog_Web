<div class="bg-white dark:bg-gray-800/90 rounded-2xl border border-gray-200/80 dark:border-gray-700/80 p-5 sm:p-6 shadow-xs"
    x-data="{ guideTab: 'types' }">
    
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-gray-200 dark:border-gray-700 gap-3">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200 dark:border-indigo-800 flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5s3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18s-3.332.477-4.5 1.253"></path>
                </svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">
                    Unified Reference Guide & Data Dictionary
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Rules for all 7 transaction types, click-to-copy directories, and template specifications.
                </p>
            </div>
        </div>

        <div class="inline-flex flex-wrap p-1 bg-gray-100 dark:bg-gray-900/60 rounded-xl text-xs font-semibold border border-gray-200/80 dark:border-gray-700/60">
            <button type="button" @click="guideTab = 'types'" :class="guideTab === 'types' ? 'bg-indigo-600 text-white shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1.5 rounded-lg transition">All 7 Types & Rules</button>
            <button type="button" @click="guideTab = 'categories'" :class="guideTab === 'categories' ? 'bg-indigo-600 text-white shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1.5 rounded-lg transition">Categories</button>
            <button type="button" @click="guideTab = 'contacts'" :class="guideTab === 'contacts' ? 'bg-indigo-600 text-white shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1.5 rounded-lg transition">Contacts</button>
            <button type="button" @click="guideTab = 'accounts'" :class="guideTab === 'accounts' ? 'bg-indigo-600 text-white shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1.5 rounded-lg transition">Accounts</button>
            <button type="button" @click="guideTab = 'samples'" :class="guideTab === 'samples' ? 'bg-indigo-600 text-white shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1.5 rounded-lg transition">Sample Rows</button>
        </div>
    </div>

    {{-- Guide Tab 1: All 7 Types & Rules --}}
    <div x-show="guideTab === 'types'" class="pt-4 space-y-4">
        {{-- Section 1: Standard Transactions --}}
        <div>
            <div class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                <span>Standard Financial Transactions</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="bg-gray-50/50 dark:bg-gray-900/40 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-bold text-gray-900 dark:text-gray-100 text-xs">Expense</span>
                        <span class="text-[10px] font-bold text-rose-700 dark:text-rose-400 bg-rose-500/10 px-2 py-0.5 rounded">Subtracts (-)</span>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-2">Money spent for purchases, bills, and operating costs.</p>
                    <div class="text-[11px] space-y-0.5">
                        <div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account, category (Expense), amount, date</div>
                        <div class="text-gray-400"><strong class="text-gray-500">Empty:</strong> to_account, contact</div>
                    </div>
                </div>

                <div class="bg-gray-50/50 dark:bg-gray-900/40 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-bold text-gray-900 dark:text-gray-100 text-xs">Income</span>
                        <span class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded">Adds (+)</span>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-2">Money received from salary, earnings, sales, or profits.</p>
                    <div class="text-[11px] space-y-0.5">
                        <div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account, category (Income), amount, date</div>
                        <div class="text-gray-400"><strong class="text-gray-500">Empty:</strong> to_account, contact</div>
                    </div>
                </div>

                <div class="bg-gray-50/50 dark:bg-gray-900/40 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-bold text-gray-900 dark:text-gray-100 text-xs">Transfer</span>
                        <span class="text-[10px] font-bold text-indigo-700 dark:text-indigo-400 bg-indigo-500/10 px-2 py-0.5 rounded">Rebalancing</span>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-2">Transferring money between two of your own accounts.</p>
                    <div class="text-[11px] space-y-0.5">
                        <div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account (From), to_account (To), amount, date</div>
                        <div class="text-gray-400"><strong class="text-gray-500">Empty:</strong> category, contact</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 2: Debt & Loans --}}
        <div>
            <div class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                <span>Debt & Loan Records (With Contacts)</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="bg-gray-50/50 dark:bg-gray-900/40 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-bold text-gray-900 dark:text-gray-100 text-xs">Borrow</span>
                        <span class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 bg-emerald-500/10 px-1.5 py-0.5 rounded">+ In (Payable)</span>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">Take funds from contact. Creates payable liability.</p>
                    <div class="text-[11px]"><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account, contact, amount, date</div>
                </div>

                <div class="bg-gray-50/50 dark:bg-gray-900/40 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-bold text-gray-900 dark:text-gray-100 text-xs">Lend</span>
                        <span class="text-[10px] font-bold text-rose-700 dark:text-rose-400 bg-rose-500/10 px-1.5 py-0.5 rounded">- Out (Receivable)</span>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">Lend money to contact. Creates receivable asset.</p>
                    <div class="text-[11px]"><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account, contact, amount, date</div>
                </div>

                <div class="bg-gray-50/50 dark:bg-gray-900/40 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-bold text-gray-900 dark:text-gray-100 text-xs">Repay</span>
                        <span class="text-[10px] font-bold text-blue-700 dark:text-blue-400 bg-blue-500/10 px-1.5 py-0.5 rounded">- Out (Settles Debt)</span>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">Pay back money borrowed. Settles payable balance.</p>
                    <div class="text-[11px]"><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account, contact, amount, date</div>
                </div>

                <div class="bg-gray-50/50 dark:bg-gray-900/40 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-bold text-gray-900 dark:text-gray-100 text-xs">Collect</span>
                        <span class="text-[10px] font-bold text-teal-700 dark:text-teal-400 bg-teal-500/10 px-1.5 py-0.5 rounded">+ In (Settles Loan)</span>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">Receive repayment for money lent. Settles receivable.</p>
                    <div class="text-[11px]"><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account, contact, amount, date</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Guide Tab 2: Categories --}}
    <div x-show="guideTab === 'categories'" class="pt-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-gray-50/50 dark:bg-gray-900/40 rounded-xl p-4 border border-rose-200/60 dark:border-rose-900/40">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold text-rose-600 dark:text-rose-400 uppercase tracking-wide flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>Expense Categories (Click to copy)
                    </span>
                </div>
                <div class="flex flex-wrap gap-1.5 max-h-56 overflow-y-auto pr-1">
                    @php
                        $expenseCats = $categories->where('type', 'Expense');
                        $hasExpense = false;
                    @endphp
                    @foreach($expenseCats as $parent)
                        @if($parent->children->where('type', 'Expense')->isNotEmpty())
                            @foreach($parent->children->where('type', 'Expense') as $child)
                                @php $hasExpense = true; @endphp
                                <button type="button" @click="copyText('{{ addslashes($child->name) }}')" title="Click to copy: {{ $child->name }}"
                                    class="inline-flex items-center gap-1 text-[11px] font-medium px-2.5 py-1 rounded-lg bg-rose-500/10 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200/80 dark:border-rose-800/60 hover:bg-rose-500/20 transition">
                                    <span class="text-gray-400 dark:text-gray-500 text-[10px]">{{ $parent->name }} &rsaquo;</span>
                                    <span>{{ $child->name }}</span>
                                    <span x-show="copyFeedback === '{{ addslashes($child->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span>
                                </button>
                            @endforeach
                        @else
                            @php $hasExpense = true; @endphp
                            <button type="button" @click="copyText('{{ addslashes($parent->name) }}')" title="Click to copy: {{ $parent->name }}"
                                class="inline-flex items-center gap-1 text-[11px] font-medium px-2.5 py-1 rounded-lg bg-rose-500/10 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200/80 dark:border-rose-800/60 hover:bg-rose-500/20 transition">
                                <span>{{ $parent->name }}</span>
                                <span x-show="copyFeedback === '{{ addslashes($parent->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span>
                            </button>
                        @endif
                    @endforeach
                    @if(!$hasExpense)
                        <span class="text-xs text-gray-400 italic">No expense categories found</span>
                    @endif
                </div>
            </div>

            <div class="bg-gray-50/50 dark:bg-gray-900/40 rounded-xl p-4 border border-emerald-200/60 dark:border-emerald-900/40">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wide flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>Income Categories (Click to copy)
                    </span>
                </div>
                <div class="flex flex-wrap gap-1.5 max-h-56 overflow-y-auto pr-1">
                    @php
                        $incomeCats = $categories->where('type', 'Income');
                        $hasIncome = false;
                    @endphp
                    @foreach($incomeCats as $parent)
                        @if($parent->children->where('type', 'Income')->isNotEmpty())
                            @foreach($parent->children->where('type', 'Income') as $child)
                                @php $hasIncome = true; @endphp
                                <button type="button" @click="copyText('{{ addslashes($child->name) }}')" title="Click to copy: {{ $child->name }}"
                                    class="inline-flex items-center gap-1 text-[11px] font-medium px-2.5 py-1 rounded-lg bg-emerald-500/10 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/60 hover:bg-emerald-500/20 transition">
                                    <span class="text-gray-400 dark:text-gray-500 text-[10px]">{{ $parent->name }} &rsaquo;</span>
                                    <span>{{ $child->name }}</span>
                                    <span x-show="copyFeedback === '{{ addslashes($child->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span>
                                </button>
                            @endforeach
                        @else
                            @php $hasIncome = true; @endphp
                            <button type="button" @click="copyText('{{ addslashes($parent->name) }}')" title="Click to copy: {{ $parent->name }}"
                                class="inline-flex items-center gap-1 text-[11px] font-medium px-2.5 py-1 rounded-lg bg-emerald-500/10 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/60 hover:bg-emerald-500/20 transition">
                                <span>{{ $parent->name }}</span>
                                <span x-show="copyFeedback === '{{ addslashes($parent->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span>
                            </button>
                        @endif
                    @endforeach
                    @if(!$hasIncome)
                        <span class="text-xs text-gray-400 italic">No income categories found</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Guide Tab 3: Contacts --}}
    <div x-show="guideTab === 'contacts'" class="pt-4">
        <div class="bg-gray-50/50 dark:bg-gray-900/40 p-4 rounded-xl border border-gray-200/80 dark:border-gray-700/80">
            <div class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wide mb-3">
                Your Contacts Directory (Used for Borrow, Lend, Repay, Collect)
            </div>
            <div class="flex flex-wrap gap-2 max-h-56 overflow-y-auto">
                @forelse($contacts as $cnt)
                    <button type="button" @click="copyText('{{ addslashes($cnt->name) }}')" title="Click to copy: {{ $cnt->name }}"
                        class="inline-flex items-center gap-1.5 text-xs font-medium px-3 py-1.5 rounded-xl bg-gray-200/70 dark:bg-gray-700/80 text-gray-800 dark:text-gray-200 border border-gray-300/50 dark:border-gray-600 hover:bg-gray-300/70 transition">
                        <span>{{ $cnt->name }}</span>
                        @if($cnt->phone)
                            <span class="text-[10px] text-gray-400">({{ $cnt->phone }})</span>
                        @endif
                        <span x-show="copyFeedback === '{{ addslashes($cnt->name) }}'" class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1.5 py-0.5 rounded">Copied!</span>
                    </button>
                @empty
                    <span class="text-xs text-gray-400 italic">No contacts created yet. Create contacts under Setup &rsaquo; Contacts.</span>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Guide Tab 4: Accounts --}}
    <div x-show="guideTab === 'accounts'" class="pt-4">
        <div class="bg-gray-50/50 dark:bg-gray-900/40 p-4 rounded-xl border border-gray-200/80 dark:border-gray-700/80">
            <div class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wide mb-3">
                Your Accounts (Click to copy exact spelling)
            </div>
            <div class="flex flex-wrap gap-2 max-h-56 overflow-y-auto">
                @forelse($accounts as $acc)
                    <button type="button" @click="copyText('{{ addslashes($acc->name) }}')" title="Click to copy: {{ $acc->name }}"
                        class="inline-flex items-center gap-1.5 text-xs font-medium px-3 py-1.5 rounded-xl bg-gray-200/70 dark:bg-gray-700/80 text-gray-800 dark:text-gray-200 border border-gray-300/50 dark:border-gray-600 hover:bg-gray-300/70 transition">
                        <span>{{ $acc->name }}</span>
                        <span class="text-[10px] text-gray-400">({{ $acc->type }})</span>
                        <span x-show="copyFeedback === '{{ addslashes($acc->name) }}'" class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1.5 py-0.5 rounded">Copied!</span>
                    </button>
                @empty
                    <span class="text-xs text-gray-400 italic">No accounts created yet.</span>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Guide Tab 5: Sample Rows for All 7 Types --}}
    <div x-show="guideTab === 'samples'" class="pt-4">
        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700/80">
            <table class="min-w-full text-xs">
                <thead class="bg-gray-100 dark:bg-gray-800/90 text-left text-gray-600 dark:text-gray-300 font-bold uppercase tracking-wider text-[10px]">
                    <tr>
                        <th class="px-3 py-2.5">transaction_type</th>
                        <th class="px-3 py-2.5">account</th>
                        <th class="px-3 py-2.5">to_account</th>
                        <th class="px-3 py-2.5">category</th>
                        <th class="px-3 py-2.5">contact</th>
                        <th class="px-3 py-2.5">amount</th>
                        <th class="px-3 py-2.5">transaction_date</th>
                        <th class="px-3 py-2.5">notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200/60 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300 bg-gray-50/50 dark:bg-gray-900/60">
                    <tr>
                        <td class="px-3 py-2 font-bold text-rose-600 dark:text-rose-400">Expense</td>
                        <td class="px-3 py-2">{{ $accounts->first()?->name ?? 'Cash' }}</td>
                        <td class="px-3 py-2 text-gray-400">—</td>
                        <td class="px-3 py-2">{{ $categories->where('type', 'Expense')->first()?->children->first()?->name ?? 'Groceries' }}</td>
                        <td class="px-3 py-2 text-gray-400">—</td>
                        <td class="px-3 py-2 font-mono">45.00</td>
                        <td class="px-3 py-2 font-mono">{{ date('Y-m-d') }}</td>
                        <td class="px-3 py-2 text-gray-500">Supermarket shopping</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-bold text-emerald-600 dark:text-emerald-400">Income</td>
                        <td class="px-3 py-2">{{ $accounts->first()?->name ?? 'Bank Account' }}</td>
                        <td class="px-3 py-2 text-gray-400">—</td>
                        <td class="px-3 py-2">{{ $categories->where('type', 'Income')->first()?->name ?? 'Salary' }}</td>
                        <td class="px-3 py-2 text-gray-400">—</td>
                        <td class="px-3 py-2 font-mono">2500.00</td>
                        <td class="px-3 py-2 font-mono">{{ date('Y-m-d') }}</td>
                        <td class="px-3 py-2 text-gray-500">Monthly compensation</td>
                    </tr>
                    @if($accounts->count() >= 2)
                    <tr>
                        <td class="px-3 py-2 font-bold text-indigo-600 dark:text-indigo-400">Transfer</td>
                        <td class="px-3 py-2">{{ $accounts[0]->name }}</td>
                        <td class="px-3 py-2">{{ $accounts[1]->name }}</td>
                        <td class="px-3 py-2 text-gray-400">—</td>
                        <td class="px-3 py-2 text-gray-400">—</td>
                        <td class="px-3 py-2 font-mono">100.00</td>
                        <td class="px-3 py-2 font-mono">{{ date('Y-m-d') }}</td>
                        <td class="px-3 py-2 text-gray-500">Rebalance accounts</td>
                    </tr>
                    @endif
                    <tr>
                        <td class="px-3 py-2 font-bold text-amber-600 dark:text-amber-400">Borrow</td>
                        <td class="px-3 py-2">{{ $accounts->first()?->name ?? 'Bank Account' }}</td>
                        <td class="px-3 py-2 text-gray-400">—</td>
                        <td class="px-3 py-2 text-gray-400">—</td>
                        <td class="px-3 py-2">{{ $contacts->first()?->name ?? 'John Doe' }}</td>
                        <td class="px-3 py-2 font-mono">500.00</td>
                        <td class="px-3 py-2 font-mono">{{ date('Y-m-d') }}</td>
                        <td class="px-3 py-2 text-gray-500">Emergency fund borrow</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-bold text-purple-600 dark:text-purple-400">Lend</td>
                        <td class="px-3 py-2">{{ $accounts->first()?->name ?? 'Cash' }}</td>
                        <td class="px-3 py-2 text-gray-400">—</td>
                        <td class="px-3 py-2 text-gray-400">—</td>
                        <td class="px-3 py-2">{{ $contacts->first()?->name ?? 'John Doe' }}</td>
                        <td class="px-3 py-2 font-mono">200.00</td>
                        <td class="px-3 py-2 font-mono">{{ date('Y-m-d') }}</td>
                        <td class="px-3 py-2 text-gray-500">Loan to partner</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-bold text-blue-600 dark:text-blue-400">Repay</td>
                        <td class="px-3 py-2">{{ $accounts->first()?->name ?? 'Bank Account' }}</td>
                        <td class="px-3 py-2 text-gray-400">—</td>
                        <td class="px-3 py-2 text-gray-400">—</td>
                        <td class="px-3 py-2">{{ $contacts->first()?->name ?? 'John Doe' }}</td>
                        <td class="px-3 py-2 font-mono">500.00</td>
                        <td class="px-3 py-2 font-mono">{{ date('Y-m-d') }}</td>
                        <td class="px-3 py-2 text-gray-500">Settled borrow debt</td>
                    </tr>
                    <tr>
                        <td class="px-3 py-2 font-bold text-teal-600 dark:text-teal-400">Collect</td>
                        <td class="px-3 py-2">{{ $accounts->first()?->name ?? 'Cash' }}</td>
                        <td class="px-3 py-2 text-gray-400">—</td>
                        <td class="px-3 py-2 text-gray-400">—</td>
                        <td class="px-3 py-2">{{ $contacts->first()?->name ?? 'John Doe' }}</td>
                        <td class="px-3 py-2 font-mono">200.00</td>
                        <td class="px-3 py-2 font-mono">{{ date('Y-m-d') }}</td>
                        <td class="px-3 py-2 text-gray-500">Collected lent funds</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>