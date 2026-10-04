{{-- ==================== DEBT & LOANS FILTER BAR ==================== --}}
<div class="bg-white dark:bg-gray-800/90 rounded-2xl border border-gray-200/80 dark:border-gray-700/80 p-4 sm:p-5 shadow-sm space-y-4">
    <form method="GET" action="{{ route('debt-loans.index') }}" id="debt-loan-filter-form" class="space-y-4">

        {{-- Row 1: Person Selector, Search, Presets, and Action Toggles --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">

            {{-- Contact / Person Selector --}}
            <div class="w-full sm:w-64 shrink-0">
                <label for="filter_contact_id" class="sr-only">Person</label>
                <select
                    id="filter_contact_id"
                    name="contact_id"
                    onchange="this.form.submit()"
                    class="w-full py-2.5 px-3 text-xs bg-amber-50/70 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-700/70 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-gray-900 dark:text-gray-100 font-bold transition">
                    <option value="">-- Switch Person --</option>
                    @foreach($contacts as $cnt)
                        <option value="{{ $cnt->id }}" {{ request('contact_id') == $cnt->id ? 'selected' : '' }}>
                            {{ $cnt->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            
            {{-- Search Input --}}
            <div class="relative flex-1 min-w-[200px]">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search account, notes, or amount..."
                    class="w-full pl-10 pr-4 py-2.5 text-xs bg-gray-50/50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-gray-900 dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 transition" />
            </div>

            {{-- Date Presets & Filter Toggle Button --}}
            <div class="flex items-center flex-wrap gap-2">
                {{-- Quick Date Presets --}}
                <div class="inline-flex p-1 bg-gray-100 dark:bg-gray-900/60 rounded-xl border border-gray-200/60 dark:border-gray-700/60 text-xs">
                    @php
                        $preset = request('date_preset', 'all');
                    @endphp
                    <a href="{{ route('debt-loans.index', array_merge(request()->except(['from_date', 'to_date', 'date_preset', 'page']), ['date_preset' => 'all'])) }}"
                       class="px-2.5 py-1 rounded-lg font-medium transition {{ $preset === 'all' ? 'bg-white dark:bg-gray-800 text-amber-600 dark:text-amber-400 shadow-sm font-semibold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200' }}">
                        All Time
                    </a>
                    <a href="{{ route('debt-loans.index', array_merge(request()->except(['from_date', 'to_date', 'date_preset', 'page']), ['date_preset' => 'this_month', 'from_date' => now()->startOfMonth()->toDateString(), 'to_date' => now()->endOfMonth()->toDateString()])) }}"
                       class="px-2.5 py-1 rounded-lg font-medium transition {{ $preset === 'this_month' ? 'bg-white dark:bg-gray-800 text-amber-600 dark:text-amber-400 shadow-sm font-semibold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200' }}">
                        This Month
                    </a>
                    <a href="{{ route('debt-loans.index', array_merge(request()->except(['from_date', 'to_date', 'date_preset', 'page']), ['date_preset' => 'last_30_days', 'from_date' => now()->subDays(30)->toDateString(), 'to_date' => now()->toDateString()])) }}"
                       class="px-2.5 py-1 rounded-lg font-medium transition {{ $preset === 'last_30_days' ? 'bg-white dark:bg-gray-800 text-amber-600 dark:text-amber-400 shadow-sm font-semibold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200' }}">
                        30 Days
                    </a>
                </div>

                {{-- Toggle Advanced Filters --}}
                <button
                    type="button"
                    @click="advancedFiltersOpen = !advancedFiltersOpen"
                    class="inline-flex items-center gap-1.5 px-3 py-2 bg-gray-100 dark:bg-gray-900/60 hover:bg-gray-200/70 dark:hover:bg-gray-700/60 border border-gray-200/80 dark:border-gray-700/80 rounded-xl text-xs font-semibold text-gray-700 dark:text-gray-200 transition">
                    <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                    </svg>
                    <span>Filters</span>
                    <span x-show="advancedFiltersOpen">▲</span>
                    <span x-show="!advancedFiltersOpen">▼</span>
                </button>

                {{-- Submit Search --}}
                <button
                    type="submit"
                    class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-semibold shadow-sm transition">
                    Apply
                </button>
            </div>
        </div>

        {{-- Row 2: Type Filter Pills (All, Borrow, Lend, Repay, Collect) --}}
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs">
            <span class="text-[11px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider mr-1 shrink-0">Type:</span>
            
            <a href="{{ route('debt-loans.index', request()->except(['type_id', 'page'])) }}"
               class="px-3 py-1.5 rounded-xl font-semibold transition shrink-0 {{ !request('type_id') ? 'bg-amber-600 text-white shadow-sm' : 'bg-gray-100 dark:bg-gray-700/70 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700' }}">
                All ({{ $summary['count'] }})
            </a>

            @foreach($transactionTypes as $t)
                <a href="{{ route('debt-loans.index', array_merge(request()->except(['page']), ['type_id' => $t->id])) }}"
                   class="px-3 py-1.5 rounded-xl font-semibold transition shrink-0 flex items-center gap-1.5 {{ request('type_id') == $t->id ? 'bg-amber-600 text-white shadow-sm ring-2 ring-amber-500' : 'bg-gray-100 dark:bg-gray-700/70 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700' }}">
                    <span>{{ $t->name }}</span>
                </a>
            @endforeach
        </div>

        {{-- Collapsible Advanced Filters Section --}}
        <div x-show="advancedFiltersOpen" x-transition x-cloak class="pt-3 border-t border-gray-100 dark:border-gray-700/80">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">

                {{-- Account Filter --}}
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Account</label>
                    <select
                        name="account_id"
                        onchange="this.form.submit()"
                        class="w-full text-xs py-2 px-3 bg-gray-50/50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 rounded-xl text-gray-900 dark:text-gray-100 focus:ring-amber-500 focus:border-amber-500">
                        <option value="">All Accounts</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ request('account_id') == $acc->id ? 'selected' : '' }}>
                                {{ $acc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Date Range (From & To) --}}
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">From Date</label>
                    <input
                        type="date"
                        name="from_date"
                        value="{{ request('from_date') }}"
                        class="w-full text-xs py-2 px-3 bg-gray-50/50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 rounded-xl text-gray-900 dark:text-gray-100 focus:ring-amber-500 focus:border-amber-500" />
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">To Date</label>
                    <input
                        type="date"
                        name="to_date"
                        value="{{ request('to_date') }}"
                        class="w-full text-xs py-2 px-3 bg-gray-50/50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 rounded-xl text-gray-900 dark:text-gray-100 focus:ring-amber-500 focus:border-amber-500" />
                </div>

                {{-- Sort By --}}
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Sort By</label>
                    <select
                        name="sort"
                        onchange="this.form.submit()"
                        class="w-full text-xs py-2 px-3 bg-gray-50/50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 rounded-xl text-gray-900 dark:text-gray-100 focus:ring-amber-500 focus:border-amber-500">
                        <option value="date_desc" {{ request('sort', 'date_desc') === 'date_desc' ? 'selected' : '' }}>Date: Newest First</option>
                        <option value="date_asc" {{ request('sort') === 'date_asc' ? 'selected' : '' }}>Date: Oldest First</option>
                        <option value="amount_desc" {{ request('sort') === 'amount_desc' ? 'selected' : '' }}>Amount: High to Low</option>
                        <option value="amount_asc" {{ request('sort') === 'amount_asc' ? 'selected' : '' }}>Amount: Low to High</option>
                    </select>
                </div>

                {{-- Rows Per Page --}}
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Per Page</label>
                    <select
                        name="per_page"
                        onchange="this.form.submit()"
                        class="w-full text-xs py-2 px-3 bg-gray-50/50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 rounded-xl text-gray-900 dark:text-gray-100 focus:ring-amber-500 focus:border-amber-500">
                        <option value="10" {{ request('per_page', 10) == 10 ? 'selected' : '' }}>10 rows</option>
                        <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25 rows</option>
                        <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50 rows</option>
                        <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100 rows</option>
                    </select>
                </div>

                {{-- Reset Button --}}
                <div class="flex items-end justify-end gap-2 pt-1">
                    @if(request()->hasAny(['search', 'from_date', 'to_date', 'type_id', 'account_id', 'sort', 'per_page']))
                        <a href="{{ route('debt-loans.index', ['contact_id' => request('contact_id')]) }}"
                           class="inline-flex items-center gap-1 px-3 py-2 text-xs font-semibold text-rose-600 dark:text-rose-400 hover:text-rose-700 transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            <span>Reset Filters</span>
                        </a>
                    @endif
                    <a href="{{ route('debt-loans.index') }}"
                       class="inline-flex items-center gap-1 px-2.5 py-2 text-xs font-medium text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 transition">
                        <span>Deselect Person</span>
                    </a>
                    <button
                        type="submit"
                        class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-semibold shadow-sm transition">
                        Apply
                    </button>
                </div>

            </div>
        </div>

    </form>
</div>
