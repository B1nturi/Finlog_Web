<x-app-layout>
    <!-- Alpine Data & Interaction Controller -->
    <div x-data="{
        transactionTypes: @js($transactionTypes->mapWithKeys(fn ($type) => [$type->id => ['name' => $type->name, 'operation' => $type->operation]])),
        createTab: 'single',
        advancedFiltersOpen: {{ (request('account_id') || request('category_id') || request('contact_id') || request('sort') || request('per_page')) ? 'true' : 'false' }},
        
        // Single Entry Form State
        singleTx: {
            transaction_type_id: '{{ $transactionTypes->firstWhere('name', 'Expense')?->id ?? $transactionTypes->first()?->id }}',
            account_id: '{{ $accounts->first()?->id ?? '' }}',
            to_account_id: '',
            category_id: '',
            contact_id: '',
            amount: '',
            transaction_date: '{{ date('Y-m-d') }}',
            notes: ''
        },

        // Bulk Entry State
        bulkRows: [
            { id: Date.now() + Math.random(), type: '{{ $transactionTypes->firstWhere('name', 'Expense')?->id ?? '' }}', account: '{{ $accounts->first()?->id ?? '' }}', to_account: '', category: '', contact: '', amount: '', date: '{{ date('Y-m-d') }}', notes: '' }
        ],
        addBulkRow() {
            const lastRow = this.bulkRows[this.bulkRows.length - 1];
            this.bulkRows.push({
                id: Date.now() + Math.random(),
                type: lastRow ? lastRow.type : '{{ $transactionTypes->firstWhere('name', 'Expense')?->id ?? '' }}',
                account: lastRow ? lastRow.account : '{{ $accounts->first()?->id ?? '' }}',
                to_account: '',
                category: '',
                contact: '',
                amount: '',
                date: lastRow ? lastRow.date : '{{ date('Y-m-d') }}',
                notes: ''
            });
        },
        removeBulkRow(id) {
            if (this.bulkRows.length > 1) {
                this.bulkRows = this.bulkRows.filter(r => r.id !== id);
            }
        },
        get bulkTotal() {
            return this.bulkRows.reduce((sum, r) => sum + (parseFloat(r.amount) || 0), 0);
        },

        // Editing State
        editingTransaction: { 
            id: null, 
            transaction_type_id: '', 
            account_id: '', 
            to_account_id: '', 
            category_id: '', 
            contact_id: '', 
            amount: '', 
            transaction_date: '', 
            notes: '' 
        },

        // Type Helpers
        typeFor(typeId) {
            return this.transactionTypes[typeId] || null;
        },
        typeName(typeId) {
            return this.typeFor(typeId)?.name || '';
        },
        categoryType(typeId) {
            return this.typeName(typeId) === 'Income' ? 'Income' : (this.typeName(typeId) === 'Expense' ? 'Expense' : '');
        },
        showCategory(typeId) {
            return ['Income', 'Expense'].includes(this.typeName(typeId));
        },
        showContact(typeId) {
            return ['Borrow', 'Lend', 'Repay', 'Collect'].includes(this.typeName(typeId));
        },
        showToAccount(typeId) {
            return this.typeName(typeId) === 'Transfer';
        },

        // Sync helper for dynamic fields
        syncFields(obj, typeField, toAccField, catField, conField) {
            const tId = obj[typeField];
            if (!this.showToAccount(tId)) obj[toAccField] = '';
            if (!this.showCategory(tId)) obj[catField] = '';
            if (!this.showContact(tId)) obj[conField] = '';
        },

        openEditModal(transaction) {
            this.editingTransaction.id = transaction.id;
            this.editingTransaction.transaction_type_id = String(transaction.transaction_type_id);
            this.editingTransaction.account_id = String(transaction.account_id);
            this.editingTransaction.to_account_id = transaction.to_account_id ? String(transaction.to_account_id) : '';
            this.editingTransaction.category_id = transaction.category_id ? String(transaction.category_id) : '';
            this.editingTransaction.contact_id = transaction.contact_id ? String(transaction.contact_id) : '';
            this.editingTransaction.amount = transaction.amount;
            this.editingTransaction.transaction_date = transaction.transaction_date ? transaction.transaction_date.split('T')[0] : '';
            this.editingTransaction.notes = transaction.notes || '';
            this.syncFields(this.editingTransaction, 'transaction_type_id', 'to_account_id', 'category_id', 'contact_id');
            $dispatch('open-modal', 'edit-transaction-modal');
        },

        // Date Presets
        setDatePreset(preset) {
            const today = new Date();
            const formatDate = (d) => {
                const y = d.getFullYear();
                const m = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                return `${y}-${m}-${day}`;
            };
            let from = '';
            let to = '';

            if (preset === 'today') {
                from = to = formatDate(today);
            } else if (preset === 'week') {
                const now = new Date(today);
                const day = now.getDay();
                const diff = now.getDate() - day + (day === 0 ? -6 : 1);
                const startOfWeek = new Date(now.setDate(diff));
                const endOfWeek = new Date(startOfWeek);
                endOfWeek.setDate(startOfWeek.getDate() + 6);
                from = formatDate(startOfWeek);
                to = formatDate(endOfWeek);
            } else if (preset === 'this_month') {
                const start = new Date(today.getFullYear(), today.getMonth(), 1);
                const end = new Date(today.getFullYear(), today.getMonth() + 1, 0);
                from = formatDate(start);
                to = formatDate(end);
            } else if (preset === 'last_month') {
                const start = new Date(today.getFullYear(), today.getMonth() - 1, 1);
                const end = new Date(today.getFullYear(), today.getMonth(), 0);
                from = formatDate(start);
                to = formatDate(end);
            } else if (preset === 'this_year') {
                const start = new Date(today.getFullYear(), 0, 1);
                const end = new Date(today.getFullYear(), 11, 31);
                from = formatDate(start);
                to = formatDate(end);
            } else if (preset === 'all') {
                from = '';
                to = '';
            }

            document.getElementById('filter_from_date').value = from;
            document.getElementById('filter_to_date').value = to;
            document.getElementById('filter_form').submit();
        },

        // SweetAlert2 Delete Confirmation
        confirmDelete(formId, txDetails) {
            if (window.Swal) {
                Swal.fire({
                    title: 'Delete Transaction?',
                    html: `Are you sure you want to delete this <b>${txDetails}</b> transaction?<br><span class='text-xs text-gray-500'>Account balances will be automatically recalculated.</span>`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#ef4444',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Yes, delete it',
                    cancelButtonText: 'Cancel',
                    reverseButtons: true,
                    focusCancel: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById(formId).submit();
                    }
                });
            } else {
                if (confirm('Are you sure you want to delete this transaction? Account balances will be recalculated.')) {
                    document.getElementById(formId).submit();
                }
            }
        },

        // Export Current View to CSV
        exportToCSV() {
            const table = document.getElementById('transactions-table');
            if (!table) return;

            let csv = [];
            const quote = String.fromCharCode(34);
            const rows = table.querySelectorAll('tr');

            for (let i = 0; i < rows.length; i++) {
                let row = [], cols = rows[i].querySelectorAll('td, th');
                // Exclude the last column (Actions)
                for (let j = 0; j < cols.length - 1; j++) {
                    let text = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, ' ').replace(/\s+/g, ' ').trim();
                    text = text.replace(new RegExp(quote, 'g'), quote + quote);
                    row.push(quote + text + quote);
                }
                if (row.length > 0) csv.push(row.join(','));
            }

            const csvFile = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
            const downloadLink = document.createElement('a');
            downloadLink.download = 'transactions_' + new Date().toISOString().split('T')[0] + '.csv';
            downloadLink.href = window.URL.createObjectURL(csvFile);
            downloadLink.style.display = 'none';
            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);
        },

        init() {
            // Auto open create modal if requested via query string
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('open_create') === '1') {
                $dispatch('open-modal', 'create-transaction-modal');
            }
        }
    }">
        <!-- Page Header -->
        <x-slot name="header">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="font-bold text-3xl text-gray-900 dark:text-gray-100 tracking-tight">
                        {{ __('Transactions') }}
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Track, filter, and record all income, expenses, and account transfers.
                    </p>
                </div>
                
                <div class="flex items-center gap-3">
                    <!-- Export CSV Button -->
                    <button 
                        type="button"
                        @click="exportToCSV()"
                        class="inline-flex items-center gap-2 px-3.5 py-2.5 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl font-medium text-xs text-gray-700 dark:text-gray-200 uppercase tracking-wider shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition ease-in-out duration-150">
                        <svg class="w-4 h-4 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <span>Export CSV</span>
                    </button>

                    <!-- Add Transaction Button -->
                    <button 
                        type="button"
                        x-data=""
                        x-on:click.prevent="$dispatch('open-modal', 'create-transaction-modal')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-wider shadow-sm hover:shadow transition ease-in-out duration-150 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>Add Transaction</span>
                    </button>
                </div>
            </div>
        </x-slot>

        <div class="space-y-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            
            <!-- Alert / Status Notifications -->
            @if (session('status'))
                <div 
                    x-data="{ show: true }"
                    x-show="show"
                    x-init="setTimeout(() => show = false, 4500)"
                    class="flex items-center gap-3 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 px-4 py-3 rounded-xl shadow-sm transition-all duration-500" role="alert">
                    <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    </svg>
                    <span class="text-sm font-medium">{{ session('status') }}</span>
                </div>
            @endif

            <!-- Validation Errors for Transactions -->
            @if ($errors->any())
                <div class="bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-300 px-4 py-3.5 rounded-xl shadow-sm">
                    <div class="flex items-center gap-2 font-semibold text-sm mb-1">
                        <svg class="w-4 h-4 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                        </svg>
                        <span>Please correct the errors below:</span>
                    </div>
                    <ul class="list-disc list-inside text-xs space-y-0.5 ml-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- === LIVE FINANCIAL METRICS SUMMARY CARDS === -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                
                <!-- Card 1: Total Inflow -->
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

                <!-- Card 2: Total Outflow -->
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

                <!-- Card 3: Net Flow -->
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

                <!-- Card 4: Filtered Count & Clear -->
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

            <!-- === DYNAMIC FILTER BAR & CONTROLS === -->
            <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700/80 rounded-2xl p-5 shadow-sm space-y-4">
                
                <!-- Main Search & Quick Type Pills -->
                <form id="filter_form" method="GET" action="{{ route('transactions.index') }}" class="space-y-4">
                    
                    <!-- Top Row: Search + Date Presets -->
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        
                        <!-- Search Box -->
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

                        <!-- Date Quick Presets -->
                        <div class="flex items-center flex-wrap gap-1.5 text-xs">
                            <span class="text-gray-500 dark:text-gray-400 mr-1 font-medium">Dates:</span>
                            <button type="button" @click="setDatePreset('all')" class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition {{ (!request('from_date') && !request('to_date')) ? 'bg-indigo-50 dark:bg-indigo-950/60 border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300' : '' }}">All</button>
                            <button type="button" @click="setDatePreset('today')" class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition">Today</button>
                            <button type="button" @click="setDatePreset('week')" class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition">This Week</button>
                            <button type="button" @click="setDatePreset('this_month')" class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition">This Month</button>
                            <button type="button" @click="setDatePreset('last_month')" class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition">Last Month</button>
                            <button type="button" @click="setDatePreset('this_year')" class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium transition">This Year</button>
                        </div>
                    </div>

                    <!-- Second Row: Type Filter Pills & Advanced Toggle -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-gray-100 dark:border-gray-700/60">
                        
                        <!-- Type Pills -->
                        <div class="flex items-center flex-wrap gap-2">
                            <span class="text-xs text-gray-500 dark:text-gray-400 font-medium mr-1">Type:</span>
                            
                            <!-- All Types -->
                            <a href="{{ route('transactions.index', request()->except('type_id')) }}" 
                                class="px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ !request('type_id') ? 'bg-indigo-600 text-white shadow-sm' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600' }}">
                                All
                            </a>

                            @foreach($transactionTypes as $type)
                                <a href="{{ route('transactions.index', array_merge(request()->query(), ['type_id' => $type->id])) }}"
                                    class="px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ request('type_id') == $type->id ? 'bg-indigo-600 text-white shadow-sm' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600' }}">
                                    {{ $type->name }}
                                </a>
                            @endforeach
                        </div>

                        <!-- Toggle Advanced Filters & Submit -->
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

                    <!-- Advanced Filters Expandable Drawer -->
                    <div x-show="advancedFiltersOpen" x-cloak x-transition class="pt-4 border-t border-gray-100 dark:border-gray-700/60 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3">
                        
                        <!-- Account Filter -->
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

                        <!-- Category Filter -->
                        <div>
                            <label for="filter_category" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Category</label>
                            <select id="filter_category" name="category_id" class="w-full text-xs bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="">All Categories</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }} class="font-bold">
                                        {{ $cat->name }}
                                    </option>
                                    @foreach($cat->children as $child)
                                        <option value="{{ $child->id }}" {{ request('category_id') == $child->id ? 'selected' : '' }}>
                                            &nbsp;&nbsp;↳ {{ $child->name }}
                                        </option>
                                    @endforeach
                                @endforeach
                            </select>
                        </div>

                        <!-- Contact Filter -->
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

                        <!-- Date From & To -->
                        <div>
                            <label for="filter_from_date" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">From Date</label>
                            <input id="filter_from_date" name="from_date" type="date" value="{{ request('from_date') }}" class="w-full text-xs bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500" />
                        </div>

                        <div>
                            <label for="filter_to_date" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">To Date</label>
                            <input id="filter_to_date" name="to_date" type="date" value="{{ request('to_date') }}" class="w-full text-xs bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500" />
                        </div>

                        <!-- Sort By & Per Page -->
                        <div>
                            <label for="filter_sort" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Sort By</label>
                            <select id="filter_sort" name="sort" class="w-full text-xs bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="date_desc" {{ request('sort') == 'date_desc' ? 'selected' : '' }}>Date: Newest First</option>
                                <option value="date_asc" {{ request('sort') == 'date_asc' ? 'selected' : '' }}>Date: Oldest First</option>
                                <option value="amount_desc" {{ request('sort') == 'amount_desc' ? 'selected' : '' }}>Amount: High to Low</option>
                                <option value="amount_asc" {{ request('sort') == 'amount_asc' ? 'selected' : '' }}>Amount: Low to High</option>
                            </select>
                        </div>

                        <div>
                            <label for="filter_per_page" class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Per Page</label>
                            <select id="filter_per_page" name="per_page" class="w-full text-xs bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="10" {{ request('per_page') == '10' ? 'selected' : '' }}>10 entries</option>
                                <option value="25" {{ request('per_page') == '25' ? 'selected' : '' }}>25 entries</option>
                                <option value="50" {{ request('per_page') == '50' ? 'selected' : '' }}>50 entries</option>
                                <option value="100" {{ request('per_page') == '100' ? 'selected' : '' }}>100 entries</option>
                            </select>
                        </div>

                    </div>
                </form>

            </div>

            <!-- === TRANSACTIONS LIST (DESKTOP TABLE + MOBILE CARDS) === -->
            <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700/80 rounded-2xl shadow-sm overflow-hidden">
                
                <!-- Desktop Table View -->
                <div class="hidden md:block overflow-x-auto">
                    <table id="transactions-table" class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50/80 dark:bg-gray-900/40">
                            <tr>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Account(s)</th>
                                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Category & Notes</th>
                                <th scope="col" class="px-6 py-3.5 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Amount</th>
                                <th scope="col" class="px-6 py-3.5 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 bg-white dark:bg-gray-800">
                            @forelse ($transactions as $tx)
                                @php
                                    $typeName = $tx->transactionType->name ?? '';
                                    $operation = $tx->transactionType->operation ?? '';

                                    // Color & Badge Configuration
                                    if ($typeName === 'Income') {
                                        $badgeBg = 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800';
                                        $amountColor = 'text-emerald-600 dark:text-emerald-400';
                                        $sign = '+';
                                    } elseif ($typeName === 'Expense') {
                                        $badgeBg = 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-200 dark:border-rose-800';
                                        $amountColor = 'text-rose-600 dark:text-rose-400';
                                        $sign = '-';
                                    } elseif ($typeName === 'Transfer') {
                                        $badgeBg = 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300 border border-sky-200 dark:border-sky-800';
                                        $amountColor = 'text-sky-600 dark:text-sky-400';
                                        $sign = '⇄';
                                    } elseif (in_array($typeName, ['Borrow', 'Collect'])) {
                                        $badgeBg = 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200 dark:border-amber-800';
                                        $amountColor = 'text-amber-600 dark:text-amber-400';
                                        $sign = '+';
                                    } else { // Lend, Repay
                                        $badgeBg = 'bg-purple-50 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300 border border-purple-200 dark:border-purple-800';
                                        $amountColor = 'text-purple-600 dark:text-purple-400';
                                        $sign = '-';
                                    }
                                @endphp
                                <tr class="hover:bg-gray-50/75 dark:hover:bg-gray-700/20 transition duration-150 group">
                                    <!-- Date -->
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100 font-medium">
                                        <div class="flex items-center gap-2">
                                            <span class="w-2 h-2 rounded-full {{ $operation === 'add' ? 'bg-emerald-500' : ($operation === 'subtract' ? 'bg-rose-500' : 'bg-sky-500') }}"></span>
                                            <span>{{ \Carbon\Carbon::parse($tx->transaction_date)->format('M d, Y') }}</span>
                                        </div>
                                    </td>

                                    <!-- Type Badge -->
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold {{ $badgeBg }}">
                                            {{ $typeName }}
                                        </span>
                                    </td>

                                    <!-- Account(s) -->
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 dark:text-gray-300">
                                        @if($tx->toAccount)
                                            <div class="flex items-center gap-1.5 font-medium">
                                                <span class="text-gray-900 dark:text-gray-100 font-semibold">{{ $tx->account->name ?? 'N/A' }}</span>
                                                <svg class="w-4 h-4 text-sky-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                                                </svg>
                                                <span class="text-gray-900 dark:text-gray-100 font-semibold">{{ $tx->toAccount->name }}</span>
                                            </div>
                                        @else
                                            <div class="flex items-center gap-1.5 font-medium">
                                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                                </svg>
                                                <span>{{ $tx->account->name ?? 'N/A' }}</span>
                                            </div>
                                        @endif
                                    </td>

                                    <!-- Category & Notes -->
                                    <td class="px-6 py-4 text-sm">
                                        <div class="space-y-1">
                                            @if($tx->category)
                                                <div class="inline-flex items-center gap-1 font-semibold text-gray-900 dark:text-gray-100">
                                                    <span>{{ $tx->category->name }}</span>
                                                </div>
                                            @elseif($tx->contact)
                                                <div class="inline-flex items-center gap-1 text-xs font-semibold px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200">
                                                    <svg class="w-3 h-3 text-gray-500" fill="currentColor" viewBox="0 0 20 20">
                                                        <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path>
                                                    </svg>
                                                    <span>{{ $tx->contact->name }}</span>
                                                </div>
                                            @else
                                                <span class="text-gray-400 italic text-xs">Uncategorized</span>
                                            @endif

                                            @if($tx->notes)
                                                <div class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1">
                                                    <svg class="w-3 h-3 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"></path>
                                                    </svg>
                                                    <span class="truncate max-w-xs">{{ $tx->notes }}</span>
                                                </div>
                                            @endif
                                        </div>
                                    </td>

                                    <!-- Amount -->
                                    <td class="px-6 py-4 whitespace-nowrap text-right">
                                        <span class="text-base font-black tracking-tight {{ $amountColor }}">
                                            {{ $sign }}৳{{ number_format($tx->amount, 2) }}
                                        </span>
                                    </td>

                                    <!-- Actions -->
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex items-center justify-end gap-2">
                                            <!-- Edit Button -->
                                            <button 
                                                type="button"
                                                @click="openEditModal(@js($tx))"
                                                class="p-1.5 text-gray-500 hover:text-indigo-600 dark:text-gray-400 dark:hover:text-indigo-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition"
                                                title="Edit Transaction">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </button>
                                            
                                            <!-- Delete Form with SweetAlert2 -->
                                            <form id="delete-form-{{ $tx->id }}" action="{{ route('transactions.destroy', $tx->id) }}" method="POST" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button 
                                                    type="button" 
                                                    @click="confirmDelete('delete-form-{{ $tx->id }}', '{{ $typeName }} (৳{{ number_format($tx->amount, 2) }})')"
                                                    class="p-1.5 text-gray-500 hover:text-red-600 dark:text-gray-400 dark:hover:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 rounded-lg transition"
                                                    title="Delete Transaction">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-16 text-center">
                                        <div class="max-w-sm mx-auto flex flex-col items-center">
                                            <div class="w-14 h-14 rounded-2xl bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-gray-400 mb-3">
                                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                </svg>
                                            </div>
                                            <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">No transactions found</h3>
                                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">No records match your selected filters or date range.</p>
                                            <div class="mt-4 flex gap-2">
                                                <a href="{{ route('transactions.index') }}" class="px-3.5 py-2 text-xs font-semibold text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 rounded-xl transition">
                                                    Reset Filters
                                                </a>
                                                <button type="button" @click="$dispatch('open-modal', 'create-transaction-modal')" class="px-3.5 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl transition">
                                                    + Add Transaction
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Card View (shown only on small screens) -->
                <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/60">
                    @forelse ($transactions as $tx)
                        @php
                            $typeName = $tx->transactionType->name ?? '';
                            $operation = $tx->transactionType->operation ?? '';

                            if ($typeName === 'Income') {
                                $badgeBg = 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800';
                                $amountColor = 'text-emerald-600 dark:text-emerald-400';
                                $sign = '+';
                            } elseif ($typeName === 'Expense') {
                                $badgeBg = 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-200 dark:border-rose-800';
                                $amountColor = 'text-rose-600 dark:text-rose-400';
                                $sign = '-';
                            } elseif ($typeName === 'Transfer') {
                                $badgeBg = 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300 border border-sky-200 dark:border-sky-800';
                                $amountColor = 'text-sky-600 dark:text-sky-400';
                                $sign = '⇄';
                            } else {
                                $badgeBg = 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200 dark:border-amber-800';
                                $amountColor = 'text-amber-600 dark:text-amber-400';
                                $sign = $operation === 'add' ? '+' : '-';
                            }
                        @endphp
                        <div class="p-4 space-y-3">
                            <!-- Top: Date + Badge -->
                            <div class="flex items-center justify-between">
                                <div class="text-xs text-gray-500 dark:text-gray-400 font-medium">
                                    {{ \Carbon\Carbon::parse($tx->transaction_date)->format('M d, Y') }}
                                </div>
                                <span class="px-2 py-0.5 rounded-lg text-xs font-semibold {{ $badgeBg }}">
                                    {{ $typeName }}
                                </span>
                            </div>

                            <!-- Middle: Category & Amount -->
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="font-bold text-gray-900 dark:text-gray-100 text-sm">
                                        {{ $tx->category->name ?? ($tx->contact->name ?? 'Transfer') }}
                                    </h4>
                                    @if($tx->notes)
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 line-clamp-1">{{ $tx->notes }}</p>
                                    @endif
                                </div>
                                <div class="text-lg font-black tracking-tight {{ $amountColor }}">
                                    {{ $sign }}৳{{ number_format($tx->amount, 2) }}
                                </div>
                            </div>

                            <!-- Bottom: Account + Actions -->
                            <div class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-700/50 text-xs text-gray-500">
                                <div>
                                    @if($tx->toAccount)
                                        <span>{{ $tx->account->name }} ➔ {{ $tx->toAccount->name }}</span>
                                    @else
                                        <span>Account: <b class="text-gray-700 dark:text-gray-300">{{ $tx->account->name ?? 'N/A' }}</b></span>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2">
                                    <button type="button" @click="openEditModal(@js($tx))" class="p-1 text-indigo-600 font-semibold hover:underline">
                                        Edit
                                    </button>
                                    <span class="text-gray-300">|</span>
                                    <button type="button" @click="confirmDelete('delete-form-{{ $tx->id }}', '{{ $typeName }} (৳{{ number_format($tx->amount, 2) }})')" class="p-1 text-red-600 font-semibold hover:underline">
                                        Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-sm text-gray-500">
                            No transactions found matching your criteria.
                        </div>
                    @endforelse
                </div>
                
                <!-- Pagination -->
                @if($transactions->hasPages())
                    <div class="px-6 py-4 bg-gray-50/80 dark:bg-gray-900/40 border-t border-gray-200 dark:border-gray-700">
                        {{ $transactions->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- ==================== CREATE TRANSACTIONS MODAL (DUAL MODE) ==================== -->
        <x-modal name="create-transaction-modal" :show="$errors->any()" maxWidth="4xl" focusable>
            <div class="p-6">
                <!-- Modal Title & Mode Switcher Tabs -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-gray-200 dark:border-gray-700 gap-3">
                    <div>
                        <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100 tracking-tight">
                            {{ __('Add Transaction') }}
                        </h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            Record a single entry or bulk batch multiple receipts.
                        </p>
                    </div>

                    <!-- Segmented Mode Tabs -->
                    <div class="inline-flex p-1 bg-gray-100 dark:bg-gray-800 rounded-xl">
                        <button 
                            type="button" 
                            @click="createTab = 'single'"
                            :class="createTab === 'single' ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900'"
                            class="px-4 py-1.5 text-xs font-semibold rounded-lg transition">
                            Single Entry
                        </button>
                        <button 
                            type="button" 
                            @click="createTab = 'bulk'"
                            :class="createTab === 'bulk' ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900'"
                            class="px-4 py-1.5 text-xs font-semibold rounded-lg transition flex items-center gap-1.5">
                            <span>Batch / Bulk Mode</span>
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-indigo-100 dark:bg-indigo-900 text-indigo-700 dark:text-indigo-300" x-text="bulkRows.length"></span>
                        </button>
                    </div>
                </div>

                <!-- ================= TAB 1: QUICK SINGLE TRANSACTION ================= -->
                <div x-show="createTab === 'single'" class="mt-5">
                    <form method="POST" action="{{ route('transactions.store') }}" class="space-y-5">
                        @csrf

                        <!-- Type Selector Pills -->
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-2">Transaction Type</label>
                            <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-7 gap-2">
                                @foreach($transactionTypes as $type)
                                    <button 
                                        type="button" 
                                        @click="singleTx.transaction_type_id = '{{ $type->id }}'; syncFields(singleTx, 'transaction_type_id', 'to_account_id', 'category_id', 'contact_id')"
                                        :class="singleTx.transaction_type_id == '{{ $type->id }}' ? 'bg-indigo-600 text-white shadow-md ring-2 ring-indigo-500' : 'bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-100'"
                                        class="py-2 px-2 rounded-xl text-xs font-semibold text-center transition">
                                        {{ $type->name }}
                                    </button>
                                @endforeach
                            </div>
                            <input type="hidden" name="transaction_type_id" x-model="singleTx.transaction_type_id" />
                        </div>

                        <!-- Amount & Date (Hero Row) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-gray-50 dark:bg-gray-900/60 p-4 rounded-2xl border border-gray-100 dark:border-gray-700/60">
                            <!-- Amount -->
                            <div>
                                <label for="single_amount" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Amount (৳)</label>
                                <div class="relative rounded-xl shadow-sm">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-500 font-bold text-base">
                                        ৳
                                    </div>
                                    <input 
                                        id="single_amount" 
                                        name="amount" 
                                        type="number" 
                                        step="0.01" 
                                        min="0.01" 
                                        x-model="singleTx.amount" 
                                        placeholder="0.00" 
                                        class="w-full pl-9 pr-4 py-2.5 text-xl font-bold bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-gray-900 dark:text-gray-100" 
                                        required 
                                        autofocus />
                                </div>
                            </div>

                            <!-- Date -->
                            <div>
                                <label for="single_date" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Date</label>
                                <input 
                                    id="single_date" 
                                    name="transaction_date" 
                                    type="date" 
                                    x-model="singleTx.transaction_date" 
                                    class="w-full py-3 px-3 text-sm bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-gray-900 dark:text-gray-100" 
                                    required />
                            </div>
                        </div>

                        <!-- Secondary Row: Accounts, Categories, Contacts -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- From Account -->
                            <div>
                                <label for="single_account" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                    <span x-text="showToAccount(singleTx.transaction_type_id) ? 'From Account (Source)' : 'Account'"></span>
                                </label>
                                <select 
                                    id="single_account" 
                                    name="account_id" 
                                    x-model="singleTx.account_id" 
                                    class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2.5 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500" 
                                    required>
                                    <option value="" disabled>Select Account...</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->name }} (৳{{ number_format($acc->balance, 2) }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- To Account (Only for Transfer) -->
                            <div x-show="showToAccount(singleTx.transaction_type_id)" x-cloak>
                                <label for="single_to_account" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                    To Account (Destination)
                                </label>
                                <select 
                                    id="single_to_account" 
                                    name="to_account_id" 
                                    x-model="singleTx.to_account_id" 
                                    :required="showToAccount(singleTx.transaction_type_id)"
                                    class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2.5 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">Select Destination Account...</option>
                                    @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" x-show="singleTx.account_id != '{{ $acc->id }}'">
                                            {{ $acc->name }} (৳{{ number_format($acc->balance, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Category (Income / Expense) -->
                            <div x-show="showCategory(singleTx.transaction_type_id)" x-cloak>
                                <label for="single_category" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                    Category
                                </label>
                                <select 
                                    id="single_category" 
                                    name="category_id" 
                                    x-model="singleTx.category_id" 
                                    class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2.5 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">Select Category...</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" class="font-bold" x-bind:disabled="categoryType(singleTx.transaction_type_id) !== '{{ $cat->type }}' || {{ $cat->children->isNotEmpty() ? 'true' : 'false' }}">{{ $cat->name }} (parent)</option>
                                        @foreach($cat->children as $child)
                                            <option value="{{ $child->id }}" x-show="categoryType(singleTx.transaction_type_id) === '{{ $child->type }}'">&nbsp;&nbsp;↳ {{ $child->name }}</option>
                                        @endforeach
                                    @endforeach
                                </select>
                            </div>

                            <!-- Contact (Borrow, Lend, Repay, Collect) -->
                            <div x-show="showContact(singleTx.transaction_type_id)" x-cloak>
                                <label for="single_contact" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                    Contact
                                </label>
                                <select 
                                    id="single_contact" 
                                    name="contact_id" 
                                    x-model="singleTx.contact_id" 
                                    class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2.5 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                                    <option value="">Select Contact...</option>
                                    @foreach($contacts as $contact)
                                        <option value="{{ $contact->id }}">{{ $contact->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Notes -->
                            <div class="sm:col-span-2">
                                <label for="single_notes" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                    Notes / Description (Optional)
                                </label>
                                <input 
                                    id="single_notes" 
                                    name="notes" 
                                    type="text" 
                                    x-model="singleTx.notes" 
                                    placeholder="e.g., Grocery shopping at Agora, Client retainer fee" 
                                    class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500" />
                            </div>
                        </div>

                        <!-- Footer Actions -->
                        <div class="pt-4 border-t border-gray-200 dark:border-gray-700 flex items-center justify-end gap-3">
                            <button type="button" x-on:click="$dispatch('close')" class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 transition">
                                Cancel
                            </button>
                            <button type="submit" class="px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-sm transition">
                                Save Transaction
                            </button>
                        </div>
                    </form>
                </div>

                <!-- ================= TAB 2: SPEED BULK / BATCH MODE ================= -->
                <div x-show="createTab === 'bulk'" class="mt-5">
                    <form method="POST" action="{{ route('transactions.store') }}">
                        @csrf

                        <!-- Batch Running Total Banner -->
                        <div class="flex items-center justify-between bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/80 px-4 py-3 rounded-xl mb-4">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-semibold text-indigo-900 dark:text-indigo-300">Batch Total:</span>
                                <span class="text-lg font-black text-indigo-600 dark:text-indigo-400">
                                    ৳<span x-text="bulkTotal.toFixed(2)"></span>
                                </span>
                            </div>
                            <div class="text-xs text-indigo-700 dark:text-indigo-300 font-medium">
                                <span x-text="bulkRows.length"></span> row(s) ready to insert
                            </div>
                        </div>

                        <!-- Scrollable Rows Container -->
                        <div class="space-y-3 max-h-[55vh] overflow-y-auto pr-1">
                            <template x-for="(row, index) in bulkRows" :key="row.id">
                                <div class="bg-gray-50 dark:bg-gray-900/60 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700/80 relative transition">
                                    
                                    <!-- Delete Row Button -->
                                    <button 
                                        type="button" 
                                        @click="removeBulkRow(row.id)" 
                                        x-show="bulkRows.length > 1" 
                                        class="absolute top-3 right-3 text-gray-400 hover:text-red-500 focus:outline-none transition" 
                                        title="Remove Row">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    </button>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 pt-1">
                                        
                                        <!-- Date -->
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-500 uppercase">Date</label>
                                            <input type="date" :name="'transactions[' + index + '][transaction_date]'" x-model="row.date" class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" required />
                                        </div>

                                        <!-- Type -->
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-500 uppercase">Type</label>
                                            <select :name="'transactions[' + index + '][transaction_type_id]'" x-model="row.type" @change="syncFields(row, 'type', 'to_account', 'category', 'contact')" class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" required>
                                                @foreach($transactionTypes as $t)
                                                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <!-- From Account -->
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-500 uppercase">Account</label>
                                            <select :name="'transactions[' + index + '][account_id]'" x-model="row.account" class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" required>
                                                @foreach($accounts as $acc)
                                                    <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <!-- Dynamic: Category / Contact / ToAccount -->
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-500 uppercase">Detail</label>
                                            
                                            <!-- Category Dropdown -->
                                            <template x-if="showCategory(row.type)">
                                                <select :name="'transactions[' + index + '][category_id]'" x-model="row.category" class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100">
                                                    <option value="">Category...</option>
                                                    @foreach($categories as $cat)
                                                        <option value="{{ $cat->id }}" x-bind:disabled="categoryType(row.type) !== '{{ $cat->type }}' || {{ $cat->children->isNotEmpty() ? 'true' : 'false' }}">{{ $cat->name }} (parent)</option>
                                                        @foreach($cat->children as $c)
                                                            <option value="{{ $c->id }}" x-show="categoryType(row.type) === '{{ $c->type }}'">&nbsp;&nbsp;↳ {{ $c->name }}</option>
                                                        @endforeach
                                                    @endforeach
                                                </select>
                                            </template>

                                            <!-- To Account Dropdown -->
                                            <template x-if="showToAccount(row.type)">
                                                <select :name="'transactions[' + index + '][to_account_id]'" x-model="row.to_account" class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" required>
                                                    <option value="">To Account...</option>
                                                    @foreach($accounts as $acc)
                                                        <option value="{{ $acc->id }}" x-show="row.account != '{{ $acc->id }}'">{{ $acc->name }}</option>
                                                    @endforeach
                                                </select>
                                            </template>

                                            <!-- Contact Dropdown -->
                                            <template x-if="showContact(row.type)">
                                                <select :name="'transactions[' + index + '][contact_id]'" x-model="row.contact" class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100">
                                                    <option value="">Contact...</option>
                                                    @foreach($contacts as $cnt)
                                                        <option value="{{ $cnt->id }}">{{ $cnt->name }}</option>
                                                    @endforeach
                                                </select>
                                            </template>
                                        </div>

                                        <!-- Amount -->
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-500 uppercase">Amount (৳)</label>
                                            <input type="number" step="0.01" min="0.01" :name="'transactions[' + index + '][amount]'" x-model="row.amount" placeholder="0.00" class="mt-1 w-full text-xs font-bold py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" required />
                                        </div>

                                        <!-- Notes -->
                                        <div>
                                            <label class="block text-[11px] font-bold text-gray-500 uppercase">Notes</label>
                                            <input type="text" :name="'transactions[' + index + '][notes]'" x-model="row.notes" placeholder="Memo..." class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" />
                                        </div>

                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Add Row & Action Buttons -->
                        <div class="mt-4 pt-3 border-t border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row items-center justify-between gap-3">
                            <button type="button" @click="addBulkRow()" class="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                <span>+ Add Another Row</span>
                            </button>

                            <div class="flex items-center gap-2">
                                <button type="button" x-on:click="$dispatch('close')" class="px-4 py-2 text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 transition">
                                    Cancel
                                </button>
                                <button type="submit" class="px-5 py-2 text-xs font-bold uppercase tracking-wider text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-sm transition">
                                    Save All Transactions
                                </button>
                            </div>
                        </div>

                    </form>
                </div>

            </div>
        </x-modal>

        <!-- ==================== EDIT TRANSACTION MODAL ==================== -->
        <x-modal name="edit-transaction-modal" maxWidth="2xl" focusable>
            <div class="p-6">
                <div class="pb-3 border-b border-gray-200 dark:border-gray-700">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                        {{ __('Edit Transaction') }}
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Update transaction details. Account balances will adjust automatically.
                    </p>
                </div>
                
                <form method="POST" x-bind:action="'{{ route('transactions.index') }}/' + editingTransaction.id" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Date -->
                        <div>
                            <label for="edit_date" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Date</label>
                            <input id="edit_date" name="transaction_date" type="date" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" x-model="editingTransaction.transaction_date" required />
                        </div>

                        <!-- Amount -->
                        <div>
                            <label for="edit_amount" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Amount (৳)</label>
                            <input id="edit_amount" name="amount" type="number" step="0.01" min="0.01" class="w-full text-sm font-bold bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" x-model="editingTransaction.amount" required />
                        </div>

                        <!-- Type -->
                        <div>
                            <label for="edit_type" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Type</label>
                            <select id="edit_type" name="transaction_type_id" x-model="editingTransaction.transaction_type_id" @change="syncFields(editingTransaction, 'transaction_type_id', 'to_account_id', 'category_id', 'contact_id')" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" required>
                                @foreach($transactionTypes as $type)
                                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- From Account -->
                        <div>
                            <label for="edit_account" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Account</label>
                            <select id="edit_account" name="account_id" x-model="editingTransaction.account_id" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" required>
                                @foreach($accounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- To Account (for Transfer) -->
                        <div x-show="showToAccount(editingTransaction.transaction_type_id)" x-cloak>
                            <label for="edit_to_account" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">To Account (Destination)</label>
                            <select id="edit_to_account" name="to_account_id" x-model="editingTransaction.to_account_id" :disabled="!showToAccount(editingTransaction.transaction_type_id)" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" required>
                                <option value="">Select Destination Account...</option>
                                @foreach($accounts as $account)
                                    <option value="{{ $account->id }}" x-show="editingTransaction.account_id != '{{ $account->id }}'">
                                        {{ $account->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Category (for Income / Expense) -->
                        <div x-show="showCategory(editingTransaction.transaction_type_id)" x-cloak>
                            <label for="edit_category" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Category</label>
                            <select id="edit_category" name="category_id" x-model="editingTransaction.category_id" :disabled="!showCategory(editingTransaction.transaction_type_id)" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100">
                                <option value="">Select Category...</option>
                                @foreach($categories as $parentCategory)
                                    <option value="{{ $parentCategory->id }}" class="font-bold" x-bind:disabled="categoryType(editingTransaction.transaction_type_id) !== '{{ $parentCategory->type }}' || {{ $parentCategory->children->isNotEmpty() ? 'true' : 'false' }}">{{ $parentCategory->name }} (parent)</option>
                                    @foreach($parentCategory->children as $child)
                                        <option value="{{ $child->id }}" x-show="categoryType(editingTransaction.transaction_type_id) === '{{ $child->type }}'">&nbsp;&nbsp;↳ {{ $child->name }}</option>
                                    @endforeach
                                @endforeach
                            </select>
                        </div>

                        <!-- Contact (for Borrow, Lend, Repay, Collect) -->
                        <div x-show="showContact(editingTransaction.transaction_type_id)" x-cloak>
                            <label for="edit_contact" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Contact</label>
                            <select id="edit_contact" name="contact_id" x-model="editingTransaction.contact_id" :disabled="!showContact(editingTransaction.transaction_type_id)" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100">
                                <option value="">Select Contact...</option>
                                @foreach($contacts as $contact)
                                    <option value="{{ $contact->id }}">{{ $contact->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Notes -->
                        <div class="sm:col-span-2">
                            <label for="edit_notes" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Notes</label>
                            <input id="edit_notes" name="notes" type="text" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" x-model="editingTransaction.notes" />
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-3">
                        <button type="button" x-on:click="$dispatch('close')" class="px-4 py-2 text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 transition">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2 text-xs font-bold uppercase tracking-wider text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-sm transition">
                            Update Transaction
                        </button>
                    </div>
                </form>
            </div>
        </x-modal>

    </div>
</x-app-layout>