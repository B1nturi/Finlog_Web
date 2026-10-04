<x-app-layout>
    @php
        $selectedType = request('type_id') ? $transactionTypes->firstWhere('id', request('type_id')) : null;
    @endphp

    {{-- Alpine Data & Interaction Controller --}}
    <div x-data="{
        transactionTypes: @js($transactionTypes->mapWithKeys(fn ($type) => [$type->id => ['name' => $type->name, 'operation' => $type->operation]])),
        createTab: 'single',
        advancedFiltersOpen: {{ (request('account_id') || request('contact_id') || request('sort') || request('per_page')) ? 'true' : 'false' }},

        // Single Entry Form State (Borrow, Lend, Repay, Collect)
        singleTx: {
            transaction_type_id: '{{ $transactionTypes->firstWhere('name', 'Borrow')?->id ?? $transactionTypes->first()?->id }}',
            contact_id: '{{ $contacts->first()?->id ?? '' }}',
            account_id: '{{ $accounts->first()?->id ?? '' }}',
            amount: '',
            transaction_date: '{{ date('Y-m-d') }}',
            notes: ''
        },

        // Bulk Entry State
        bulkRows: [
            { id: Date.now() + Math.random(), type: '{{ $transactionTypes->firstWhere('name', 'Borrow')?->id ?? '' }}', contact: '{{ $contacts->first()?->id ?? '' }}', account: '{{ $accounts->first()?->id ?? '' }}', amount: '', date: '{{ date('Y-m-d') }}', notes: '' }
        ],
        addBulkRow() {
            const lastRow = this.bulkRows[this.bulkRows.length - 1];
            this.bulkRows.push({
                id: Date.now() + Math.random(),
                type: lastRow ? lastRow.type : '{{ $transactionTypes->firstWhere('name', 'Borrow')?->id ?? '' }}',
                contact: lastRow ? lastRow.contact : '{{ $contacts->first()?->id ?? '' }}',
                account: lastRow ? lastRow.account : '{{ $accounts->first()?->id ?? '' }}',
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
            contact_id: '',
            account_id: '',
            amount: '',
            transaction_date: '',
            notes: '',
            attachment: null,
            attachment_url: null,
            remove_attachment: false
        },

        // Helpers
        typeFor(typeId) {
            return this.transactionTypes[typeId] || null;
        },
        typeName(typeId) {
            return this.typeFor(typeId)?.name || '';
        },

        openEditModal(tx) {
            this.editingTransaction = {
                id: tx.id,
                transaction_type_id: tx.transaction_type_id,
                contact_id: tx.contact_id || '',
                account_id: tx.account_id,
                amount: tx.amount,
                transaction_date: tx.transaction_date,
                notes: tx.notes || '',
                attachment: tx.attachment,
                attachment_url: tx.attachment ? '{{ url('/debt-loans') }}/' + tx.id + '/attachment' : null,
                remove_attachment: false
            };
            $dispatch('open-modal', 'edit-debt-loan-modal');
        }
    }"
    x-init="
        @if(request('open_create'))
            $nextTick(() => $dispatch('open-modal', 'create-debt-loan-modal'));
        @endif
    "
    class="py-6 px-4 sm:px-6 lg:px-8 max-w-[1600px] mx-auto">

        {{-- Page Header --}}
        <x-slot name="header">
            <div x-data class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="p-2 rounded-xl bg-amber-500/10 dark:bg-amber-400/10 text-amber-600 dark:text-amber-400 border border-amber-200/50 dark:border-amber-700/50">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                        </span>
                        <div>
                            <h2 class="font-extrabold text-2xl text-gray-900 dark:text-gray-100 tracking-tight">
                                {{ __('Debt & Loans') }}
                            </h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">
                                Track borrowings, lendings, repayments, and collections with your contacts
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Action Bar --}}
                <div class="flex flex-wrap items-center gap-2">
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
                        x-on:click="$dispatch('open-modal', 'import-debt-loans-modal')"
                        class="inline-flex items-center gap-1.5 px-3 py-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl font-semibold text-xs text-gray-700 dark:text-gray-200 shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                        <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                        </svg>
                        <span>Import</span>
                    </button>

                    <a
                        href="{{ route('debt-loans.export', request()->query()) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl font-semibold text-xs text-gray-700 dark:text-gray-200 shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                        <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4 4m0 0l-4-4m4 4V4"></path>
                        </svg>
                        <span>Export</span>
                    </a>

                    {{-- Add Debt/Loan Button --}}
                    <button
                        type="button"
                        x-on:click.prevent="$dispatch('open-modal', 'create-debt-loan-modal')"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-700 hover:to-amber-800 text-white rounded-xl font-semibold text-xs uppercase tracking-wider shadow-md shadow-amber-600/20 hover:shadow-lg transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>Record Debt / Loan</span>
                    </button>
                </div>
            </div>
        </x-slot>

        <div class="space-y-6">

            {{-- Summary KPI Cards --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
                {{-- Lent / Receivable --}}
                <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <span class="text-xs font-semibold uppercase tracking-wider text-purple-600 dark:text-purple-400">Total Lent (Given)</span>
                    <p class="text-lg sm:text-2xl font-black text-purple-600 dark:text-purple-400 mt-1">৳{{ number_format($summary['lent'], 2) }}</p>
                    <p class="text-xs text-gray-400 font-medium mt-0.5">Collected: ৳{{ number_format($summary['collected'], 2) }}</p>
                </div>

                {{-- Borrowed / Payable --}}
                <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <span class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Total Borrowed (Taken)</span>
                    <p class="text-lg sm:text-2xl font-black text-amber-600 dark:text-amber-400 mt-1">৳{{ number_format($summary['borrowed'], 2) }}</p>
                    <p class="text-xs text-gray-400 font-medium mt-0.5">Repaid: ৳{{ number_format($summary['repaid'], 2) }}</p>
                </div>

                {{-- Outstanding Lent --}}
                <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <span class="text-xs font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Outstanding Receivable</span>
                    <p class="text-lg sm:text-2xl font-black text-indigo-600 dark:text-indigo-400 mt-1">৳{{ number_format($summary['outstanding_lent'], 2) }}</p>
                    <p class="text-xs text-gray-400 font-medium mt-0.5">Others owe you</p>
                </div>

                {{-- Net Position --}}
                <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <span class="text-xs font-semibold uppercase tracking-wider {{ $summary['net_receivable'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">Net Position</span>
                    <p class="text-lg sm:text-2xl font-black {{ $summary['net_receivable'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} mt-1">
                        {{ $summary['net_receivable'] >= 0 ? '+' : '' }}৳{{ number_format($summary['net_receivable'], 2) }}
                    </p>
                    <p class="text-xs text-gray-400 font-medium mt-0.5">
                        {{ $summary['net_receivable'] >= 0 ? 'Net Receivable' : 'Net Payable' }}
                    </p>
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
            @include('debt-loans.partials.filter-bar')

            {{-- Transactions Table / Mobile Cards --}}
            @include('debt-loans.partials.table')

        </div>

        {{-- Modals --}}
        @include('debt-loans.partials.modal-create')
        @include('debt-loans.partials.modal-edit')
        @include('debt-loans.partials.modal-import')
        @include('debt-loans.partials.modal-quick-reference')

    </div>
</x-app-layout>
