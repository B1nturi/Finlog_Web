{{-- === TRANSACTIONS FILTER BAR & CONTROLS (INCOME, EXPENSE, TRANSFER ONLY) === --}}
<div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-5 shadow-sm space-y-4">

    <form id="filter_form" method="GET" action="{{ route('transactions.index') }}" class="space-y-4">

        {{-- Top Row: Search + Date Presets --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">

            {{-- Search Box --}}
            <div class="relative flex-1 max-w-lg">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </div>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search by note, category, account, or amount..."
                    class="w-full pl-10 pr-10 py-2 text-sm bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-gray-900 dark:text-gray-100 placeholder-gray-400 transition" />
                @if(request('search'))
                    <a href="{{ route('transactions.index', request()->except('search')) }}" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </a>
                @endif
            </div>

            {{-- Date Quick Presets (Swipeable on mobile) --}}
            <div class="flex items-center gap-1.5 text-xs overflow-x-auto no-scrollbar py-1 shrink-0 max-w-full">
                <span class="text-gray-500 dark:text-gray-400 mr-1 font-medium shrink-0">Dates:</span>
                <button type="button" @click="setDatePreset('all')" class="shrink-0 px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition {{ (!request('from_date') && !request('to_date')) ? 'bg-indigo-50 dark:bg-indigo-950/60 border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300' : '' }}">All</button>
                <button type="button" @click="setDatePreset('today')" class="shrink-0 px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition">Today</button>
                <button type="button" @click="setDatePreset('week')" class="shrink-0 px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition">This Week</button>
                <button type="button" @click="setDatePreset('this_month')" class="shrink-0 px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition">This Month</button>
                <button type="button" @click="setDatePreset('last_month')" class="shrink-0 px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition">Last Month</button>
                <button type="button" @click="setDatePreset('this_year')" class="shrink-0 px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition">This Year</button>
            </div>
        </div>

        {{-- Second Row: Type Filter Pills & Advanced Toggle --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-gray-100 dark:border-gray-700/60">

            {{-- Type Pills (Income, Expense, Transfer ONLY) --}}
            <div class="flex items-center gap-1.5 text-xs overflow-x-auto no-scrollbar py-1 shrink-0 max-w-full">
                <span class="text-xs text-gray-500 dark:text-gray-400 font-medium mr-1 shrink-0">Type:</span>

                <a href="{{ route('transactions.index', request()->except(['type_id'])) }}"
                    class="shrink-0 px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ !request('type_id') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600' }}">
                    All
                </a>

                @foreach($transactionTypes as $type)
                    @php
                        $isActive = (string) request('type_id') === (string) $type->id;
                        $colorStyles = match($type->name) {
                            'Income' => $isActive ? 'bg-emerald-600 text-white shadow-sm' : 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800',
                            'Expense' => $isActive ? 'bg-rose-600 text-white shadow-sm' : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800',
                            'Transfer' => $isActive ? 'bg-sky-600 text-white shadow-sm' : 'bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800',
                            default => 'bg-gray-100 text-gray-700'
                        };
                    @endphp
                    <a href="{{ route('transactions.index', array_merge(request()->except('type_id'), ['type_id' => $type->id])) }}"
                        class="shrink-0 px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ $colorStyles }}">
                        {{ $type->name }}
                    </a>
                @endforeach
            </div>

            {{-- Right: Advanced Filters Button & Controls --}}
            <div class="flex items-center gap-2 self-end sm:self-auto">
                <button
                    type="button"
                    @click="advancedFiltersOpen = !advancedFiltersOpen"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border transition"
                    :class="advancedFiltersOpen ? 'bg-indigo-50 border-indigo-200 text-indigo-700 dark:bg-indigo-950/60 dark:border-indigo-800 dark:text-indigo-300' : 'bg-gray-50 border-gray-200 text-gray-600 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 hover:bg-gray-100'">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                    </svg>
                    <span>Filters</span>
                    @if(request('account_id') || request('category_id') || request('from_date') || request('to_date') || request('sort'))
                        <span class="w-2 h-2 rounded-full bg-indigo-600 dark:bg-indigo-400"></span>
                    @endif
                </button>

                @if(request()->anyFilled(['type_id', 'account_id', 'category_id', 'search', 'from_date', 'to_date', 'sort']))
                    <a href="{{ route('transactions.index') }}" class="px-2.5 py-1.5 text-xs text-gray-500 hover:text-gray-800 dark:hover:text-gray-200 transition">
                        Reset
                    </a>
                @endif

                <button type="submit" class="inline-flex items-center gap-1 px-4 py-1.5 bg-gray-900 dark:bg-gray-100 text-white dark:text-gray-900 rounded-xl text-xs font-semibold hover:bg-gray-800 dark:hover:bg-white transition">
                    Apply
                </button>
            </div>
        </div>

        {{-- Advanced Filters Expandable Drawer --}}
        <div x-show="advancedFiltersOpen" x-cloak x-transition class="pt-4 border-t border-gray-100 dark:border-gray-700/60 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">

            {{-- Account Filter --}}
            <div>
                <label for="filter_account" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Account</label>
                <select id="filter_account" name="account_id" class="w-full text-xs bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">All Accounts</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" {{ request('account_id') == $acc->id ? 'selected' : '' }}>
                            {{ $acc->name }} (৳{{ number_format($acc->balance, 2) }})
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Category Filter (Income/Expense categories) --}}
            <div>
                <label for="filter_category" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Category</label>
                <select id="filter_category" name="category_id" class="w-full text-xs bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">All Categories</option>
                    @if(!$selectedType || $selectedType->name === 'Expense')
                        @if(!$selectedType)<optgroup label="── Expense Categories ──">@endif
                        @foreach($categories->where('type', 'Expense') as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }} class="font-bold">
                                {{ $cat->name }}
                            </option>
                            @foreach($cat->children->where('type', 'Expense') as $child)
                                <option value="{{ $child->id }}" {{ request('category_id') == $child->id ? 'selected' : '' }}>
                                    &nbsp;&nbsp;↳ {{ $child->name }}
                                </option>
                            @endforeach
                        @endforeach
                        @if(!$selectedType)</optgroup>@endif
                    @endif

                    @if(!$selectedType || $selectedType->name === 'Income')
                        @if(!$selectedType)<optgroup label="── Income Categories ──">@endif
                        @foreach($categories->where('type', 'Income') as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }} class="font-bold">
                                {{ $cat->name }}
                            </option>
                            @foreach($cat->children->where('type', 'Income') as $child)
                                <option value="{{ $child->id }}" {{ request('category_id') == $child->id ? 'selected' : '' }}>
                                    &nbsp;&nbsp;↳ {{ $child->name }}
                                </option>
                            @endforeach
                        @endforeach
                        @if(!$selectedType)</optgroup>@endif
                    @endif
                </select>
            </div>

            {{-- From Date --}}
            <div>
                <label for="filter_from_date" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">From Date</label>
                <input id="filter_from_date" name="from_date" type="date" value="{{ request('from_date') }}" class="w-full text-xs bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            {{-- To Date --}}
            <div>
                <label for="filter_to_date" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">To Date</label>
                <input id="filter_to_date" name="to_date" type="date" value="{{ request('to_date') }}" class="w-full text-xs bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500" />
            </div>

            {{-- Sort By --}}
            <div>
                <label for="filter_sort" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Sort By</label>
                <select id="filter_sort" name="sort" class="w-full text-xs bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="date_desc" {{ request('sort') == 'date_desc' ? 'selected' : '' }}>Date: Newest First</option>
                    <option value="date_asc" {{ request('sort') == 'date_asc' ? 'selected' : '' }}>Date: Oldest First</option>
                    <option value="amount_desc" {{ request('sort') == 'amount_desc' ? 'selected' : '' }}>Amount: High to Low</option>
                    <option value="amount_asc" {{ request('sort') == 'amount_asc' ? 'selected' : '' }}>Amount: Low to High</option>
                </select>
            </div>

            {{-- Per Page --}}
            <div>
                <label for="filter_per_page" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Per Page</label>
                <select id="filter_per_page" name="per_page" class="w-full text-xs bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="10" {{ request('per_page') == '10' ? 'selected' : '' }}>10 entries</option>
                    <option value="25" {{ request('per_page') == '25' ? 'selected' : '' }}>25 entries</option>
                    <option value="50" {{ request('per_page') == '50' ? 'selected' : '' }}>50 entries</option>
                    <option value="100" {{ request('per_page') == '100' ? 'selected' : '' }}>100 entries</option>
                </select>
            </div>

            @if(request('type_id'))
                <input type="hidden" name="type_id" value="{{ request('type_id') }}" />
            @endif
        </div>

    </form>

</div>
