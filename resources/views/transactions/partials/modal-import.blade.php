<x-modal name="import-transactions-modal" :show="session('import_modal')" maxWidth="4xl" focusable>
    <div class="p-6" x-data="{
        guideTab: 'categories',
        copiedName: null,
        importErrors: @js(session('import_modal') ? $errors->all() : []),
        previewing: false,
        importReady: false,
        importCount: 0,
        copyText(text) {
            navigator.clipboard.writeText(text);
            this.copiedName = text;
            setTimeout(() => { if (this.copiedName === text) this.copiedName = null; }, 1800);
        },
        async previewImport(event) {
            const file = event.target.files[0];
            this.importErrors = [];
            this.importReady = false;
            this.importCount = 0;
            if (!file) return;

            this.previewing = true;
            const formData = new FormData();
            formData.append('file', file);

            try {
                const response = await fetch('{{ route('transactions.import.preview') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: formData
                });
                const result = await response.json();
                this.importErrors = result.errors || [];
                this.importCount = result.count || 0;
                this.importReady = response.ok && result.valid;
            } catch (error) {
                this.importErrors = ['Unable to validate this file. Please try again.'];
            } finally {
                this.previewing = false;
            }
        }
    }">
        {{-- Modal Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-gray-200 dark:border-gray-700 gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200 dark:border-indigo-800 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100 tracking-tight">
                        Import Transactions from Excel
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Upload your spreadsheet or download the clean transaction template (.xlsx).
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" x-on:click="$dispatch('open-modal', 'quick-reference-guide-modal')" class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200 dark:border-indigo-800 rounded-xl hover:bg-indigo-100 dark:hover:bg-indigo-900 transition">
                    <span>Quick Reference Guide</span>
                </button>
                <a href="{{ route('transactions.template') }}" class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Download Template (.xlsx)</span>
                </a>
            </div>
        </div>

        @push('quick-reference-guide')
        <x-modal name="quick-reference-guide-modal" maxWidth="5xl" focusable>
        <div class="p-6" x-data="{ guideTab: 'categories', copiedName: null, copyText(text) { navigator.clipboard.writeText(text); this.copiedName = text; setTimeout(() => { if (this.copiedName === text) this.copiedName = null; }, 1800); } }">
        {{-- Guide & Reference Box --}}
        <div class="mt-4 bg-gray-50/50 dark:bg-gray-900/60 rounded-2xl border border-gray-200 dark:border-gray-700/80 p-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">Quick Reference Guide</span>
                    <span class="text-[11px] text-gray-500 dark:text-gray-400">(Click any item to copy exact name)</span>
                </div>
                {{-- Tabs --}}
                <div class="inline-flex p-1 bg-gray-200/60 dark:bg-gray-800/90 rounded-xl text-xs font-medium border border-gray-200/60 dark:border-gray-700/50">
                    <button type="button" @click="guideTab = 'categories'" :class="guideTab === 'categories' ? 'bg-indigo-600 text-white shadow-sm font-semibold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1 rounded-lg transition">Categories</button>
                    <button type="button" @click="guideTab = 'types'" :class="guideTab === 'types' ? 'bg-indigo-600 text-white shadow-sm font-semibold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1 rounded-lg transition">Types & Rules</button>
                    <button type="button" @click="guideTab = 'accounts'" :class="guideTab === 'accounts' ? 'bg-indigo-600 text-white shadow-sm font-semibold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1 rounded-lg transition">Accounts & Contacts</button>
                    <button type="button" @click="guideTab = 'samples'" :class="guideTab === 'samples' ? 'bg-indigo-600 text-white shadow-sm font-semibold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1 rounded-lg transition">Sample Rows</button>
                </div>
            </div>

            {{-- TAB 1: CATEGORIES --}}
            <div x-show="guideTab === 'categories'" class="pt-3">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Expense Categories --}}
                    <div class="bg-gray-50/50 dark:bg-gray-800/60 rounded-xl p-3 border border-rose-200/60 dark:border-rose-900/40">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold text-rose-600 dark:text-rose-400 uppercase tracking-wide flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                Expense Categories (For "Expense" transactions)
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-1.5 max-h-48 overflow-y-auto pr-1">
                            @php
                                $expenseCats = $categories->where('type', 'Expense');
                                $hasExpense = false;
                            @endphp
                            @foreach($expenseCats as $parent)
                                @if($parent->children->where('type', 'Expense')->isNotEmpty())
                                    @foreach($parent->children->where('type', 'Expense') as $child)
                                        @php $hasExpense = true; @endphp
                                        <button type="button" @click="copyText('{{ addslashes($child->name) }}')" title="Click to copy: {{ $child->name }}" class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-lg bg-rose-500/10 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200/80 dark:border-rose-800/60 hover:bg-rose-500/20 dark:hover:bg-rose-900/50 transition">
                                             <span class="text-gray-400 dark:text-gray-500 text-[10px]">{{ $parent->name }} ›</span>
                                            <span>{{ $child->name }}</span>
                                            <span x-show="copiedName === '{{ addslashes($child->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span>
                                        </button>
                                    @endforeach
                                @else
                                    @php $hasExpense = true; @endphp
                                    <button type="button" @click="copyText('{{ addslashes($parent->name) }}')" title="Click to copy: {{ $parent->name }}" class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-lg bg-rose-500/10 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200/80 dark:border-rose-800/60 hover:bg-rose-500/20 dark:hover:bg-rose-900/50 transition">
                                        <span>{{ $parent->name }}</span>
                                        <span x-show="copiedName === '{{ addslashes($parent->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span>
                                    </button>
                                @endif
                            @endforeach
                            @if(!$hasExpense)
                                <span class="text-xs text-gray-400 italic">No expense categories found</span>
                            @endif
                        </div>
                    </div>

                    {{-- Income Categories --}}
                    <div class="bg-gray-50/50 dark:bg-gray-800/60 rounded-xl p-3 border border-emerald-200/60 dark:border-emerald-900/40">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wide flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                Income Categories (For "Income" transactions)
                            </span>
                        </div>
                        <div class="flex flex-wrap gap-1.5 max-h-48 overflow-y-auto pr-1">
                            @php
                                $incomeCats = $categories->where('type', 'Income');
                                $hasIncome = false;
                            @endphp
                            @foreach($incomeCats as $parent)
                                @if($parent->children->where('type', 'Income')->isNotEmpty())
                                    @foreach($parent->children->where('type', 'Income') as $child)
                                        @php $hasIncome = true; @endphp
                                        <button type="button" @click="copyText('{{ addslashes($child->name) }}')" title="Click to copy: {{ $child->name }}" class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-lg bg-emerald-500/10 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/60 hover:bg-emerald-500/20 dark:hover:bg-emerald-900/50 transition">
                                            <span class="text-gray-400 dark:text-gray-500 text-[10px]">{{ $parent->name }} ›</span>
                                            <span>{{ $child->name }}</span>
                                            <span x-show="copiedName === '{{ addslashes($child->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span>
                                        </button>
                                    @endforeach
                                @else
                                    @php $hasIncome = true; @endphp
                                    <button type="button" @click="copyText('{{ addslashes($parent->name) }}')" title="Click to copy: {{ $parent->name }}" class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-lg bg-emerald-500/10 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/60 hover:bg-emerald-500/20 dark:hover:bg-emerald-900/50 transition">
                                        <span>{{ $parent->name }}</span>
                                        <span x-show="copiedName === '{{ addslashes($parent->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span>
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

            {{-- TAB 2: TRANSACTION TYPES & RULES --}}
            <div x-show="guideTab === 'types'" class="pt-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5 text-xs">
                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-gray-900 dark:text-gray-100">Expense</span>
                            <span class="text-[10px] font-semibold text-rose-700 dark:text-rose-400 bg-rose-500/10 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800/50 px-1.5 py-0.5 rounded">Subtracts</span>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">Money spent for purchases or bills.</p>
                        <div class="space-y-0.5 text-[11px]">
                            <div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account, amount, date</div>
                            <div><strong class="text-gray-700 dark:text-gray-300">Category:</strong> Expense category only</div>
                            <div class="text-gray-400">Leave to_account & contact empty</div>
                        </div>
                    </div>

                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-gray-900 dark:text-gray-100">Income</span>
                            <span class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-400 bg-emerald-500/10 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800/50 px-1.5 py-0.5 rounded">Adds</span>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">Salary, freelance earnings, or profits.</p>
                        <div class="space-y-0.5 text-[11px]">
                            <div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account, amount, date</div>
                            <div><strong class="text-gray-700 dark:text-gray-300">Category:</strong> Income category only</div>
                            <div class="text-gray-400">Leave to_account & contact empty</div>
                        </div>
                    </div>

                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-gray-900 dark:text-gray-100">Transfer</span>
                            <span class="text-[10px] font-semibold text-indigo-700 dark:text-indigo-400 bg-indigo-500/10 dark:bg-indigo-950/60 border border-indigo-200 dark:border-indigo-800/50 px-1.5 py-0.5 rounded">Between accounts</span>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">Moving money from one account to another.</p>
                        <div class="space-y-0.5 text-[11px]">
                            <div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account (From), to_account (To), amount, date</div>
                            <div class="text-gray-400">Leave category & contact empty</div>
                        </div>
                    </div>

                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-gray-900 dark:text-gray-100">Borrow / Collect</span>
                            <span class="text-[10px] font-semibold text-sky-700 dark:text-sky-400 bg-sky-500/10 dark:bg-sky-950/60 border border-sky-200 dark:border-sky-800/50 px-1.5 py-0.5 rounded">Adds</span>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">Taking a loan or collecting debt from someone.</p>
                        <div class="space-y-0.5 text-[11px]">
                            <div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account, amount, date</div>
                            <div><strong class="text-gray-700 dark:text-gray-300">Contact:</strong> Person's name (contact)</div>
                            <div class="text-gray-400">Leave to_account & category empty</div>
                        </div>
                    </div>

                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80 sm:col-span-2">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-gray-900 dark:text-gray-100">Lend / Repay</span>
                            <span class="text-[10px] font-semibold text-amber-700 dark:text-amber-400 bg-amber-500/10 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800/50 px-1.5 py-0.5 rounded">Subtracts</span>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">Lending money to someone or repaying your debt.</p>
                        <div class="space-y-0.5 text-[11px]">
                            <div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account, amount, date</div>
                            <div><strong class="text-gray-700 dark:text-gray-300">Contact:</strong> Person's name (contact)</div>
                            <div class="text-gray-400">Leave to_account & category empty</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 3: ACCOUNTS & CONTACTS --}}
            <div x-show="guideTab === 'accounts'" class="pt-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Accounts --}}
                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80">
                        <div class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wide mb-2">
                            Your Accounts (Use in 'account' or 'to_account')
                        </div>
                        <div class="flex flex-wrap gap-1.5 max-h-40 overflow-y-auto">
                            @forelse($accounts as $acc)
                                <button type="button" @click="copyText('{{ addslashes($acc->name) }}')" title="Click to copy: {{ $acc->name }}" class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-lg bg-gray-200/70 dark:bg-gray-700/80 text-gray-800 dark:text-gray-200 border border-gray-300/50 dark:border-gray-600 hover:bg-gray-300/70 dark:hover:bg-gray-600 transition">
                                    <span>{{ $acc->name }}</span>
                                    <span x-show="copiedName === '{{ addslashes($acc->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span>
                                </button>
                            @empty
                                <span class="text-xs text-gray-400 italic">No accounts created yet</span>
                            @endforelse
                        </div>
                    </div>

                    {{-- Contacts --}}
                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80">
                        <div class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wide mb-2">
                            Your Contacts (Use in 'contact' for loans/debts)
                        </div>
                        <div class="flex flex-wrap gap-1.5 max-h-40 overflow-y-auto">
                            @forelse($contacts as $cnt)
                                <button type="button" @click="copyText('{{ addslashes($cnt->name) }}')" title="Click to copy: {{ $cnt->name }}" class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-lg bg-gray-200/70 dark:bg-gray-700/80 text-gray-800 dark:text-gray-200 border border-gray-300/50 dark:border-gray-600 hover:bg-gray-300/70 dark:hover:bg-gray-600 transition">
                                    <span>{{ $cnt->name }}</span>
                                    <span x-show="copiedName === '{{ addslashes($cnt->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span>
                                </button>
                            @empty
                                <span class="text-xs text-gray-400 italic">No contacts created yet</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 4: SAMPLE ROWS PREVIEW --}}
            <div x-show="guideTab === 'samples'" class="pt-3">
                <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700/80">
                    <table class="min-w-full text-[11px]">
                        <thead class="bg-gray-100 dark:bg-gray-800/90 text-left text-gray-600 dark:text-gray-300 font-semibold">
                            <tr>
                                <th class="px-2.5 py-1.5">transaction_type</th>
                                <th class="px-2.5 py-1.5">account</th>
                                <th class="px-2.5 py-1.5">to_account</th>
                                <th class="px-2.5 py-1.5">category</th>
                                <th class="px-2.5 py-1.5">contact</th>
                                <th class="px-2.5 py-1.5">amount</th>
                                <th class="px-2.5 py-1.5">transaction_date</th>
                                <th class="px-2.5 py-1.5">notes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200/60 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300 bg-gray-50/50 dark:bg-gray-900/60">
                            <tr>
                                <td class="px-2.5 py-1.5 font-medium text-rose-600 dark:text-rose-400">Expense</td>
                                <td class="px-2.5 py-1.5">{{ $accounts->first()?->name ?? 'Cash' }}</td>
                                <td class="px-2.5 py-1.5 text-gray-400">—</td>
                                <td class="px-2.5 py-1.5">{{ $categories->where('type', 'Expense')->first()?->children->first()?->name ?? 'Groceries' }}</td>
                                <td class="px-2.5 py-1.5 text-gray-400">—</td>
                                <td class="px-2.5 py-1.5">45.00</td>
                                <td class="px-2.5 py-1.5">{{ date('Y-m-d') }}</td>
                                <td class="px-2.5 py-1.5 text-gray-500 dark:text-gray-400">Supermarket shopping</td>
                            </tr>
                            <tr>
                                <td class="px-2.5 py-1.5 font-medium text-emerald-600 dark:text-emerald-400">Income</td>
                                <td class="px-2.5 py-1.5">{{ $accounts->first()?->name ?? 'Bank Account' }}</td>
                                <td class="px-2.5 py-1.5 text-gray-400">—</td>
                                <td class="px-2.5 py-1.5">{{ $categories->where('type', 'Income')->first()?->name ?? 'Salary' }}</td>
                                <td class="px-2.5 py-1.5 text-gray-400">—</td>
                                <td class="px-2.5 py-1.5">2500.00</td>
                                <td class="px-2.5 py-1.5">{{ date('Y-m-d') }}</td>
                                <td class="px-2.5 py-1.5 text-gray-500 dark:text-gray-400">Monthly salary</td>
                            </tr>
                            @if($accounts->count() >= 2)
                            <tr>
                                <td class="px-2.5 py-1.5 font-medium text-indigo-600 dark:text-indigo-400">Transfer</td>
                                <td class="px-2.5 py-1.5">{{ $accounts[0]->name }}</td>
                                <td class="px-2.5 py-1.5">{{ $accounts[1]->name }}</td>
                                <td class="px-2.5 py-1.5 text-gray-400">—</td>
                                <td class="px-2.5 py-1.5 text-gray-400">—</td>
                                <td class="px-2.5 py-1.5">100.00</td>
                                <td class="px-2.5 py-1.5">{{ date('Y-m-d') }}</td>
                                <td class="px-2.5 py-1.5 text-gray-500 dark:text-gray-400">ATM withdrawal</td>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        </div>
        </x-modal>
        @endpush

        {{-- Upload Form --}}
        <form method="POST" action="{{ route('transactions.import') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="transaction_import_file" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-2">
                    Choose Excel File to Import (.xlsx)
                </label>
                <div class="relative border-2 border-dashed border-gray-300 dark:border-gray-700 hover:border-indigo-500 dark:hover:border-indigo-400 rounded-2xl p-4 bg-gray-50/50 dark:bg-gray-900/40 transition text-center">
                    <input id="transaction_import_file" name="file" type="file" accept=".xlsx" required @change="previewImport($event)" class="w-full text-sm text-gray-600 dark:text-gray-300 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white dark:file:bg-indigo-600 dark:file:text-white hover:file:bg-indigo-700 cursor-pointer" />
                    <p class="text-[11px] text-gray-400 mt-2">Maximum file size: 10MB. Must contain columns matching the template header.</p>
                </div>
            </div>

            <div x-show="previewing" class="text-xs text-indigo-600 dark:text-indigo-400">Validating workbook...</div>
            <div x-show="importErrors.length" class="bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-300 px-4 py-3 rounded-xl" role="alert">
                <div class="text-xs font-semibold mb-1">Please correct these errors before importing:</div>
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    <template x-for="error in importErrors" :key="error"><li x-text="error"></li></template>
                </ul>
            </div>
            <div x-show="importReady" class="text-xs text-emerald-700 dark:text-emerald-400" x-text="`${importCount} transaction(s) ready to import.`"></div>

            <div class="pt-3 border-t border-gray-200 dark:border-gray-700 flex items-center justify-end gap-3">
                <button type="button" x-on:click="$dispatch('close')" class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-xl hover:bg-gray-200 dark:hover:bg-gray-700 transition">Cancel</button>
                <button type="submit" :disabled="previewing || !importReady" class="px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-sm transition flex items-center gap-1.5 disabled:opacity-50 disabled:cursor-not-allowed">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    <span>Upload & Import</span>
                </button>
            </div>
        </form>
    </div>
</x-modal>