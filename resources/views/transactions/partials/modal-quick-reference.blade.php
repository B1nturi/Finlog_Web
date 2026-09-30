@push('quick-reference-guide')
<x-modal name="quick-reference-guide-modal" maxWidth="5xl" focusable>
    <div class="p-6" x-data="{ guideTab: 'categories', copiedName: null, copyText(text) { navigator.clipboard.writeText(text); this.copiedName = text; setTimeout(() => { if (this.copiedName === text) this.copiedName = null; }, 1800); } }">
        <div class="flex items-center justify-between gap-4 mb-4">
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">Quick Reference Guide</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400">Click any item to copy its exact name.</p>
            </div>
            <button type="button" x-on:click="$dispatch('close')" aria-label="Close quick reference guide" class="inline-flex items-center justify-center w-9 h-9 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-700 dark:hover:text-gray-200 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <div class="bg-gray-50/50 dark:bg-gray-900/60 rounded-2xl border border-gray-200 dark:border-gray-700/80 p-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-gray-200 dark:border-gray-700">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">Guide & Reference</span>
                <div class="inline-flex flex-wrap p-1 bg-gray-200/60 dark:bg-gray-800/90 rounded-xl text-xs font-medium border border-gray-200/60 dark:border-gray-700/50">
                    <button type="button" @click="guideTab = 'categories'" :class="guideTab === 'categories' ? 'bg-indigo-600 text-white shadow-sm font-semibold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1 rounded-lg transition">Categories</button>
                    <button type="button" @click="guideTab = 'types'" :class="guideTab === 'types' ? 'bg-indigo-600 text-white shadow-sm font-semibold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1 rounded-lg transition">Types & Rules</button>
                    <button type="button" @click="guideTab = 'accounts'" :class="guideTab === 'accounts' ? 'bg-indigo-600 text-white shadow-sm font-semibold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1 rounded-lg transition">Accounts & Contacts</button>
                    <button type="button" @click="guideTab = 'samples'" :class="guideTab === 'samples' ? 'bg-indigo-600 text-white shadow-sm font-semibold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1 rounded-lg transition">Sample Rows</button>
                </div>
            </div>

            <div x-show="guideTab === 'categories'" class="pt-3">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="bg-gray-50/50 dark:bg-gray-800/60 rounded-xl p-3 border border-rose-200/60 dark:border-rose-900/40">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold text-rose-600 dark:text-rose-400 uppercase tracking-wide flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500"></span>Expense Categories (For "Expense" transactions)</span>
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
                                        <button type="button" @click="copyText('{{ addslashes($child->name) }}')" title="Click to copy: {{ $child->name }}" class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-lg bg-rose-500/10 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200/80 dark:border-rose-800/60 hover:bg-rose-500/20 dark:hover:bg-rose-900/50 transition"><span class="text-gray-400 dark:text-gray-500 text-[10px]">{{ $parent->name }} &rsaquo;</span><span>{{ $child->name }}</span><span x-show="copiedName === '{{ addslashes($child->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span></button>
                                    @endforeach
                                @else
                                    @php $hasExpense = true; @endphp
                                    <button type="button" @click="copyText('{{ addslashes($parent->name) }}')" title="Click to copy: {{ $parent->name }}" class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-lg bg-rose-500/10 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200/80 dark:border-rose-800/60 hover:bg-rose-500/20 dark:hover:bg-rose-900/50 transition"><span>{{ $parent->name }}</span><span x-show="copiedName === '{{ addslashes($parent->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span></button>
                                @endif
                            @endforeach
                            @if(!$hasExpense)<span class="text-xs text-gray-400 italic">No expense categories found</span>@endif
                        </div>
                    </div>

                    <div class="bg-gray-50/50 dark:bg-gray-800/60 rounded-xl p-3 border border-emerald-200/60 dark:border-emerald-900/40">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wide flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>Income Categories (For "Income" transactions)</span>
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
                                        <button type="button" @click="copyText('{{ addslashes($child->name) }}')" title="Click to copy: {{ $child->name }}" class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-lg bg-emerald-500/10 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/60 hover:bg-emerald-500/20 dark:hover:bg-emerald-900/50 transition"><span class="text-gray-400 dark:text-gray-500 text-[10px]">{{ $parent->name }} &rsaquo;</span><span>{{ $child->name }}</span><span x-show="copiedName === '{{ addslashes($child->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span></button>
                                    @endforeach
                                @else
                                    @php $hasIncome = true; @endphp
                                    <button type="button" @click="copyText('{{ addslashes($parent->name) }}')" title="Click to copy: {{ $parent->name }}" class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-lg bg-emerald-500/10 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/60 hover:bg-emerald-500/20 dark:hover:bg-emerald-900/50 transition"><span>{{ $parent->name }}</span><span x-show="copiedName === '{{ addslashes($parent->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span></button>
                                @endif
                            @endforeach
                            @if(!$hasIncome)<span class="text-xs text-gray-400 italic">No income categories found</span>@endif
                        </div>
                    </div>
                </div>
            </div>

            <div x-show="guideTab === 'types'" class="pt-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5 text-xs">
                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80"><div class="flex items-center justify-between mb-1"><span class="font-bold text-gray-900 dark:text-gray-100">Expense</span><span class="text-[10px] font-semibold text-rose-700 dark:text-rose-400 bg-rose-500/10 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800/50 px-1.5 py-0.5 rounded">Subtracts</span></div><p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">Money spent for purchases or bills.</p><div class="space-y-0.5 text-[11px]"><div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account, amount, date</div><div><strong class="text-gray-700 dark:text-gray-300">Category:</strong> Expense category only</div><div class="text-gray-400">Leave to_account & contact empty</div></div></div>
                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80"><div class="flex items-center justify-between mb-1"><span class="font-bold text-gray-900 dark:text-gray-100">Income</span><span class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-400 bg-emerald-500/10 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800/50 px-1.5 py-0.5 rounded">Adds</span></div><p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">Salary, freelance earnings, or profits.</p><div class="space-y-0.5 text-[11px]"><div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account, amount, date</div><div><strong class="text-gray-700 dark:text-gray-300">Category:</strong> Income category only</div><div class="text-gray-400">Leave to_account & contact empty</div></div></div>
                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80"><div class="flex items-center justify-between mb-1"><span class="font-bold text-gray-900 dark:text-gray-100">Transfer</span><span class="text-[10px] font-semibold text-indigo-700 dark:text-indigo-400 bg-indigo-500/10 dark:bg-indigo-950/60 border border-indigo-200 dark:border-indigo-800/50 px-1.5 py-0.5 rounded">Between accounts</span></div><p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">Moving money from one account to another.</p><div class="space-y-0.5 text-[11px]"><div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account (From), to_account (To), amount, date</div><div class="text-gray-400">Leave category & contact empty</div></div></div>
                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80"><div class="flex items-center justify-between mb-1"><span class="font-bold text-gray-900 dark:text-gray-100">Borrow / Collect</span><span class="text-[10px] font-semibold text-sky-700 dark:text-sky-400 bg-sky-500/10 dark:bg-sky-950/60 border border-sky-200 dark:border-sky-800/50 px-1.5 py-0.5 rounded">Adds</span></div><p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">Taking a loan or collecting debt from someone.</p><div class="space-y-0.5 text-[11px]"><div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account, amount, date</div><div><strong class="text-gray-700 dark:text-gray-300">Contact:</strong> Person's name (contact)</div><div class="text-gray-400">Leave to_account & category empty</div></div></div>
                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80 sm:col-span-2"><div class="flex items-center justify-between mb-1"><span class="font-bold text-gray-900 dark:text-gray-100">Lend / Repay</span><span class="text-[10px] font-semibold text-amber-700 dark:text-amber-400 bg-amber-500/10 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800/50 px-1.5 py-0.5 rounded">Subtracts</span></div><p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">Lending money to someone or repaying your debt.</p><div class="space-y-0.5 text-[11px]"><div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> account, amount, date</div><div><strong class="text-gray-700 dark:text-gray-300">Contact:</strong> Person's name (contact)</div><div class="text-gray-400">Leave to_account & category empty</div></div></div>
                </div>
            </div>

            <div x-show="guideTab === 'accounts'" class="pt-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80"><div class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wide mb-2">Your Accounts (Use in 'account' or 'to_account')</div><div class="flex flex-wrap gap-1.5 max-h-40 overflow-y-auto">@forelse($accounts as $acc)<button type="button" @click="copyText('{{ addslashes($acc->name) }}')" title="Click to copy: {{ $acc->name }}" class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-lg bg-gray-200/70 dark:bg-gray-700/80 text-gray-800 dark:text-gray-200 border border-gray-300/50 dark:border-gray-600 hover:bg-gray-300/70 dark:hover:bg-gray-600 transition"><span>{{ $acc->name }}</span><span x-show="copiedName === '{{ addslashes($acc->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span></button>@empty<span class="text-xs text-gray-400 italic">No accounts created yet</span>@endforelse</div></div>
                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80"><div class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wide mb-2">Your Contacts (Use in 'contact' for loans/debts)</div><div class="flex flex-wrap gap-1.5 max-h-40 overflow-y-auto">@forelse($contacts as $cnt)<button type="button" @click="copyText('{{ addslashes($cnt->name) }}')" title="Click to copy: {{ $cnt->name }}" class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-lg bg-gray-200/70 dark:bg-gray-700/80 text-gray-800 dark:text-gray-200 border border-gray-300/50 dark:border-gray-600 hover:bg-gray-300/70 dark:hover:bg-gray-600 transition"><span>{{ $cnt->name }}</span><span x-show="copiedName === '{{ addslashes($cnt->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span></button>@empty<span class="text-xs text-gray-400 italic">No contacts created yet</span>@endforelse</div></div>
                </div>
            </div>

            <div x-show="guideTab === 'samples'" class="pt-3">
                <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700/80"><table class="min-w-full text-[11px]"><thead class="bg-gray-100 dark:bg-gray-800/90 text-left text-gray-600 dark:text-gray-300 font-semibold"><tr><th class="px-2.5 py-1.5">transaction_type</th><th class="px-2.5 py-1.5">account</th><th class="px-2.5 py-1.5">to_account</th><th class="px-2.5 py-1.5">category</th><th class="px-2.5 py-1.5">contact</th><th class="px-2.5 py-1.5">amount</th><th class="px-2.5 py-1.5">transaction_date</th><th class="px-2.5 py-1.5">notes</th></tr></thead><tbody class="divide-y divide-gray-200/60 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300 bg-gray-50/50 dark:bg-gray-900/60"><tr><td class="px-2.5 py-1.5 font-medium text-rose-600 dark:text-rose-400">Expense</td><td class="px-2.5 py-1.5">{{ $accounts->first()?->name ?? 'Cash' }}</td><td class="px-2.5 py-1.5 text-gray-400">—</td><td class="px-2.5 py-1.5">{{ $categories->where('type', 'Expense')->first()?->children->first()?->name ?? 'Groceries' }}</td><td class="px-2.5 py-1.5 text-gray-400">—</td><td class="px-2.5 py-1.5">45.00</td><td class="px-2.5 py-1.5">{{ date('Y-m-d') }}</td><td class="px-2.5 py-1.5 text-gray-500 dark:text-gray-400">Supermarket shopping</td></tr><tr><td class="px-2.5 py-1.5 font-medium text-emerald-600 dark:text-emerald-400">Income</td><td class="px-2.5 py-1.5">{{ $accounts->first()?->name ?? 'Bank Account' }}</td><td class="px-2.5 py-1.5 text-gray-400">—</td><td class="px-2.5 py-1.5">{{ $categories->where('type', 'Income')->first()?->name ?? 'Salary' }}</td><td class="px-2.5 py-1.5 text-gray-400">—</td><td class="px-2.5 py-1.5">2500.00</td><td class="px-2.5 py-1.5">{{ date('Y-m-d') }}</td><td class="px-2.5 py-1.5 text-gray-500 dark:text-gray-400">Monthly salary</td></tr>@if($accounts->count() >= 2)<tr><td class="px-2.5 py-1.5 font-medium text-indigo-600 dark:text-indigo-400">Transfer</td><td class="px-2.5 py-1.5">{{ $accounts[0]->name }}</td><td class="px-2.5 py-1.5">{{ $accounts[1]->name }}</td><td class="px-2.5 py-1.5 text-gray-400">—</td><td class="px-2.5 py-1.5 text-gray-400">—</td><td class="px-2.5 py-1.5">100.00</td><td class="px-2.5 py-1.5">{{ date('Y-m-d') }}</td><td class="px-2.5 py-1.5 text-gray-500 dark:text-gray-400">ATM withdrawal</td></tr>@endif</tbody></table></div>
            </div>
        </div>
    </div>
</x-modal>
@endpush
