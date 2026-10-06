<div class="lg:col-span-5 bg-white dark:bg-gray-800/90 rounded-2xl border border-gray-200/80 dark:border-gray-700/80 p-5 sm:p-6 shadow-xs flex flex-col justify-between">
    <div>
        {{-- Header --}}
        <div class="flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200 dark:border-indigo-800 flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4 4m0 0l-4-4m4 4V4" />
                </svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">
                    Export Data
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Download full archive or filter by type, account, category, or contact.
                </p>
            </div>
        </div>

        {{-- Quick Export Buttons --}}
        <div class="mt-4 p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/60 dark:border-gray-700/60 space-y-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold text-gray-800 dark:text-gray-200">Quick Full Export:</span>
                <a href="{{ route('import-export.export') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-xs transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>All Records (.xlsx)</span>
                </a>
            </div>
            <div class="flex items-center justify-end gap-2 pt-1 border-t border-gray-200/50 dark:border-gray-800/60">
                <a href="{{ route('import-export.export', ['scope' => 'standard']) }}"
                   class="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                    Transactions Only &rarr;
                </a>
                <span class="text-gray-300 dark:text-gray-600">&bull;</span>
                <a href="{{ route('import-export.export', ['scope' => 'debt_loans']) }}"
                   class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-600 dark:text-amber-400 hover:underline">
                    Debt & Loans Only &rarr;
                </a>
            </div>
        </div>

        {{-- Filtered Export Form --}}
        <form method="GET" action="{{ route('import-export.export') }}" class="mt-4 space-y-3">
            <div class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">
                Or Customize Filtered Export
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">From Date</label>
                    <input type="date" name="from_date" class="w-full text-xs rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900/60 text-gray-800 dark:text-gray-200 focus:ring-indigo-500 focus:border-indigo-500" />
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">To Date</label>
                    <input type="date" name="to_date" class="w-full text-xs rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900/60 text-gray-800 dark:text-gray-200 focus:ring-indigo-500 focus:border-indigo-500" />
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Transaction Type</label>
                <select name="type_id" class="w-full text-xs rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900/60 text-gray-800 dark:text-gray-200 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">All 7 Transaction Types</option>
                    <optgroup label="Standard Transactions">
                        @foreach($standardTypes as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Debt & Loans">
                        @foreach($debtLoanTypes as $dlt)
                            <option value="{{ $dlt->id }}">{{ $dlt->name }}</option>
                        @endforeach
                    </optgroup>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Account</label>
                    <select name="account_id" class="w-full text-xs rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900/60 text-gray-800 dark:text-gray-200 focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">All Accounts</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Contact (Debt/Loans)</label>
                    <select name="contact_id" class="w-full text-xs rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900/60 text-gray-800 dark:text-gray-200 focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">All Contacts</option>
                        @foreach($contacts as $cnt)
                            <option value="{{ $cnt->id }}">{{ $cnt->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Category (Income/Expense)</label>
                    <select name="category_id" class="w-full text-xs rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900/60 text-gray-800 dark:text-gray-200 focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @foreach($cat->children as $sub)
                                <option value="{{ $sub->id }}">&nbsp;&nbsp;&rsaquo; {{ $sub->name }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Keyword Search</label>
                    <input type="text" name="search" placeholder="Notes, reference" class="w-full text-xs rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900/60 text-gray-800 dark:text-gray-200 focus:ring-indigo-500 focus:border-indigo-500" />
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full py-2.5 px-4 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 border border-gray-200 dark:border-gray-700 rounded-xl text-xs font-bold text-gray-700 dark:text-gray-200 shadow-xs transition flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    <span>Download Filtered Export (.xlsx)</span>
                </button>
            </div>
        </form>
    </div>

    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700/60 text-[11px] text-gray-400 dark:text-gray-500">
        Generated .xlsx files can be directly opened in Excel, Sheets, or Numbers.
    </div>
</div>