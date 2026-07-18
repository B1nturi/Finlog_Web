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
            <div class="flex justify-between items-center">
                <h2 class="font-bold text-3xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ 'Transactions' }}
                </h2>
                <button 
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-transaction-modal')"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-bold text-sm text-white uppercase tracking-wide hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Add Transactions
                </button>
            </div>
        </x-slot>

        <div class="space-y-6">
            <!-- Status Message -->
            @if (session('status'))
                <div 
                    x-data="{ show: true }"
                    x-show="show"
                    x-init="setTimeout(() => show = false, 3000)"
                    class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-700 text-green-700 dark:text-green-300 px-4 py-3 rounded-lg relative transition-all duration-500" role="alert">
                    <span class="block sm:inline">{{ session('status') }}</span>
                </div>
            @endif

            <!-- Transactions Table -->
            <div class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700/50">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Category / Notes</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Account</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Amount</th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($transactions as $transaction)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/25 transition duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">
                                        {{ $transaction->transaction_date->format('M d, Y') }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-col">
                                            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                                {{ $transaction->category->category_name ?? 'Uncategorized' }}
                                            </span>
                                            @if($transaction->notes)
                                                <span class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-xs">
                                                    {{ $transaction->notes }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">
                                        {{ $transaction->account->account_name ?? 'Unknown Account' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center text-sm font-bold text-gray-900 dark:text-gray-100">
                                            ${{ number_format($transaction->amount, 2) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <button @click="openEditModal({{ json_encode($transaction) }})" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 font-semibold mr-4">
                                            Edit
                                        </button>
                                        <form action="{{ route('transactions.destroy', $transaction->id) }}" method="POST" class="inline-block" onsubmit="confirmDelete(event)">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 dark:text-red-400 hover:text-red-900 font-semibold">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                        No transactions found. Start by adding one!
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

        <!-- ==================== BULK CREATE TRANSACTION MODAL ==================== -->
        <x-modal name="create-transaction-modal" :show="$errors->any()" focusable maxWidth="4xl">
            <div class="p-6" x-data="bulkTransactionForm()">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">
                        {{ 'Bulk Log Transactions' }}
                    </h2>
                    <button type="button" @click="addRow()" class="text-sm font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                        + Add Another Row
                    </button>
                </div>

                <!-- Validation Errors Display -->
                @if ($errors->any())
                    <div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                        <ul class="list-disc list-inside text-sm">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('transactions.store') }}">
                    @csrf
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-gray-100 dark:border-gray-800">
                                    <th class="pb-2 text-sm font-semibold text-gray-700 dark:text-gray-300">Date</th>
                                    <th class="pb-2 text-sm font-semibold text-gray-700 dark:text-gray-300">Account</th>
                                    <th class="pb-2 text-sm font-semibold text-gray-700 dark:text-gray-300">Category</th>
                                    <th class="pb-2 text-sm font-semibold text-gray-700 dark:text-gray-300">Amount</th>
                                    <th class="pb-2 text-sm font-semibold text-gray-700 dark:text-gray-300">Notes</th>
                                    <th class="pb-2"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(row, index) in rows" :key="index">
                                    <tr>
                                        <td class="py-3 pr-2">
                                            <input type="date" x-bind:name="'transactions[' + index + '][transaction_date]'" x-model="row.transaction_date" required class="block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm">
                                        </td>
                                        <td class="py-3 pr-2">
                                            <select x-bind:name="'transactions[' + index + '][account_id]'" x-model="row.account_id" required class="block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm">
                                                <option value="">Select...</option>
                                                @foreach($accounts as $account)
                                                    <option value="{{ $account->id }}">{{ $account->account_name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="py-3 pr-2">
                                            <select x-bind:name="'transactions[' + index + '][category_id]'" x-model="row.category_id" required class="block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm">
                                                <option value="">Select...</option>
                                                @foreach($categories as $category)
                                                    <option value="{{ $category->id }}">{{ $category->category_name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="py-3 pr-2">
                                            <input type="number" step="0.01" x-bind:name="'transactions[' + index + '][amount]'" x-model="row.amount" placeholder="0.00" required class="block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm">
                                        </td>
                                        <td class="py-3 pr-2">
                                            <input type="text" x-bind:name="'transactions[' + index + '][notes]'" x-model="row.notes" placeholder="Optional" class="block w-full text-sm border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm">
                                        </td>
                                        <td class="py-3 text-right">
                                            <button type="button" @click="removeRow(index)" x-show="rows.length > 1" class="text-red-500 hover:text-red-700 font-bold px-2 py-1" title="Remove Row">&times;</button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                        <x-primary-button>Save All Transactions</x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>

        <!-- ==================== EDIT TRANSACTION MODAL ==================== -->
        <x-modal name="edit-transaction-modal" focusable>
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Edit Transaction</h2>

                <form method="POST" x-bind:action="'{{ route('transactions.index') }}/' + editingTransaction.id" class="mt-6 grid grid-cols-1 gap-6">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="edit_date" :value="__('Date')" />
                            <x-text-input id="edit_date" name="transaction_date" type="date" class="mt-1 block w-full" x-model="editingTransaction.transaction_date" required />
                        </div>
                        <div>
                            <x-input-label for="edit_amount" :value="__('Amount')" />
                            <x-text-input id="edit_amount" name="amount" type="number" step="0.01" class="mt-1 block w-full" x-model="editingTransaction.amount" required />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="edit_account_id" :value="__('Account')" />
                            <select id="edit_account_id" name="account_id" x-model="editingTransaction.account_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm" required>
                                @foreach($accounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->account_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-input-label for="edit_category_id" :value="__('Category')" />
                            <select id="edit_category_id" name="category_id" x-model="editingTransaction.category_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm" required>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->category_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <x-input-label for="edit_notes" :value="__('Notes')" />
                        <textarea id="edit_notes" name="notes" rows="2" x-model="editingTransaction.notes" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 rounded-md shadow-sm"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 mt-2">
                        <x-secondary-button x-on:click="$dispatch('close')">Cancel</x-secondary-button>
                        <x-primary-button>Update Transaction</x-primary-button>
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
                title: 'Are you sure?',
                text: "This action cannot be undone!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        }
    </script>
</x-app-layout>