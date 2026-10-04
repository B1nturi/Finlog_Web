<x-app-layout>
    @php
        $selectedType = request('type_id') ? $transactionTypes->firstWhere('id', request('type_id')) : null;
    @endphp

    {{-- Alpine Data & Interaction Controller --}}
    <div x-data="{
        transactionTypes: @js($transactionTypes->mapWithKeys(fn ($type) => [$type->id => ['name' => $type->name, 'operation' => $type->operation]])),
        createTab: 'single',
        advancedFiltersOpen: {{ (request('account_id') || request('sort') || request('per_page')) ? 'true' : 'false' }},

        // Single Entry Form State (Borrow, Lend, Repay, Collect)
        singleTx: {
            transaction_type_id: '{{ $transactionTypes->firstWhere('name', 'Borrow')?->id ?? $transactionTypes->first()?->id }}',
            contact_id: '{{ $selectedContact?->id ?? ($contacts->first()?->id ?? '') }}',
            account_id: '{{ $accounts->first()?->id ?? '' }}',
            amount: '',
            transaction_date: '{{ date('Y-m-d') }}',
            notes: ''
        },

        // Bulk Entry State
        bulkRows: [
            { id: Date.now() + Math.random(), type: '{{ $transactionTypes->firstWhere('name', 'Borrow')?->id ?? '' }}', contact: '{{ $selectedContact?->id ?? ($contacts->first()?->id ?? '') }}', account: '{{ $accounts->first()?->id ?? '' }}', amount: '', date: '{{ date('Y-m-d') }}', notes: '' }
        ],
        addBulkRow() {
            const lastRow = this.bulkRows[this.bulkRows.length - 1];
            this.bulkRows.push({
                id: Date.now() + Math.random(),
                type: lastRow ? lastRow.type : '{{ $transactionTypes->firstWhere('name', 'Borrow')?->id ?? '' }}',
                contact: lastRow ? lastRow.contact : '{{ $selectedContact?->id ?? ($contacts->first()?->id ?? '') }}',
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
    ">

        {{-- Page Header --}}
        <x-slot name="header">
            <div x-data class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="font-extrabold text-2xl sm:text-3xl text-gray-900 dark:text-white tracking-tight">
                            {{ __('Debt & Loans') }}
                        </h1>
                        @if($selectedContact)
                            <span class="text-gray-300 dark:text-gray-600 text-xl font-light">/</span>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-xs font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 shadow-xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                <span>{{ $selectedContact->name }}</span>
                            </span>
                        @endif
                    </div>
                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
                        @if($selectedContact)
                            Viewing debt & loan ledger and balances with <span class="font-semibold text-gray-800 dark:text-gray-200">{{ $selectedContact->name }}</span>.
                        @else
                            Track borrowings, lendings, repayments, and collections with your contacts.
                        @endif
                    </p>
                </div>

                {{-- Action Bar --}}
                <div class="flex flex-wrap items-center gap-2">
                    @if($selectedContact)
                        <a
                            href="{{ route('debt-loans.index') }}"
                            class="inline-flex items-center gap-1.5 px-3 py-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl font-semibold text-xs text-gray-700 dark:text-gray-200 shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                            <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                            </svg>
                            <span>All People</span>
                        </a>
                    @endif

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

            @if ($selectedContact && $personBalance)
                {{-- Person Owe / Owed Balance Banner --}}
                <div class="relative overflow-hidden rounded-3xl border transition-all shadow-sm
                    {{ $personBalance['status'] === 'they_owe' 
                        ? 'bg-gradient-to-br from-emerald-500/10 via-emerald-500/5 to-white dark:to-gray-900 border-emerald-300 dark:border-emerald-700/60 dark:bg-emerald-950/20 shadow-emerald-500/5' 
                        : ($personBalance['status'] === 'you_owe' 
                            ? 'bg-gradient-to-br from-rose-500/10 via-amber-500/5 to-white dark:to-gray-900 border-rose-300 dark:border-rose-700/60 dark:bg-rose-950/20 shadow-rose-500/5' 
                            : 'bg-white dark:bg-gray-800/90 border-gray-200 dark:border-gray-700') }} p-5 sm:p-7">
                    
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
                        {{-- Left Column: Contact Identity & Hero Owe Statement --}}
                        <div class="flex items-start sm:items-center gap-4">
                            {{-- Large Avatar --}}
                            <div class="w-14 h-14 rounded-2xl flex items-center justify-center font-black text-xl shrink-0 shadow-md
                                {{ $personBalance['status'] === 'they_owe' 
                                    ? 'bg-gradient-to-tr from-emerald-600 to-teal-500 text-white shadow-emerald-600/30 ring-4 ring-emerald-500/20' 
                                    : ($personBalance['status'] === 'you_owe' 
                                        ? 'bg-gradient-to-tr from-rose-600 to-amber-600 text-white shadow-rose-600/30 ring-4 ring-rose-500/20' 
                                        : 'bg-gradient-to-tr from-gray-600 to-slate-500 text-white ring-4 ring-gray-500/20') }}">
                                {{ strtoupper(substr($selectedContact->name, 0, 1)) }}
                            </div>

                            <div class="space-y-1">
                                <div class="flex items-center gap-2.5 flex-wrap">
                                    <h2 class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight">
                                        {{ $selectedContact->name }}
                                    </h2>
                                    @if($selectedContact->phone)
                                        <span class="text-xs text-gray-400 font-medium">({{ $selectedContact->phone }})</span>
                                    @endif

                                    {{-- Status Badge --}}
                                    @if($personBalance['status'] === 'they_owe')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700/80 shadow-sm">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                            <span>Owes You (Receivable)</span>
                                        </span>
                                    @elseif($personBalance['status'] === 'you_owe')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-rose-100 dark:bg-rose-950 text-rose-800 dark:text-rose-300 border border-rose-300 dark:border-rose-700/80 shadow-sm">
                                            <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                                            <span>You Owe (Payable)</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-700 shadow-sm">
                                            <span>All Settled Up</span>
                                        </span>
                                    @endif
                                </div>

                                {{-- Main Headline Amount --}}
                                <div>
                                    @if($personBalance['status'] === 'they_owe')
                                        <p class="text-2xl sm:text-3xl font-black text-emerald-600 dark:text-emerald-400 tracking-tight">
                                            {{ $selectedContact->name }} owes you ৳{{ number_format($personBalance['net'], 2) }}
                                        </p>
                                    @elseif($personBalance['status'] === 'you_owe')
                                        <p class="text-2xl sm:text-3xl font-black text-rose-600 dark:text-rose-400 tracking-tight">
                                            You owe {{ $selectedContact->name }} ৳{{ number_format(abs($personBalance['net']), 2) }}
                                        </p>
                                    @else
                                        <p class="text-2xl sm:text-3xl font-black text-gray-700 dark:text-gray-300 tracking-tight">
                                            All settled with {{ $selectedContact->name }} (৳0.00)
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Right Column: Balance Tiles & Quick Switch Actions --}}
                        <div class="flex flex-col sm:flex-row sm:items-center gap-4 lg:gap-6 border-t lg:border-t-0 lg:border-l border-gray-200/80 dark:border-gray-700/80 pt-4 lg:pt-0 lg:pl-6">
                            {{-- Stat Tile 1: Lent --}}
                            <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur rounded-2xl p-3.5 border border-gray-100 dark:border-gray-700/60 shadow-xs min-w-[140px]">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-purple-600 dark:text-purple-400 block">Lent to Person</span>
                                <p class="text-lg font-black text-gray-900 dark:text-gray-100 mt-0.5">৳{{ number_format($personBalance['total_lent'], 2) }}</p>
                                <p class="text-[11px] text-gray-400 mt-0.5 font-medium">Collected: ৳{{ number_format($personBalance['total_collected'], 2) }}</p>
                            </div>

                            {{-- Stat Tile 2: Borrowed --}}
                            <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur rounded-2xl p-3.5 border border-gray-100 dark:border-gray-700/60 shadow-xs min-w-[140px]">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400 block">Borrowed from Person</span>
                                <p class="text-lg font-black text-gray-900 dark:text-gray-100 mt-0.5">৳{{ number_format($personBalance['total_borrowed'], 2) }}</p>
                                <p class="text-[11px] text-gray-400 mt-0.5 font-medium">Repaid: ৳{{ number_format($personBalance['total_repaid'], 2) }}</p>
                            </div>

                            {{-- Switch Person Link & Add Entry --}}
                            <div class="flex sm:flex-col items-center sm:items-start justify-between gap-2">
                                <a href="{{ route('debt-loans.index') }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-2 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 border border-gray-200 dark:border-gray-700 rounded-xl text-xs font-semibold text-gray-700 dark:text-gray-300 shadow-sm transition">
                                    <svg class="w-3.5 h-3.5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                                    <span>All People</span>
                                </a>

                                <button
                                    type="button"
                                    x-on:click.prevent="singleTx.contact_id = '{{ $selectedContact->id }}'; $dispatch('open-modal', 'create-debt-loan-modal')"
                                    class="inline-flex items-center gap-1.5 px-3 py-2 bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-700 hover:to-amber-800 text-white rounded-xl text-xs font-semibold shadow-sm transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                    <span>Add Entry</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Filter Bar --}}
                @include('debt-loans.partials.filter-bar')

                {{-- Transactions Table / Mobile Cards --}}
                @include('debt-loans.partials.table')

            @else
                {{-- State when no person is selected: Data does not load until a person is chosen --}}
                <div x-data="{ searchPerson: '' }" class="space-y-6">

                    {{-- Hero Welcome & Selector Banner --}}
                    <div class="bg-gradient-to-r from-amber-500/10 via-amber-500/5 to-transparent border border-amber-200/80 dark:border-amber-700/60 rounded-3xl p-6 sm:p-8 dark:bg-amber-950/10 shadow-sm">
                        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-5">
                            <div class="space-y-1.5 max-w-xl">
                                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 dark:bg-amber-950/80 text-amber-800 dark:text-amber-300 border border-amber-300/80 dark:border-amber-700/80">
                                    <svg class="w-3.5 h-3.5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                    <span>Step 1: Choose a Person</span>
                                </div>
                                <h2 class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white tracking-tight">
                                    Select a Person to View Debt & Loan Records
                                </h2>
                                <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                                    To keep your ledger organized, debt & loan records are grouped by person. Choose a contact to inspect balances, repayments, and who owes whom.
                                </p>
                            </div>

                            @if($contacts->isNotEmpty())
                                {{-- Quick Jump Dropdown Form --}}
                                <form method="GET" action="{{ route('debt-loans.index') }}" class="w-full md:w-80 shrink-0">
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5 uppercase tracking-wider">Quick Select Contact</label>
                                    <div class="flex items-center gap-2">
                                        <select
                                            name="contact_id"
                                            onchange="this.form.submit()"
                                            class="w-full text-xs py-2.5 px-3.5 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-xl text-gray-900 dark:text-gray-100 font-semibold focus:ring-2 focus:ring-amber-500 focus:border-amber-500 shadow-sm">
                                            <option value="">-- Choose a Person --</option>
                                            @foreach($contacts as $cnt)
                                                <option value="{{ $cnt->id }}">{{ $cnt->name }}</option>
                                            @endforeach
                                        </select>
                                        <button
                                            type="submit"
                                            class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold shadow-sm shrink-0 transition">
                                            Open
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>

                    {{-- Search Filter & People Directory --}}
                    @if($contacts->isNotEmpty())
                        <div class="space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div>
                                    <h3 class="text-base font-extrabold text-gray-900 dark:text-white tracking-tight">
                                        All Contacts ({{ $contacts->count() }})
                                    </h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        Click any contact to view their transactions and see who owes whom.
                                    </p>
                                </div>

                                {{-- Live Search Input --}}
                                <div class="relative w-full sm:w-72">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                    </div>
                                    <input
                                        type="text"
                                        x-model="searchPerson"
                                        placeholder="Filter contacts by name..."
                                        class="w-full pl-10 pr-4 py-2 text-xs bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-gray-900 dark:text-gray-100 placeholder-gray-400 transition" />
                                </div>
                            </div>

                            {{-- People Cards Grid --}}
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                                @foreach($contacts as $cnt)
                                    @php
                                        $dls = $cnt->debt_loan_summary ?? [
                                            'status' => 'settled',
                                            'net' => 0,
                                            'outstanding_lent' => 0,
                                            'outstanding_borrowed' => 0,
                                            'tx_count' => 0
                                        ];
                                        $status = $dls['status'];
                                        $net = $dls['net'];
                                    @endphp
                                    <a
                                        href="{{ route('debt-loans.index', ['contact_id' => $cnt->id]) }}"
                                        x-show="!searchPerson || '{{ strtolower(addslashes($cnt->name)) }}'.includes(searchPerson.toLowerCase()) || '{{ strtolower(addslashes($cnt->phone ?? '')) }}'.includes(searchPerson.toLowerCase())"
                                        class="group relative bg-white dark:bg-gray-800/90 rounded-2xl border border-gray-200/80 dark:border-gray-700/80 p-5 shadow-xs hover:shadow-md hover:border-amber-400 dark:hover:border-amber-500 hover:-translate-y-0.5 transition-all duration-200 flex flex-col justify-between">
                                        
                                        <div>
                                            {{-- Top Card Header: Avatar & Initial --}}
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="flex items-center gap-3">
                                                    <div class="w-11 h-11 rounded-xl flex items-center justify-center font-bold text-sm text-white shadow-sm shrink-0
                                                        {{ $status === 'they_owe' 
                                                            ? 'bg-gradient-to-tr from-emerald-600 to-teal-500 ring-2 ring-emerald-500/20' 
                                                            : ($status === 'you_owe' 
                                                                ? 'bg-gradient-to-tr from-rose-600 to-amber-600 ring-2 ring-rose-500/20' 
                                                                : 'bg-gradient-to-tr from-gray-600 to-slate-500 ring-2 ring-gray-500/20') }}">
                                                        {{ strtoupper(substr($cnt->name, 0, 1)) }}
                                                    </div>

                                                    <div class="min-w-0">
                                                        <h4 class="font-bold text-gray-900 dark:text-gray-100 text-sm group-hover:text-amber-600 dark:group-hover:text-amber-400 transition truncate">
                                                            {{ $cnt->name }}
                                                        </h4>
                                                        @if($cnt->phone)
                                                            <p class="text-[11px] text-gray-400 truncate">{{ $cnt->phone }}</p>
                                                        @else
                                                            <p class="text-[11px] text-gray-400 italic">No phone</p>
                                                        @endif
                                                    </div>
                                                </div>

                                                <span class="text-gray-300 group-hover:text-amber-500 dark:group-hover:text-amber-400 group-hover:translate-x-0.5 transition-all shrink-0">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                                </span>
                                            </div>

                                            {{-- Middle: Owe Status Badge & Amount --}}
                                            <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700/60">
                                                @if($status === 'they_owe')
                                                    <div class="flex items-baseline justify-between gap-1">
                                                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Owes You</span>
                                                        <span class="text-base font-black text-emerald-600 dark:text-emerald-400">৳{{ number_format($net, 2) }}</span>
                                                    </div>
                                                    <p class="text-[10px] text-gray-400 mt-0.5">Receivable balance</p>
                                                @elseif($status === 'you_owe')
                                                    <div class="flex items-baseline justify-between gap-1">
                                                        <span class="text-[10px] font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400">You Owe</span>
                                                        <span class="text-base font-black text-rose-600 dark:text-rose-400">৳{{ number_format(abs($net), 2) }}</span>
                                                    </div>
                                                    <p class="text-[10px] text-gray-400 mt-0.5">Payable balance</p>
                                                @else
                                                    <div class="flex items-baseline justify-between gap-1">
                                                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Balance</span>
                                                        <span class="text-base font-black text-gray-600 dark:text-gray-300">৳0.00</span>
                                                    </div>
                                                    <p class="text-[10px] text-gray-400 mt-0.5">All settled</p>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- Footer of Card --}}
                                        <div class="mt-3 pt-2 flex items-center justify-between text-[11px] font-semibold text-gray-500 dark:text-gray-400">
                                            <span>{{ $dls['tx_count'] }} {{ \Illuminate\Support\Str::plural('record', $dls['tx_count']) }}</span>
                                            <span class="text-amber-600 dark:text-amber-400 group-hover:underline">View ledger &rarr;</span>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @else
                        {{-- No Contacts Found At All --}}
                        <div class="bg-white dark:bg-gray-800/90 rounded-2xl border border-gray-200/80 dark:border-gray-700/80 p-8 sm:p-12 text-center shadow-sm">
                            <div class="max-w-md mx-auto space-y-4">
                                <div class="w-16 h-16 mx-auto rounded-2xl bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800/60 flex items-center justify-center text-amber-600 dark:text-amber-400">
                                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                                </div>
                                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">No Contacts Found</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">You need at least one contact to track debt and loan transactions.</p>
                                <a href="{{ route('contacts.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
                                    <span>Create Your First Contact</span>
                                </a>
                            </div>
                        </div>
                    @endif

                </div>
            @endif

        </div>

        {{-- Modals --}}
        @include('debt-loans.partials.modal-create')
        @include('debt-loans.partials.modal-edit')
        @include('debt-loans.partials.modal-import')
        @include('debt-loans.partials.modal-quick-reference')

    </div>
</x-app-layout>
