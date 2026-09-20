{{-- === LIVE FINANCIAL METRICS SUMMARY CARDS === --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

    {{-- Card 1: Total Inflow --}}
    <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700/80 rounded-2xl p-5 shadow-sm hover:shadow-md transition-shadow">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Inflow</span>
            <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 flex items-center justify-center text-emerald-600 dark:text-emerald-400">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M7 11l5-5m0 0l5 5m-5-5v12"></path>
                </svg>
            </div>
        </div>
        <div class="mt-3">
            <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400 tracking-tight">
                +৳{{ number_format($summary['inflow'], 2) }}
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Income & collections in view</p>
        </div>
    </div>

    {{-- Card 2: Total Outflow --}}
    <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700/80 rounded-2xl p-5 shadow-sm hover:shadow-md transition-shadow">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Outflow</span>
            <div class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-950/50 flex items-center justify-center text-rose-600 dark:text-rose-400">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 13l-5 5m0 0l-5-5m5 5V6"></path>
                </svg>
            </div>
        </div>
        <div class="mt-3">
            <div class="text-2xl font-black text-rose-600 dark:text-rose-400 tracking-tight">
                -৳{{ number_format($summary['outflow'], 2) }}
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Expenses & payments in view</p>
        </div>
    </div>

    {{-- Card 3: Net Flow --}}
    <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700/80 rounded-2xl p-5 shadow-sm hover:shadow-md transition-shadow">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Net Cash Flow</span>
            <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"></path>
                </svg>
            </div>
        </div>
        <div class="mt-3">
            <div class="text-2xl font-black tracking-tight {{ $summary['net'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                {{ $summary['net'] >= 0 ? '+' : '' }}৳{{ number_format($summary['net'], 2) }}
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Net difference (Inflow - Outflow)</p>
        </div>
    </div>

    {{-- Card 4: Filtered Count & Clear --}}
    <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700/80 rounded-2xl p-5 shadow-sm hover:shadow-md transition-shadow flex flex-col justify-between">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Records Found</span>
            <div class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-950/50 flex items-center justify-center text-blue-600 dark:text-blue-400">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                </svg>
            </div>
        </div>
        <div class="mt-3 flex items-baseline justify-between">
            <div>
                <div class="text-2xl font-black text-gray-900 dark:text-gray-100 tracking-tight">
                    {{ number_format($summary['count']) }}
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Matching active filters</p>
            </div>
            @if(request()->hasAny(['search', 'from_date', 'to_date', 'type_id', 'account_id', 'category_id', 'contact_id']))
                <a href="{{ route('transactions.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                    <span>Clear all</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </a>
            @endif
        </div>
    </div>

</div>
