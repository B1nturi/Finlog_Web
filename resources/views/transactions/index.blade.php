<x-app-layout>
    @php
        $categoryTypeMap = [];
        foreach ($categories as $cat) {
            $categoryTypeMap[$cat->id] = $cat->type;
            foreach ($cat->children as $child) {
                $categoryTypeMap[$child->id] = $child->type;
            }
        }
        $selectedType = request('type_id') ? $transactionTypes->firstWhere('id', request('type_id')) : null;
    @endphp

    {{-- Alpine Data & Interaction Controller --}}
    <div x-data="{
        transactionTypes: @js($transactionTypes->mapWithKeys(fn ($type) => [$type->id => ['name' => $type->name, 'operation' => $type->operation]])),
        categoryTypeMap: @js($categoryTypeMap),
        createTab: 'single',
        advancedFiltersOpen: {{ (request('account_id') || request('category_id') || request('sort') || request('per_page')) ? 'true' : 'false' }},

        // Single Entry Form State (Income, Expense, Transfer ONLY)
        singleTx: {
            transaction_type_id: '{{ $transactionTypes->firstWhere('name', 'Expense')?->id ?? $transactionTypes->first()?->id }}',
            account_id: '{{ $accounts->first()?->id ?? '' }}',
            to_account_id: '',
            category_id: '',
            amount: '',
            transaction_date: '{{ date('Y-m-d') }}',
            notes: ''
        },

        // Bulk Entry State
        bulkRows: [
            { id: Date.now() + Math.random(), type: '{{ $transactionTypes->firstWhere('name', 'Expense')?->id ?? '' }}', account: '{{ $accounts->first()?->id ?? '' }}', to_account: '', category: '', amount: '', date: '{{ date('Y-m-d') }}', notes: '' }
        ],
        addBulkRow() {
            const lastRow = this.bulkRows[this.bulkRows.length - 1];
            this.bulkRows.push({
                id: Date.now() + Math.random(),
                type: lastRow ? lastRow.type : '{{ $transactionTypes->firstWhere('name', 'Expense')?->id ?? '' }}',
                account: lastRow ? lastRow.account : '{{ $accounts->first()?->id ?? '' }}',
                to_account: '',
                category: '',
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
            amount: '',
            transaction_date: '',
            notes: '',
            attachment: null,
            attachment_url: null,
            remove_attachment: false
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
        showToAccount(typeId) {
            return this.typeName(typeId) === 'Transfer';
        },

        // Sync helper for dynamic fields
        syncFields(obj, typeField, toAccField, catField) {
            const tId = obj[typeField];
            const expectedCatType = this.categoryType(tId);
            if (!this.showToAccount(tId)) obj[toAccField] = '';
            if (!this.showCategory(tId)) {
                obj[catField] = '';
            } else if (obj[catField]) {
                const currentCatType = this.categoryTypeMap[obj[catField]];
                if (currentCatType && currentCatType !== expectedCatType) {
                    obj[catField] = '';
                }
            }
        },

        openEditModal(transaction) {
            this.editingTransaction.id = transaction.id;
            this.editingTransaction.transaction_type_id = String(transaction.transaction_type_id);
            this.editingTransaction.account_id = String(transaction.account_id);
            this.editingTransaction.to_account_id = transaction.to_account_id ? String(transaction.to_account_id) : '';
            this.editingTransaction.category_id = transaction.category_id ? String(transaction.category_id) : '';
            this.editingTransaction.amount = transaction.amount;
            this.editingTransaction.transaction_date = transaction.transaction_date ? transaction.transaction_date.split('T')[0] : '';
            this.editingTransaction.notes = transaction.notes || '';
            this.editingTransaction.attachment = transaction.attachment || null;
            this.editingTransaction.attachment_url = transaction.attachment_url || (transaction.attachment ? '{{ url('/transactions') }}/' + transaction.id + '/attachment' : null);
            this.editingTransaction.remove_attachment = false;
            this.syncFields(this.editingTransaction, 'transaction_type_id', 'to_account_id', 'category_id');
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
                this.$nextTick(() => {
                    window.dispatchEvent(new CustomEvent('open-modal', { detail: 'create-transaction-modal' }));
                });
            }
        }
    }">

        {{-- Page Header --}}
        <x-slot name="header">
            <div x-data class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="font-extrabold text-2xl sm:text-3xl text-gray-900 dark:text-white tracking-tight">
                        {{ __('Transactions') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Track, filter, and record income, expenses, and account transfers.
                    </p>
                </div>

                <div class="flex items-center flex-wrap gap-2 sm:gap-3">
                    {{-- Quick Reference Guide Button --}}
                    <button
                        type="button"
                        x-on:click="$dispatch('open-modal', 'quick-reference-guide-modal')"
                        class="inline-flex items-center gap-1.5 px-3 py-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl font-semibold text-xs text-gray-700 dark:text-gray-200 shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                        <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5s3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18s-3.332.477-4.5 1.253"></path>
                        </svg>
                        <span>Guide</span>
                    </button>

                    <button
                        type="button"
                        x-on:click="$dispatch('open-modal', 'import-transactions-modal')"
                        class="inline-flex items-center gap-1.5 px-3 py-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl font-semibold text-xs text-gray-700 dark:text-gray-200 shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                        <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                        </svg>
                        <span>Import</span>
                    </button>

                    <a
                        href="{{ route('transactions.export', request()->query()) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl font-semibold text-xs text-gray-700 dark:text-gray-200 shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                        <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4 4m0 0l-4-4m4 4V4"></path>
                        </svg>
                        <span>Export</span>
                    </a>

                    {{-- Add Transaction Button --}}
                    <button
                        type="button"
                        x-on:click.prevent="$dispatch('open-modal', 'create-transaction-modal')"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 text-white rounded-xl font-semibold text-xs uppercase tracking-wider shadow-md shadow-indigo-600/20 hover:shadow-lg transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>Record Transaction</span>
                    </button>
                </div>
            </div>
        </x-slot>

        <div class="space-y-6">

            {{-- Summary KPI Cards --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
                <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <span class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Total Inflow (Income)</span>
                    <p class="text-lg sm:text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1">৳{{ number_format($summary['inflow'], 2) }}</p>
                    <p class="text-xs text-gray-400 font-medium mt-0.5">Earnings & receipts</p>
                </div>
                <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <span class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">Total Outflow (Expenses)</span>
                    <p class="text-lg sm:text-2xl font-black text-rose-600 dark:text-rose-400 mt-1">৳{{ number_format($summary['outflow'], 2) }}</p>
                    <p class="text-xs text-gray-400 font-medium mt-0.5">Purchases & spending</p>
                </div>
                <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <span class="text-xs font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Total Transfers</span>
                    <p class="text-lg sm:text-2xl font-black text-sky-600 dark:text-sky-400 mt-1">৳{{ number_format($summary['transfer'], 2) }}</p>
                    <p class="text-xs text-gray-400 font-medium mt-0.5">Account moves</p>
                </div>
                <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <span class="text-xs font-semibold uppercase tracking-wider {{ $summary['net'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">Net Cashflow</span>
                    <p class="text-lg sm:text-2xl font-black {{ $summary['net'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} mt-1">
                        {{ $summary['net'] >= 0 ? '+' : '' }}৳{{ number_format($summary['net'], 2) }}
                    </p>
                    <p class="text-xs text-gray-400 font-medium mt-0.5">Filtered dataset</p>
                </div>
            </div>

            {{-- Alert / Status Notifications --}}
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

            {{-- Validation Errors --}}
            @if ($errors->any())
                <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 px-4 py-3.5 rounded-xl shadow-sm">
                    <div class="flex items-center gap-2 font-semibold text-sm mb-1">
                        <svg class="w-4 h-4 text-rose-500" fill="currentColor" viewBox="0 0 20 20">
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

            {{-- Filter Bar --}}
            @include('transactions.partials.filter-bar')

            {{-- Transactions Table / Mobile Cards --}}
            @include('transactions.partials.table')

        </div>

        {{-- Modals --}}
        @include('transactions.partials.modal-create')
        @include('transactions.partials.modal-edit')
        @include('transactions.partials.modal-import')
        @include('transactions.partials.modal-quick-reference')

    </div>
</x-app-layout>
