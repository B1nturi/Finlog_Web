{{-- ==================== EDIT TRANSACTION MODAL ==================== --}}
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

        <form method="POST" x-bind:action="'{{ route('transactions.index') }}/' + editingTransaction.id" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {{-- Date --}}
                <div>
                    <label for="edit_date" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Date</label>
                    <input id="edit_date" name="transaction_date" type="date" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" x-model="editingTransaction.transaction_date" required />
                </div>

                {{-- Amount --}}
                <div>
                    <label for="edit_amount" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Amount (৳)</label>
                    <input id="edit_amount" name="amount" type="number" step="0.01" min="0.01" class="w-full text-sm font-bold bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" x-model="editingTransaction.amount" required />
                </div>

                {{-- Type --}}
                <div>
                    <label for="edit_type" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Type</label>
                    <select id="edit_type" name="transaction_type_id" x-model="editingTransaction.transaction_type_id" @change="syncFields(editingTransaction, 'transaction_type_id', 'to_account_id', 'category_id', 'contact_id')" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" required>
                        @foreach($transactionTypes as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- From Account --}}
                <div>
                    <label for="edit_account" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Account</label>
                    <select id="edit_account" name="account_id" x-model="editingTransaction.account_id" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" required>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- To Account (for Transfer) --}}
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

                {{-- Category (for Expense) --}}
                <div x-show="categoryType(editingTransaction.transaction_type_id) === 'Expense'" x-cloak>
                    <label for="edit_category_expense" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Category</label>
                    <select id="edit_category_expense"
                        :name="categoryType(editingTransaction.transaction_type_id) === 'Expense' ? 'category_id' : ''"
                        x-model="editingTransaction.category_id"
                        :disabled="categoryType(editingTransaction.transaction_type_id) !== 'Expense'"
                        class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100">
                        <option value="">Select Category...</option>
                        @foreach($categories->where('type', 'Expense') as $parentCategory)
                            @if($parentCategory->children->where('type', 'Expense')->isNotEmpty())
                                <optgroup label="{{ $parentCategory->name }}">
                                    @foreach($parentCategory->children->where('type', 'Expense') as $child)
                                        <option value="{{ $child->id }}">{{ $child->name }}</option>
                                    @endforeach
                                </optgroup>
                            @else
                                <option value="{{ $parentCategory->id }}">{{ $parentCategory->name }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                {{-- Category (for Income) --}}
                <div x-show="categoryType(editingTransaction.transaction_type_id) === 'Income'" x-cloak>
                    <label for="edit_category_income" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Category</label>
                    <select id="edit_category_income"
                        :name="categoryType(editingTransaction.transaction_type_id) === 'Income' ? 'category_id' : ''"
                        x-model="editingTransaction.category_id"
                        :disabled="categoryType(editingTransaction.transaction_type_id) !== 'Income'"
                        class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100">
                        <option value="">Select Category...</option>
                        @foreach($categories->where('type', 'Income') as $parentCategory)
                            @if($parentCategory->children->where('type', 'Income')->isNotEmpty())
                                <optgroup label="{{ $parentCategory->name }}">
                                    @foreach($parentCategory->children->where('type', 'Income') as $child)
                                        <option value="{{ $child->id }}">{{ $child->name }}</option>
                                    @endforeach
                                </optgroup>
                            @else
                                <option value="{{ $parentCategory->id }}">{{ $parentCategory->name }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                {{-- Contact (for Borrow, Lend, Repay, Collect) --}}
                <div x-show="showContact(editingTransaction.transaction_type_id)" x-cloak>
                    <label for="edit_contact" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Contact</label>
                    <select id="edit_contact" name="contact_id" x-model="editingTransaction.contact_id" :disabled="!showContact(editingTransaction.transaction_type_id)" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100">
                        <option value="">Select Contact...</option>
                        @foreach($contacts as $contact)
                            <option value="{{ $contact->id }}">{{ $contact->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Notes --}}
                <div class="sm:col-span-2">
                    <label for="edit_notes" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Notes</label>
                    <input id="edit_notes" name="notes" type="text" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" x-model="editingTransaction.notes" />
                </div>

                {{-- Attachment Management --}}
                <div class="sm:col-span-2 space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400">
                        Receipt / Attachment
                    </label>

                    {{-- Existing Attachment Info --}}
                    <div x-show="editingTransaction.attachment" x-cloak class="flex items-center justify-between p-2.5 bg-gray-50 dark:bg-gray-900/60 rounded-xl border border-gray-200 dark:border-gray-700 text-xs">
                        <div class="flex items-center gap-2 text-gray-700 dark:text-gray-300">
                            <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path>
                            </svg>
                            <span class="font-medium">Current file attached</span>
                            <a :href="editingTransaction.attachment_url || ('{{ url('/transactions') }}/' + editingTransaction.id + '/attachment')" target="_blank" class="text-indigo-600 dark:text-indigo-400 hover:underline font-semibold ml-1">
                                [View / Download]
                            </a>
                        </div>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer text-red-600 dark:text-red-400 hover:text-red-700">
                            <input type="checkbox" name="remove_attachment" value="1" x-model="editingTransaction.remove_attachment" class="rounded border-gray-300 dark:border-gray-600 text-red-600 focus:ring-red-500 text-xs">
                            <span class="text-xs font-medium">Remove file</span>
                        </label>
                    </div>

                    {{-- Upload New / Replacement Attachment --}}
                    <div>
                        <input
                            id="edit_attachment"
                            name="attachment"
                            type="file"
                            accept=".png,.jpg,.jpeg,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt"
                            class="w-full text-xs text-gray-500 dark:text-gray-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-950/60 dark:file:text-indigo-300 hover:file:bg-indigo-100 dark:hover:file:bg-indigo-900 cursor-pointer border border-gray-300 dark:border-gray-700 rounded-xl bg-white dark:bg-gray-900 py-1 px-2 focus:outline-none focus:ring-1 focus:ring-indigo-500" />
                        <span class="text-[10px] text-gray-400 mt-0.5 block">Upload a new file to replace or add attachment (Max 10MB)</span>
                    </div>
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
