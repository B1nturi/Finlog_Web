<x-app-layout>
    <!-- Alpine Data Context -->
    <div x-data="{
        editingTransaction: { 
            id: null, 
            account_id: '', 
            category_id: '', 
            amount: '', 
            transaction_date: '', 
            notes: '' 
        },
        openEditModal(transaction) {
            this.editingTransaction.id = transaction.id;
            this.editingTransaction.account_id = transaction.account_id;
            this.editingTransaction.category_id = transaction.category_id;
            this.editingTransaction.amount = transaction.amount;
            this.editingTransaction.transaction_date = transaction.transaction_date.substring(0, 10);
            this.editingTransaction.notes = transaction.notes;
            $dispatch('open-modal', 'edit-transaction-modal');
        }
    }">
        <x-slot name="header">
            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
                <div>
                    <h2 class="font-extrabold text-2xl sm:text-3xl text-gray-900 dark:text-gray-100 leading-tight">
                        {{ 'Transactions' }}
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Manage and track your financial activity.</p>
                </div>
                <button 
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-transaction-modal')"
                    class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-semibold text-sm text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition-all ease-in-out duration-200">
                    <svg class="w-5 h-5 mr-2 -ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    Add Transactions
                </button>
            </div>
        </x-slot>

        <div class="space-y-6">
            <!-- Floating Toast Status Message -->
            @if (session('status'))
                <div 
                    x-data="{ show: true }"
                    x-show="show"
                    x-init="setTimeout(() => show = false, 4000)"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 sm:scale-100"
                    x-transition:leave-end="opacity-0 sm:scale-95"
                    class="fixed bottom-4 right-4 z-50 bg-gray-900 dark:bg-gray-700 text-white px-6 py-3 rounded-xl shadow-2xl flex items-center gap-3" 
                    role="alert">
                    <div class="bg-green-500/20 text-green-400 rounded-full p-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    </div>
                    <span class="block text-sm font-medium">{{ session('status') }}</span>
                    <button @click="show = false" class="ml-4 text-gray-400 hover:text-white transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            @endif

            <!-- ==================== FILTERS & SEARCH BAR ==================== -->
            <div class="bg-white dark:bg-gray-800 p-4 sm:p-5 rounded-xl shadow-sm ring-1 ring-gray-200 dark:ring-gray-700">
                <form method="GET" action="{{ route('transactions.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
    
                    <!-- From Date Input -->
                    <div class="lg:col-span-3 sm:col-span-1">
                        <x-input-label for="from_date" :value="__('From Date')" class="text-xs uppercase font-semibold text-gray-500 dark:text-gray-400 mb-1" />
                        <input type="date" name="from_date" id="from_date" value="{{ request('from_date', now()->format('Y-m-d')) }}" class="block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm transition">
                    </div>

                    <!-- To Date Input -->
                    <div class="lg:col-span-3 sm:col-span-1">
                        <x-input-label for="to_date" :value="__('To Date')" class="text-xs uppercase font-semibold text-gray-500 dark:text-gray-400 mb-1" />
                        <input type="date" name="to_date" id="to_date" value="{{ request('to_date', now()->format('Y-m-d')) }}" class="block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm transition">
                    </div>

                    <!-- Search Input -->
                    <div class="lg:col-span-4 sm:col-span-2">
                        <x-input-label for="search" :value="__('Search')" class="text-xs uppercase font-semibold text-gray-500 dark:text-gray-400 mb-1" />
                        <div class="relative rounded-md shadow-sm">
                            <!-- Input with right padding (pr-9) and left padding (pl-3) -->
                            <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Search transactions, notes, categories..." class="block w-full pl-3 pr-9 text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm transition">
                            
                            <!-- Search Icon positioned at the right (right-0 pr-3) -->
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Filter & Reset Buttons -->
                    <div class="lg:col-span-2 sm:col-span-2 flex items-center gap-2">
                        
                        <button type="submit" class="w-full inline-flex justify-center items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-semibold text-sm text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
                            Filter
                        </button>
                        
                        @if(request()->anyFilled(['search', 'from_date', 'to_date']))
                            <a href="{{ route('transactions.index') }}" class="inline-flex justify-center items-center px-3 py-2 bg-gray-100 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg font-semibold text-sm text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition" title="Clear Filters">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </a>
                        @endif
                    </div>

                </form>
            </div>

            <!-- Transactions Table -->
            <div class="bg-white dark:bg-gray-800 shadow-sm ring-1 ring-gray-200 dark:ring-gray-700 sm:rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50/50 dark:bg-gray-700/30 backdrop-blur-sm">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">#</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Category / Notes</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Account</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Amount</th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-100 dark:divide-gray-700/50">
                            @forelse ($transactions as $transaction)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/25 transition duration-150 group">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">
                                        {{ $loop->iteration }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">
                                        <div class="font-medium text-gray-900 dark:text-gray-100">{{ $transaction->transaction_date->format('M d') }}</div>
                                        <div class="text-xs text-gray-400">{{ $transaction->transaction_date->format('Y') }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-col">
                                            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100 flex items-center gap-2">
                                                <div class="w-2 h-2 rounded-full bg-indigo-400"></div>
                                                {{ $transaction->category->category_name ?? 'Uncategorized' }}
                                            </span>
                                            @if($transaction->notes)
                                                <span class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-xs mt-1 ml-4">
                                                    {{ $transaction->notes }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300 flex items-center gap-2">
                                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>
                                        {{ $transaction->account->account_name ?? 'Unknown Account' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center text-sm font-bold text-gray-900 dark:text-gray-100 bg-gray-100 dark:bg-gray-700 px-2.5 py-1 rounded-md">
                                            ${{ number_format($transaction->amount, 2) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex items-center justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                                            <!-- Edit Button -->
                                            <button @click="openEditModal({{ json_encode($transaction) }})" class="p-2 text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 rounded-lg transition-colors" title="Edit Transaction">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                            </button>
                                            
                                            <!-- Delete Button -->
                                            <form action="{{ route('transactions.destroy', $transaction->id) }}" method="POST" class="inline-block" onsubmit="confirmDelete(event)">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-2 text-gray-400 hover:text-red-600 dark:hover:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors" title="Delete Transaction">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-16 text-center">
                                        <div class="flex flex-col items-center justify-center text-gray-500 dark:text-gray-400">
                                            <div class="bg-gray-100 dark:bg-gray-700/50 p-4 rounded-full mb-4">
                                                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2zM10 8.5a.5.5 0 11-1 0 .5.5 0 011 0zm5 5a.5.5 0 11-1 0 .5.5 0 011 0z"></path></svg>
                                            </div>
                                            <p class="text-lg font-semibold text-gray-900 dark:text-gray-100">No transactions found</p>
                                            <p class="text-sm mt-1 mb-4">
                                                @if(request()->anyFilled(['search', 'from_date', 'to_date']))
                                                    Try adjusting your search or date filters.
                                                @else
                                                    Keep track of your finances by logging your first transaction.
                                                @endif
                                            </p>
                                            @if(request()->anyFilled(['search', 'from_date', 'to_date']))
                                                <a href="{{ route('transactions.index') }}" class="text-sm font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-500">
                                                    Clear All Filters
                                                </a>
                                            @else
                                                <button x-data="" x-on:click.prevent="$dispatch('open-modal', 'create-transaction-modal')" class="text-sm font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-500">
                                                    + Add a Transaction
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <!-- Table Footer / Controls --><!-- Table Footer / Controls -->
                <div class="px-6 py-4 bg-gray-50 dark:bg-gray-700/50 border-t border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <!-- Page Size Form -->
                    <form method="GET" action="{{ route('transactions.index') }}" class="flex items-center gap-2">
                        <!-- Preserve current search/filter parameters when changing page size -->
                        @foreach(request()->except(['per_page', 'page']) as $key => $value)
                            @if(is_array($value))
                                @foreach($value as $item)
                                    <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                                @endforeach
                            @else
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endif
                        @endforeach

                        <label for="per_page" class="text-xs font-medium text-gray-500 dark:text-gray-400 whitespace-nowrap">
                            Per page:
                        </label>
                        <select name="per_page" id="per_page" onchange="this.form.submit()" class="text-xs bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 transition-colors cursor-pointer">
                            @foreach([10, 25, 50, 100] as $size)
                                <option value="{{ $size }}" {{ request('per_page', 10) == $size ? 'selected' : '' }}>
                                    {{ $size }}
                                </option>
                            @endforeach
                        </select>
                    </form>

                    <!-- Pagination Links -->
                    @if($transactions->hasPages())
                        <div class="w-full sm:w-auto gap-2 flex flex-wrap justify-center">
                            {{ $transactions->appends(request()->except('page'))->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- ==================== BULK CREATE TRANSACTION MODAL ==================== -->
        <x-modal name="create-transaction-modal" :show="$errors->any()" focusable maxWidth="5xl">
            <div class="p-6 sm:p-8" x-data="bulkTransactionForm()">
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center mb-6 gap-4">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Log Transactions</h2>
                        <p class="text-sm text-gray-500 mt-1">Add one or multiple transactions quickly.</p>
                    </div>
                </div>

                <!-- Validation Errors Display -->
                @if ($errors->any())
                    <div class="mb-6 bg-red-50 dark:bg-red-900/20 border-l-4 border-red-500 p-4 rounded-r-lg">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" /></svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-red-800 dark:text-red-300">There were errors with your submission</h3>
                                <ul class="mt-2 text-sm text-red-700 dark:text-red-400 list-disc list-inside">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('transactions.store') }}">
                    @csrf
                    
                    <div class="overflow-x-auto -mx-6 sm:mx-0 px-6 sm:px-0">
                        <table class="min-w-full text-left border-collapse border-spacing-y-2">
                            <thead>
                                <tr>
                                    <th class="pb-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Date</th>
                                    <th class="pb-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Account</th>
                                    <th class="pb-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Category</th>
                                    <th class="pb-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Amount</th>
                                    <th class="pb-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Notes</th>
                                    <th class="pb-3"></th>
                                </tr>
                            </thead>
                            <tbody class="space-y-2">
                                <template x-for="(row, index) in rows" :key="index">
                                    <tr class="group">
                                        <td class="py-2 pr-2 align-top">
                                            <input type="date" x-bind:name="'transactions[' + index + '][transaction_date]'" x-model="row.transaction_date" required class="block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm transition">
                                        </td>
                                        <td class="py-2 pr-2 align-top">
                                            <select x-bind:name="'transactions[' + index + '][account_id]'" x-model="row.account_id" required class="block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm transition">
                                                <option value="" disabled selected>Select Account</option>
                                                @foreach($accounts as $account)
                                                    <option value="{{ $account->id }}">{{ $account->account_name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="py-2 pr-2 align-top">
                                            <select x-bind:name="'transactions[' + index + '][category_id]'" x-model="row.category_id" required class="block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm transition">
                                                <option value="" disabled selected>Select Category</option>
                                                @foreach($categories as $category)
                                                    <option value="{{ $category->id }}">{{ $category->category_name }} ({{ $category->transactionType->transaction_type_name }})</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="py-2 pr-2 align-top relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 pt-2 flex items-center pointer-events-none text-gray-500">
                                                <span class="text-sm pb-3">$</span>
                                            </div>
                                            <input type="number" step="0.01" x-bind:name="'transactions[' + index + '][amount]'" x-model="row.amount" placeholder="0.00" required class="block w-full pl-7 text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm transition">
                                        </td>
                                        <td class="py-2 pr-2 align-top">
                                            <input type="text" x-bind:name="'transactions[' + index + '][notes]'" x-model="row.notes" placeholder="Optional notes" class="block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm transition">
                                        </td>
                                        <td class="py-2 text-right align-top pt-3">
                                            <button type="button" @click="removeRow(index)" x-show="rows.length > 1" class="text-gray-400 hover:text-red-500 transition-colors p-1 rounded-md hover:bg-red-50 dark:hover:bg-red-900/20" title="Remove Row">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-2 flex flex-col-reverse sm:flex-row justify-end gap-3">
                        <button type="button" @click="addRow()" class="inline-flex items-center px-3 py-1.5 bg-gray-100 dark:bg-gray-700 border border-transparent rounded-md text-sm font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            Add Row
                        </button>
                    </div>

                    <div class="mt-8 flex flex-col-reverse sm:flex-row justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')" class="w-full sm:w-auto justify-center">Cancel</x-secondary-button>
                        <x-primary-button class="w-full sm:w-auto justify-center">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            Save All Transactions
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>

        <!-- ==================== EDIT TRANSACTION MODAL ==================== -->
        <x-modal name="edit-transaction-modal" focusable maxWidth="xl">
            <div class="p-6 sm:p-8">
                <div class="flex items-center gap-3 mb-6">
                    <div class="bg-indigo-100 dark:bg-indigo-900/30 p-2 rounded-lg">
                        <svg class="w-6 h-6 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Edit Transaction</h2>
                </div>

                <form method="POST" x-bind:action="'{{ route('transactions.index') }}/' + editingTransaction.id" class="grid grid-cols-1 gap-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <x-input-label for="edit_date" :value="__('Date')" />
                            <x-text-input id="edit_date" name="transaction_date" type="date" class="mt-1 block w-full focus:ring-indigo-500 rounded-lg" x-model="editingTransaction.transaction_date" required />
                        </div>
                        <div>
                            <x-input-label for="edit_amount" :value="__('Amount')" />
                            <div class="relative mt-1 rounded-md shadow-sm">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                    <span class="text-gray-500 sm:text-sm">$</span>
                                </div>
                                <x-text-input id="edit_amount" name="amount" type="number" step="0.01" class="block w-full pl-7 focus:ring-indigo-500 rounded-lg" x-model="editingTransaction.amount" required />
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <x-input-label for="edit_account_id" :value="__('Account')" />
                            <select id="edit_account_id" name="account_id" x-model="editingTransaction.account_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm transition" required>
                                @foreach($accounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->account_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="edit_category_id" :value="__('Category')" />
                            <select id="edit_category_id" name="category_id" x-model="editingTransaction.category_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm transition" required>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->category_name }} ({{ $category->transactionType->transaction_type_name }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <x-input-label for="edit_notes" :value="__('Notes (Optional)')" />
                        <textarea id="edit_notes" name="notes" rows="3" x-model="editingTransaction.notes" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-lg shadow-sm transition" placeholder="Add any details about this transaction here..."></textarea>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 mt-4 border-t border-gray-100 dark:border-gray-800 pt-6">
                        <x-secondary-button x-on:click="$dispatch('close')" class="w-full sm:w-auto justify-center">Cancel</x-secondary-button>
                        <x-primary-button class="w-full sm:w-auto justify-center">Update Transaction</x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>
    </div>

    <script>
        // Alpine data function for managing bulk rows
        function bulkTransactionForm() {
            return {
                rows: [{ 
                    account_id: '', 
                    category_id: '', 
                    amount: '', 
                    transaction_date: new Date().toISOString().substring(0, 10), 
                    notes: '' 
                }],
                addRow() {
                    // Carry over the date from the last row for faster entry
                    let lastDate = this.rows.length > 0 ? this.rows[this.rows.length - 1].transaction_date : new Date().toISOString().substring(0, 10);
                    
                    this.rows.push({ 
                        account_id: '', 
                        category_id: '', 
                        amount: '', 
                        transaction_date: lastDate, 
                        notes: '' 
                    });
                },
                removeRow(index) {
                    if (this.rows.length > 1) {
                        this.rows.splice(index, 1);
                    }
                }
            }
        }

        function confirmDelete(event) {
            event.preventDefault();
            const form = event.target;

            Swal.fire({
                title: 'Delete Transaction?',
                text: "This action cannot be undone.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444', // Tailwind Red-500
                cancelButtonColor: '#6B7280',  // Tailwind Gray-500
                confirmButtonText: 'Yes, delete it',
                cancelButtonText: 'Cancel',
                customClass: {
                    popup: 'rounded-xl',
                    confirmButton: 'font-semibold rounded-lg',
                    cancelButton: 'font-semibold rounded-lg'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        }
    </script>
</x-app-layout>