<x-app-layout>
    <!-- Alpine Data Context for Editing -->
    <div x-data="{
        editingTransaction: { 
            id: null, 
            account_id: '', 
            category_id: '', 
            type: 'expense', 
            amount: '', 
            transaction_date: '', 
            notes: '' 
        },
        openEditModal(transaction) {
            this.editingTransaction.id = transaction.transaction_id;
            this.editingTransaction.account_id = transaction.account_id;
            this.editingTransaction.category_id = transaction.category_id;
            this.editingTransaction.type = transaction.type;
            this.editingTransaction.amount = transaction.amount;
            // Format date to YYYY-MM-DD for HTML date input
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
                <!-- Trigger Create Modal -->
                <button 
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-transaction-modal')"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-bold text-sm text-white uppercase tracking-wide hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Add Transaction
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
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Date
                                </th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Category / Notes
                                </th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Account
                                </th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Amount
                                </th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Actions
                                </th>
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
                                        <div class="flex items-center">
                                            @php
                                                $colorClass = match($transaction->type) {
                                                    'income' => 'text-green-600 dark:text-green-400 bg-green-100 dark:bg-green-900/30',
                                                    'expense' => 'text-red-600 dark:text-red-400 bg-red-100 dark:bg-red-900/30',
                                                    'transfer' => 'text-blue-600 dark:text-blue-400 bg-blue-100 dark:bg-blue-900/30',
                                                    default => 'text-gray-600'
                                                };
                                                $sign = $transaction->type == 'expense' ? '-' : '+';
                                                if($transaction->type == 'transfer') $sign = '';
                                            @endphp
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold {{ $colorClass }}">
                                                {{ $sign }}${{ number_format($transaction->amount, 2) }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <button 
                                            @click="openEditModal({{ json_encode($transaction) }})"
                                            class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 font-semibold mr-4 focus:outline-none">
                                            Edit
                                        </button>
                                        
                                        <form action="{{ route('transactions.destroy', $transaction->transaction_id) }}" method="POST" class="inline-block" onsubmit="confirmDelete(event)">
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

        <!-- ==================== CREATE TRANSACTION MODAL ==================== -->
        <x-modal name="create-transaction-modal" :show="$errors->any()" focusable>
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                    {{ 'Log New Transaction' }}
                </h2>

                <form method="POST" action="{{ route('transactions.store') }}" class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                    @csrf

                    <!-- Account Select -->
                    <div class="col-span-1">
                        <x-input-label for="create_account_id" :value="__('Account')" />
                        <select id="create_account_id" name="account_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                            <option value="">Select Account</option>
                            @foreach($accounts as $account)
                                <option value="{{ $account->account_id }}" {{ old('account_id') == $account->account_id ? 'selected' : '' }}>
                                    {{ $account->account_name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('account_id')" class="mt-2" />
                    </div>

                    <!-- Category Select -->
                    <div class="col-span-1">
                        <x-input-label for="create_category_id" :value="__('Category')" />
                        <select id="create_category_id" name="category_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                            <option value="">Select Category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->category_id }}" {{ old('category_id') == $category->category_id ? 'selected' : '' }}>
                                    {{ $category->category_name }} ({{ ucfirst($category->type) }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                    </div>

                    <!-- Type Select -->
                    <div class="col-span-1">
                        <x-input-label for="create_type" :value="__('Type')" />
                        <select id="create_type" name="type" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                            <option value="expense" {{ old('type') == 'expense' ? 'selected' : '' }}>Expense</option>
                            <option value="income" {{ old('type') == 'income' ? 'selected' : '' }}>Income</option>
                            <option value="transfer" {{ old('type') == 'transfer' ? 'selected' : '' }}>Transfer</option>
                        </select>
                        <x-input-error :messages="$errors->get('type')" class="mt-2" />
                    </div>

                    <!-- Amount -->
                    <div class="col-span-1">
                        <x-input-label for="create_amount" :value="__('Amount')" />
                        <x-text-input id="create_amount" name="amount" type="number" step="0.01" class="mt-1 block w-full" :value="old('amount')" required placeholder="0.00" />
                        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                    </div>

                    <!-- Date -->
                    <div class="col-span-1">
                        <x-input-label for="create_date" :value="__('Date')" />
                        <x-text-input id="create_date" name="transaction_date" type="date" class="mt-1 block w-full" :value="old('transaction_date', date('Y-m-d'))" required />
                        <x-input-error :messages="$errors->get('transaction_date')" class="mt-2" />
                    </div>

                    <!-- Notes (Full Width) -->
                    <div class="col-span-1 md:col-span-2">
                        <x-input-label for="create_notes" :value="__('Notes (Optional)')" />
                        <textarea id="create_notes" name="notes" rows="3" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">{{ old('notes') }}</textarea>
                        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                    </div>

                    <div class="col-span-1 md:col-span-2 flex justify-end gap-3 mt-2">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ 'Cancel' }}
                        </x-secondary-button>
                        <x-primary-button class="ml-3">
                            {{ 'Save Transaction' }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>

        <!-- ==================== EDIT TRANSACTION MODAL ==================== -->
        <x-modal name="edit-transaction-modal" focusable>
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                    {{ 'Edit Transaction' }}
                </h2>

                <form method="POST" x-bind:action="'{{ route('transactions.index') }}/' + editingTransaction.id" class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                    @csrf
                    @method('PUT')

                    <!-- Account Select -->
                    <div class="col-span-1">
                        <x-input-label for="edit_account_id" :value="__('Account')" />
                        <select id="edit_account_id" name="account_id" x-model="editingTransaction.account_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                            @foreach($accounts as $account)
                                <option value="{{ $account->account_id }}">{{ $account->account_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Category Select -->
                    <div class="col-span-1">
                        <x-input-label for="edit_category_id" :value="__('Category')" />
                        <select id="edit_category_id" name="category_id" x-model="editingTransaction.category_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                            @foreach($categories as $category)
                                <option value="{{ $category->category_id }}">{{ $category->category_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Type Select -->
                    <div class="col-span-1">
                        <x-input-label for="edit_type" :value="__('Type')" />
                        <select id="edit_type" name="type" x-model="editingTransaction.type" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                            <option value="expense">Expense</option>
                            <option value="income">Income</option>
                            <option value="transfer">Transfer</option>
                        </select>
                    </div>

                    <!-- Amount -->
                    <div class="col-span-1">
                        <x-input-label for="edit_amount" :value="__('Amount')" />
                        <x-text-input id="edit_amount" name="amount" type="number" step="0.01" class="mt-1 block w-full" x-model="editingTransaction.amount" required />
                    </div>

                    <!-- Date -->
                    <div class="col-span-1">
                        <x-input-label for="edit_date" :value="__('Date')" />
                        <x-text-input id="edit_date" name="transaction_date" type="date" class="mt-1 block w-full" x-model="editingTransaction.transaction_date" required />
                    </div>

                    <!-- Notes -->
                    <div class="col-span-1 md:col-span-2">
                        <x-input-label for="edit_notes" :value="__('Notes')" />
                        <textarea id="edit_notes" name="notes" rows="3" x-model="editingTransaction.notes" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm"></textarea>
                    </div>

                    <div class="col-span-1 md:col-span-2 flex justify-end gap-3 mt-2">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ 'Cancel' }}
                        </x-secondary-button>
                        <x-primary-button class="ml-3">
                            {{ 'Update Transaction' }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>
    </div>

    <!-- 
      CDN Script Removed. 
      SweetAlert2 is now expected to be imported in resources/js/app.js 
      and assigned to window.Swal 
    -->
    <script>
        function confirmDelete(event) {
            event.preventDefault();
            const form = event.target;

            // Assumes window.Swal is defined in app.js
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