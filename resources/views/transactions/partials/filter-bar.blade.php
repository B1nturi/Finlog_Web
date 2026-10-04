{{-- === DYNAMIC FILTER BAR & CONTROLS === --}}
<div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700/80 rounded-2xl p-5 shadow-sm space-y-4">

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
                    placeholder="Search by note, category, account, contact, or amount..."
                    class="w-full pl-10 pr-10 py-2 text-sm bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-gray-900 dark:text-gray-100 placeholder-gray-400 transition" />
                @if(request('search'))
                    <a href="{{ route('transactions.index', request()->except('search')) }}" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </a>
                @endif
            </div>

            {{-- Date Quick Presets --}}
            <div class="flex items-center gap-1.5 text-xs overflow-x-auto no-scrollbar py-1 shrink-0 max-w-full">
                <span class="text-gray-500 dark:text-gray-400 mr-1 font-medium">Dates:</span>
                <button type="button" @click="setDatePreset('all')" class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition {{ (!request('from_date') && !request('to_date')) ? 'bg-indigo-50 dark:bg-indigo-950/60 border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300' : '' }}">All</button>
                <button type="button" @click="setDatePreset('today')" class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition">Today</button>
                <button type="button" @click="setDatePreset('week')" class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition">This Week</button>
                <button type="button" @click="setDatePreset('this_month')" class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition">This Month</button>
                <button type="button" @click="setDatePreset('last_month')" class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition">Last Month</button>
                <button type="button" @click="setDatePreset('this_year')" class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition">This Year</button>
            </div>
        </div>

        {{-- Second Row: Type Filter Pills & Advanced Toggle --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-gray-100 dark:border-gray-700/60">

            {{-- Type Pills --}}
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-1 shrink-0 max-w-full">
                <span class="text-xs text-gray-500 dark:text-gray-400 font-medium mr-1">Type:</span>

                <a href="{{ route('transactions.index', request()->except(['type_id', 'debt_loans'])) }}"
                    class="px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ !request('type_id') && !request('debt_loans') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600' }}">
                    All
                </a>

                <a href="{{ route('transactions.index', array_merge(request()->except('type_id'), ['debt_loans' => 1])) }}"
                    class="px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ request('debt_loans') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600' }}">
                    Debt/Loans
                </a>

                @php
                    $visibleTypeNames = request('debt_loans')
                        ? ['Borrow', 'Lend', 'Repay', 'Collect']
                        : ['Income', 'Expense', 'Transfer'];
                @endphp
                @foreach($transactionTypes->whereIn('name', $visibleTypeNames) as $type)
                    @php
                        $typeParams = array_merge(request()->query(), ['type_id' => $type->id]);
                        if (!request('debt_loans')) {
                            unset($typeParams['debt_loans']);
                        }
                        if (request('category_id')) {
                            $catType = $categoryTypeMap[request('category_id')] ?? null;
                            if (in_array($type->name, ['Income', 'Expense']) && $catType && $catType !== $type->name) {
                                unset($typeParams['category_id']);
                            } elseif (!in_array($type->name, ['Income', 'Expense'])) {
                                unset($typeParams['category_id']);
                            }
                        }
                    @endphp
                    <a href="{{ route('transactions.index', $typeParams) }}"
                        class="px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ request('type_id') == $type->id ? 'bg-indigo-600 text-white shadow-sm' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600' }}">
                        {{ $type->name }}
                    </a>
                @endforeach
            </div>

            {{-- Toggle Advanced Filters & Submit --}}
            <div class="flex items-center gap-2 self-end sm:self-auto">
                <button
                    type="button"
                    @click="advancedFiltersOpen = !advancedFiltersOpen"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 rounded-xl transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path>
                    </svg>
                    <span>Advanced Filters</span>
                    <svg class="w-3 h-3 transition-transform" :class="{ 'rotate-180': advancedFiltersOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                </button>

                <button type="submit" class="inline-flex items-center gap-1 px-4 py-1.5 bg-gray-900 dark:bg-gray-100 text-white dark:text-gray-900 rounded-xl text-xs font-semibold hover:bg-gray-800 dark:hover:bg-white transition">
                    Apply
                </button>
            </div>
        </div>

        {{-- Advanced Filters Expandable Drawer --}}
        <div x-show="advancedFiltersOpen" x-cloak x-transition class="pt-4 border-t border-gray-100 dark:border-gray-700/60 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3">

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

            {{-- Category Filter (type-aware) --}}
            <div>
                <label for="filter_category" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Category</label>
                <select id="filter_category" name="category_id" class="w-full text-xs bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">All Categories</option>
                    @if(!$selectedType || $selectedType->name === 'Expense')
                        @if(!$selectedType)<optgroup label="── Expense Categories ──">@endif
                        @foreach($categories->where('type', 'Expense') as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }} class="font-bold">
                                {{ $cat->name }} ({{ $cat->type }})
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
                                {{ $cat->name }} ({{ $cat->type }})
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

            {{-- Contact Filter --}}
            <div>
                <label for="filter_contact" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Contact (Debt/Loan)</label>
                <select id="filter_contact" name="contact_id" class="w-full text-xs bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">All Contacts</option>
                    @foreach($contacts as $contact)
                        <option value="{{ $contact->id }}" {{ request('contact_id') == $contact->id ? 'selected' : '' }}>
                            {{ $contact->name }}
                        </option>
                    @endforeach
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
