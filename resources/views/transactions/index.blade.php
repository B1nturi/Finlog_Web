<x-app-layout>
    <!-- Alpine Data Context for Transactions -->
    <div x-data="{
        transactionTypes: @js($transactionTypes->mapWithKeys(fn ($type) => [$type->id => ['name' => $type->name, 'operation' => $type->operation]])),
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
        typeFor(typeId) {
            return this.transactionTypes[typeId] || null;
        },
        showCategory(typeId) {
            return ['Income', 'Expense'].includes(this.typeFor(typeId)?.name);
        },
        showContact(typeId) {
            return ['Borrow', 'Lend', 'Repay', 'Collect'].includes(this.typeFor(typeId)?.name);
        },
        showToAccount(typeId) {
            return this.typeFor(typeId)?.name === 'Transfer';
        },
        syncRowFields(row) {
            if (!this.showToAccount(row.type)) row.to_account = '';
            if (!this.showCategory(row.type)) row.category = '';
            if (!this.showContact(row.type)) row.contact = '';
        },
        syncEditingFields() {
            if (!this.showToAccount(this.editingTransaction.transaction_type_id)) this.editingTransaction.to_account_id = '';
            if (!this.showCategory(this.editingTransaction.transaction_type_id)) this.editingTransaction.category_id = '';
            if (!this.showContact(this.editingTransaction.transaction_type_id)) this.editingTransaction.contact_id = '';
        },
        openEditModal(transaction) {
            this.editingTransaction.id = transaction.id;
            this.editingTransaction.transaction_type_id = transaction.transaction_type_id;
            this.editingTransaction.account_id = transaction.account_id;
            this.editingTransaction.to_account_id = transaction.to_account_id || '';
            this.editingTransaction.category_id = transaction.category_id || '';
            this.editingTransaction.contact_id = transaction.contact_id || '';
            this.editingTransaction.amount = transaction.amount;
            // Format date for HTML input (YYYY-MM-DD)
            this.editingTransaction.transaction_date = transaction.transaction_date ? transaction.transaction_date.split('T')[0] : '';
            this.editingTransaction.notes = transaction.notes || '';
            this.syncEditingFields();
            
            $dispatch('open-modal', 'edit-transaction-modal');
        }
    }">
        <x-slot name="header">
            <div class="flex justify-between items-center">
                <h2 class="font-bold text-3xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ __('Transactions') }}
                </h2>
                <!-- Trigger Create Modal -->
                <button 
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-transaction-modal')"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-bold text-sm text-white uppercase tracking-wide hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Add Transactions
                </button>
            </div>
        </x-slot>

        <div class="space-y-6 max-w-7xl mx-auto sm:px-6 lg:px-8 py-8">
            <!-- Status Message -->
            @if (session('status'))
                <div 
                    x-data="{ show: true }"
                    x-show="show"
                    x-init="setTimeout(() => show = false, 4000)"
                    class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-700 text-green-700 dark:text-green-300 px-4 py-3 rounded-lg relative transition-all duration-500" role="alert">
                    <span class="block sm:inline">{{ session('status') }}</span>
                </div>
            @endif

            <!-- Filters Section -->
            <form method="GET" action="{{ route('transactions.index') }}" class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-xl p-4 border border-gray-200 dark:border-gray-700 flex flex-wrap gap-4 items-end">
                <div class="flex-1 min-w-[200px]">
                    <x-input-label for="search" :value="__('Search')" />
                    <x-text-input id="search" name="search" type="text" class="mt-1 block w-full" value="{{ request('search') }}" placeholder="Notes, Category, Account..." />
                </div>
                
                <div>
                    <x-input-label for="from_date" :value="__('From Date')" />
                    <x-text-input id="from_date" name="from_date" type="date" class="mt-1 block w-full" value="{{ request('from_date') }}" />
                </div>

                <div>
                    <x-input-label for="to_date" :value="__('To Date')" />
                    <x-text-input id="to_date" name="to_date" type="date" class="mt-1 block w-full" value="{{ request('to_date') }}" />
                </div>

                <div class="flex items-center gap-2">
                    <x-primary-button type="submit">
                        {{ __('Filter') }}
                    </x-primary-button>
                    <a href="{{ route('transactions.index') }}" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-500 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 disabled:opacity-25 transition ease-in-out duration-150">
                        Clear
                    </a>
                </div>
            </form>

            <!-- Validation Errors for Bulk Insert (If Any) -->
            @if ($errors->any())
                <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-700 text-red-700 dark:text-red-300 px-4 py-3 rounded-lg">
                    <ul class="list-disc list-inside text-sm">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Transactions Table -->
            <div class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700/50">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Account(s)</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Details</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Amount</th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($transactions as $tx)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/25 transition duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100 font-medium">
                                        {{ \Carbon\Carbon::parse($tx->transaction_date)->format('M d, Y') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">
                                            {{ $tx->transactionType->name ?? 'N/A' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        <div class="flex items-center gap-1">
                                            <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $tx->account->account_name ?? 'N/A' }}</span>
                                            @if($tx->toAccount)
                                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                                                <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $tx->toAccount->account_name }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        @if(in_array($tx->transactionType->name ?? '', ['Income', 'Expense']))
                                            {{ $tx->category->category_name ?? $tx->category->name ?? '-' }}
                                        @elseif(in_array($tx->transactionType->name ?? '', ['Borrow', 'Lend', 'Repay', 'Collect']))
                                            {{ $tx->contact->name ?? '-' }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900 dark:text-gray-100">
                                        ${{ number_format($tx->amount, 2) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <button 
                                            @click="openEditModal({{ json_encode($tx) }})"
                                            class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 font-semibold mr-4 focus:outline-none">
                                            Edit
                                        </button>
                                        
                                        <form action="{{ route('transactions.destroy', $tx->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this transaction?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300 font-semibold focus:outline-none">
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                        No transactions found matching your criteria.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                @if($transactions->hasPages())
                    <div class="px-6 py-4 bg-gray-50 dark:bg-gray-700/50 border-t border-gray-200 dark:border-gray-700">
                        {{ $transactions->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- ==================== CREATE TRANSACTIONS MODAL (BULK) ==================== -->
        <x-modal name="create-transaction-modal" maxWidth="5xl" focusable>
            <div class="p-6" x-data="{
                rows: [
                    { id: Date.now() + Math.random(), type: '', account: '', to_account: '', category: '', contact: '', amount: '', date: '{{ date('Y-m-d') }}', notes: '' }
                ],
                addRow() {
                    this.rows.push({ id: Date.now() + Math.random(), type: '', account: '', to_account: '', category: '', contact: '', amount: '', date: '{{ date('Y-m-d') }}', notes: '' });
                },
                removeRow(id) {
                    if (this.rows.length > 1) {
                        this.rows = this.rows.filter(row => row.id !== id);
                    }
                }
            }">
                <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                    {{ __('Record Transactions') }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ __('Add one or multiple transactions at once.') }}
                </p>

                <form method="POST" action="{{ route('transactions.store') }}" class="mt-6">
                    @csrf
                    
                    <div class="space-y-4 max-h-[60vh] overflow-y-auto pr-2">
                        <template x-for="(row, index) in rows" :key="row.id">
                            <div class="bg-gray dark:bg-gray-700/30 p-4 rounded-lg border border-gray-200 dark:border-gray-700 relative">
                                
                                <!-- Delete Row Button -->
                                <button type="button" @click="removeRow(row.id)" x-show="rows.length > 1" class="absolute top-2 right-2 text-red-500 hover:text-red-700 focus:outline-none">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                </button>

                                <div class="overflow-x-auto pt-4 md:pt-0">
                                    <div class="flex min-w-max items-end gap-3">
                                    <!-- Date -->
                                    <div class="w-36 shrink-0">
                                        <x-input-label x-bind:for="'tx_date_' + index" :value="__('Date')" />
                                        <x-text-input x-bind:id="'tx_date_' + index" x-bind:name="'transactions[' + index + '][transaction_date]'" type="date" class="mt-1 block w-full text-sm" x-model="row.date" required />
                                    </div>

                                    <!-- Type -->
                                    <div class="w-40 shrink-0">
                                        <x-input-label x-bind:for="'tx_type_' + index" :value="__('Type')" />
                                        <select x-bind:id="'tx_type_' + index" x-bind:name="'transactions[' + index + '][transaction_type_id]'" x-model="row.type" @change="syncRowFields(row)" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm text-sm" required>
                                            <option value="" disabled>Select...</option>
                                            @foreach($transactionTypes as $type)
                                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- From Account -->
                                    <div class="w-40 shrink-0">
                                        <x-input-label x-bind:for="'tx_acc_' + index" :value="__('Account')" />
                                        <select x-bind:id="'tx_acc_' + index" x-bind:name="'transactions[' + index + '][account_id]'" x-model="row.account" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm text-sm" required>
                                            <option value="" disabled selected>Select...</option>
                                            @foreach($accounts as $account)
                                                <option value="{{ $account->id }}">{{ $account->account_name ?? $account->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- To Account -->
                                    <div class="w-44 shrink-0" x-show="showToAccount(row.type)" x-cloak>
                                        <x-input-label x-bind:for="'tx_to_acc_' + index" :value="__('To Account (Transfer)')" />
                                        <select x-bind:id="'tx_to_acc_' + index" x-bind:name="'transactions[' + index + '][to_account_id]'" x-model="row.to_account" :disabled="!showToAccount(row.type)" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm text-sm" required>
                                            <option value="">None</option>
                                            @foreach($accounts as $account)
                                                <option value="{{ $account->id }}">{{ $account->account_name ?? $account->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- Category -->
                                    <div class="w-44 shrink-0" x-show="showCategory(row.type)" x-cloak>
                                        <x-input-label x-bind:for="'tx_cat_' + index" :value="__('Category')" />
                                        <select x-bind:id="'tx_cat_' + index" x-bind:name="'transactions[' + index + '][category_id]'" x-model="row.category" :disabled="!showCategory(row.type)" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm text-sm">
                                            <option value="">None</option>
                                            @foreach($categories as $parentCategory)
                                                <option value="{{ $parentCategory->id }}" class="font-bold">{{ $parentCategory->category_name ?? $parentCategory->name }}</option>
                                                @foreach($parentCategory->children as $child)
                                                    <option value="{{ $child->id }}">&nbsp;&nbsp;-- {{ $child->category_name ?? $child->name }}</option>
                                                @endforeach
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- Contact -->
                                    <div class="w-44 shrink-0" x-show="showContact(row.type)" x-cloak>
                                        <x-input-label x-bind:for="'tx_con_' + index" :value="__('Contact')" />
                                        <select x-bind:id="'tx_con_' + index" x-bind:name="'transactions[' + index + '][contact_id]'" x-model="row.contact" :disabled="!showContact(row.type)" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm text-sm">
                                            <option value="">None</option>
                                            @foreach($contacts as $contact)
                                                <option value="{{ $contact->id }}">{{ $contact->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- Amount -->
                                    <div class="w-36 shrink-0">
                                        <x-input-label x-bind:for="'tx_amount_' + index" :value="__('Amount')" />
                                        <x-text-input x-bind:id="'tx_amount_' + index" x-bind:name="'transactions[' + index + '][amount]'" type="number" step="0.01" min="0.01" class="mt-1 block w-full text-sm" x-model="row.amount" required />
                                    </div>

                                    <!-- Notes -->
                                    <div class="w-56 shrink-0">
                                        <x-input-label x-bind:for="'tx_notes_' + index" :value="__('Notes')" />
                                        <x-text-input x-bind:id="'tx_notes_' + index" x-bind:name="'transactions[' + index + '][notes]'" type="text" class="mt-1 block w-full text-sm" x-model="row.notes" />
                                    </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="mt-4 flex items-center justify-between">
                        <button type="button" @click="addRow()" class="text-sm text-indigo-600 dark:text-indigo-400 font-bold hover:underline focus:outline-none">
                            + Add Another Row
                        </button>

                        <div class="flex gap-3">
                            <x-secondary-button x-on:click="$dispatch('close')">
                                {{ __('Cancel') }}
                            </x-secondary-button>
                            <x-primary-button>
                                {{ __('Save Transactions') }}
                            </x-primary-button>
                        </div>
                    </div>
                </form>
            </div>
        </x-modal>

        <!-- ==================== EDIT TRANSACTION MODAL ==================== -->
        <x-modal name="edit-transaction-modal" focusable>
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                    {{ __('Edit Transaction') }}
                </h2>
                
                <form method="POST" x-bind:action="'{{ route('transactions.index') }}/' + editingTransaction.id" class="mt-6 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Date -->
                        <div>
                            <x-input-label for="edit_date" :value="__('Date')" />
                            <x-text-input id="edit_date" name="transaction_date" type="date" class="mt-1 block w-full" x-model="editingTransaction.transaction_date" required />
                        </div>

                        <!-- Amount -->
                        <div>
                            <x-input-label for="edit_amount" :value="__('Amount')" />
                            <x-text-input id="edit_amount" name="amount" type="number" step="0.01" min="0.01" class="mt-1 block w-full" x-model="editingTransaction.amount" required />
                        </div>

                        <!-- Type -->
                        <div>
                            <x-input-label for="edit_type" :value="__('Type')" />
                            <select id="edit_type" name="transaction_type_id" x-model="editingTransaction.transaction_type_id" @change="syncEditingFields()" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm" required>
                                @foreach($transactionTypes as $type)
                                    <option value="{{ $type->id }}">{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- From Account -->
                        <div>
                            <x-input-label for="edit_account" :value="__('Account')" />
                            <select id="edit_account" name="account_id" x-model="editingTransaction.account_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm" required>
                                @foreach($accounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->account_name ?? $account->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- To Account -->
                        <div x-show="showToAccount(editingTransaction.transaction_type_id)" x-cloak>
                            <x-input-label for="edit_to_account" :value="__('To Account (Transfer)')" />
                            <select id="edit_to_account" name="to_account_id" x-model="editingTransaction.to_account_id" :disabled="!showToAccount(editingTransaction.transaction_type_id)" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm" required>
                                <option value="">None</option>
                                @foreach($accounts as $account)
                                    <!-- Prevent selecting the exact same account -->
                                    <option value="{{ $account->id }}" x-show="editingTransaction.account_id != '{{ $account->id }}'">
                                        {{ $account->account_name ?? $account->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Category -->
                        <div x-show="showCategory(editingTransaction.transaction_type_id)" x-cloak>
                            <x-input-label for="edit_category" :value="__('Category')" />
                            <select id="edit_category" name="category_id" x-model="editingTransaction.category_id" :disabled="!showCategory(editingTransaction.transaction_type_id)" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm">
                                <option value="">None</option>
                                @foreach($categories as $parentCategory)
                                    <option value="{{ $parentCategory->id }}" class="font-bold">{{ $parentCategory->category_name ?? $parentCategory->name }}</option>
                                    @foreach($parentCategory->children as $child)
                                        <option value="{{ $child->id }}">&nbsp;&nbsp;-- {{ $child->category_name ?? $child->name }}</option>
                                    @endforeach
                                @endforeach
                            </select>
                        </div>

                        <!-- Contact -->
                        <div x-show="showContact(editingTransaction.transaction_type_id)" x-cloak>
                            <x-input-label for="edit_contact" :value="__('Contact')" />
                            <select id="edit_contact" name="contact_id" x-model="editingTransaction.contact_id" :disabled="!showContact(editingTransaction.transaction_type_id)" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm">
                                <option value="">None</option>
                                @foreach($contacts as $contact)
                                    <option value="{{ $contact->id }}">{{ $contact->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Notes -->
                        <div class="md:col-span-2">
                            <x-input-label for="edit_notes" :value="__('Notes')" />
                            <x-text-input id="edit_notes" name="notes" type="text" class="mt-1 block w-full" x-model="editingTransaction.notes" />
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancel') }}
                        </x-secondary-button>
                        <x-primary-button class="ml-3">
                            {{ __('Update Transaction') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>

    </div>
</x-app-layout>