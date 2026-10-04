<x-modal name="quick-reference-guide-modal" maxWidth="5xl" focusable>
    <div class="p-6" x-data="{ guideTab: 'actions', copiedName: null, copyText(text) { navigator.clipboard.writeText(text); this.copiedName = text; setTimeout(() => { if (this.copiedName === text) this.copiedName = null; }, 1800); } }">
        <div class="flex items-center justify-between gap-4 mb-4">
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">Debt & Loans Quick Reference</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400">Rules, contact references, and spreadsheet sample rows.</p>
            </div>
            <button type="button" x-on:click="$dispatch('close')" aria-label="Close guide" class="inline-flex items-center justify-center w-9 h-9 rounded-lg text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-700 dark:hover:text-gray-200 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <div class="bg-gray-50/50 dark:bg-gray-900/60 rounded-2xl border border-gray-200 dark:border-gray-700/80 p-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-3 border-b border-gray-200 dark:border-gray-700">
                <span class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">Reference Guide</span>
                <div class="inline-flex flex-wrap p-1 bg-gray-200/60 dark:bg-gray-800/90 rounded-xl text-xs font-medium border border-gray-200/60 dark:border-gray-700/50">
                    <button type="button" @click="guideTab = 'actions'" :class="guideTab === 'actions' ? 'bg-amber-600 text-white shadow-sm font-semibold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1 rounded-lg transition">Actions & Rules</button>
                    <button type="button" @click="guideTab = 'contacts'" :class="guideTab === 'contacts' ? 'bg-amber-600 text-white shadow-sm font-semibold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1 rounded-lg transition">Contacts</button>
                    <button type="button" @click="guideTab = 'accounts'" :class="guideTab === 'accounts' ? 'bg-amber-600 text-white shadow-sm font-semibold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1 rounded-lg transition">Accounts</button>
                    <button type="button" @click="guideTab = 'samples'" :class="guideTab === 'samples' ? 'bg-amber-600 text-white shadow-sm font-semibold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'" class="px-3 py-1 rounded-lg transition">Sample Rows</button>
                </div>
            </div>

            {{-- Tab 1: Actions & Rules --}}
            <div x-show="guideTab === 'actions'" class="pt-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-gray-900 dark:text-gray-100">Borrow</span>
                            <span class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-400 bg-emerald-500/10 px-1.5 py-0.5 rounded">Money In (+)</span>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">You take a loan or borrow funds from a contact. Increases your account balance; creates a payable liability.</p>
                        <div class="space-y-0.5 text-[11px]">
                            <div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> contact, account, amount, date</div>
                        </div>
                    </div>

                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-gray-900 dark:text-gray-100">Lend</span>
                            <span class="text-[10px] font-semibold text-rose-700 dark:text-rose-400 bg-rose-500/10 px-1.5 py-0.5 rounded">Money Out (-)</span>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">You lend money to a contact. Decreases your account balance; creates a receivable asset to collect.</p>
                        <div class="space-y-0.5 text-[11px]">
                            <div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> contact, account, amount, date</div>
                        </div>
                    </div>

                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-gray-900 dark:text-gray-100">Repay</span>
                            <span class="text-[10px] font-semibold text-rose-700 dark:text-rose-400 bg-rose-500/10 px-1.5 py-0.5 rounded">Money Out (-)</span>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">You pay back money that you previously borrowed. Decreases account balance; settles your debt.</p>
                        <div class="space-y-0.5 text-[11px]">
                            <div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> contact, account, amount, date</div>
                        </div>
                    </div>

                    <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-gray-900 dark:text-gray-100">Collect</span>
                            <span class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-400 bg-emerald-500/10 px-1.5 py-0.5 rounded">Money In (+)</span>
                        </div>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-1.5">You collect back money that you previously lent out. Increases account balance; settles receivable.</p>
                        <div class="space-y-0.5 text-[11px]">
                            <div><strong class="text-gray-700 dark:text-gray-300">Required:</strong> contact, account, amount, date</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tab 2: Contacts --}}
            <div x-show="guideTab === 'contacts'" class="pt-3">
                <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80">
                    <div class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wide mb-2">Your Contacts (Click to copy)</div>
                    <div class="flex flex-wrap gap-1.5 max-h-48 overflow-y-auto">
                        @forelse($contacts as $cnt)
                            <button type="button" @click="copyText('{{ addslashes($cnt->name) }}')" title="Click to copy: {{ $cnt->name }}" class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-lg bg-gray-200/70 dark:bg-gray-700/80 text-gray-800 dark:text-gray-200 border border-gray-300/50 dark:border-gray-600 hover:bg-gray-300/70 dark:hover:bg-gray-600 transition">
                                <span>{{ $cnt->name }}</span>
                                <span x-show="copiedName === '{{ addslashes($cnt->name) }}'" class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-950 px-1 rounded">Copied!</span>
                            </button>
                        @empty
                            <span class="text-xs text-gray-400 italic">No contacts created yet. Add contacts under Setup &rsaquo; Contacts.</span>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Tab 3: Accounts --}}
            <div x-show="guideTab === 'accounts'" class="pt-3">
                <div class="bg-gray-50/50 dark:bg-gray-800/60 p-3 rounded-xl border border-gray-200 dark:border-gray-700/80">
                    <div class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wide mb-2">Your Accounts (Click to copy)</div>
                    <div class="flex flex-wrap gap-1.5 max-h-48 overflow-y-auto">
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
            </div>

            {{-- Tab 4: Samples --}}
            <div x-show="guideTab === 'samples'" class="pt-3">
                <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700/80">
                    <table class="min-w-full text-[11px]">
                        <thead class="bg-gray-100 dark:bg-gray-800/90 text-left text-gray-600 dark:text-gray-300 font-semibold">
                            <tr>
                                <th class="px-2.5 py-1.5">transaction_type</th>
                                <th class="px-2.5 py-1.5">contact</th>
                                <th class="px-2.5 py-1.5">account</th>
                                <th class="px-2.5 py-1.5">amount</th>
                                <th class="px-2.5 py-1.5">transaction_date</th>
                                <th class="px-2.5 py-1.5">notes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200/60 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300 bg-gray-50/50 dark:bg-gray-900/60">
                            <tr>
                                <td class="px-2.5 py-1.5 font-bold text-amber-600">Borrow</td>
                                <td class="px-2.5 py-1.5">{{ $contacts->first()?->name ?? 'John Doe' }}</td>
                                <td class="px-2.5 py-1.5">{{ $accounts->first()?->name ?? 'Bank Account' }}</td>
                                <td class="px-2.5 py-1.5">500.00</td>
                                <td class="px-2.5 py-1.5">{{ date('Y-m-d') }}</td>
                                <td class="px-2.5 py-1.5 text-gray-500">Emergency fund borrow</td>
                            </tr>
                            <tr>
                                <td class="px-2.5 py-1.5 font-bold text-purple-600">Lend</td>
                                <td class="px-2.5 py-1.5">{{ $contacts->first()?->name ?? 'John Doe' }}</td>
                                <td class="px-2.5 py-1.5">{{ $accounts->first()?->name ?? 'Cash' }}</td>
                                <td class="px-2.5 py-1.5">200.00</td>
                                <td class="px-2.5 py-1.5">{{ date('Y-m-d') }}</td>
                                <td class="px-2.5 py-1.5 text-gray-500">Loan to friend</td>
                            </tr>
                            <tr>
                                <td class="px-2.5 py-1.5 font-bold text-blue-600">Repay</td>
                                <td class="px-2.5 py-1.5">{{ $contacts->first()?->name ?? 'John Doe' }}</td>
                                <td class="px-2.5 py-1.5">{{ $accounts->first()?->name ?? 'Bank Account' }}</td>
                                <td class="px-2.5 py-1.5">500.00</td>
                                <td class="px-2.5 py-1.5">{{ date('Y-m-d') }}</td>
                                <td class="px-2.5 py-1.5 text-gray-500">Fully paid back</td>
                            </tr>
                            <tr>
                                <td class="px-2.5 py-1.5 font-bold text-emerald-600">Collect</td>
                                <td class="px-2.5 py-1.5">{{ $contacts->first()?->name ?? 'John Doe' }}</td>
                                <td class="px-2.5 py-1.5">{{ $accounts->first()?->name ?? 'Cash' }}</td>
                                <td class="px-2.5 py-1.5">200.00</td>
                                <td class="px-2.5 py-1.5">{{ date('Y-m-d') }}</td>
                                <td class="px-2.5 py-1.5 text-gray-500">Collected loan repayment</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-modal>