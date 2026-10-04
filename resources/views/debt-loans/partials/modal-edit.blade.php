{{-- ==================== EDIT DEBT / LOAN MODAL ==================== --}}
<x-modal name="edit-debt-loan-modal" maxWidth="2xl" focusable>
    <div class="p-6">
        <div class="pb-3 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                {{ __('Edit Debt / Loan Entry') }}
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                Update record details. Account balances and contact totals will recalculate.
            </p>
        </div>

        <form method="POST" x-bind:action="'{{ route('debt-loans.index') }}/' + editingTransaction.id" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {{-- Date --}}
                <div>
                    <label for="edit_debt_date" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Date</label>
                    <input id="edit_debt_date" name="transaction_date" type="date" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" x-model="editingTransaction.transaction_date" required />
                </div>

                {{-- Amount --}}
                <div>
                    <label for="edit_debt_amount" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Amount (৳)</label>
                    <input id="edit_debt_amount" name="amount" type="number" step="0.01" min="0.01" class="w-full text-sm font-bold bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" x-model="editingTransaction.amount" required />
                </div>

                {{-- Type (Borrow, Lend, Repay, Collect) --}}
                <div>
                    <label for="edit_debt_type" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Action Type</label>
                    <select id="edit_debt_type" name="transaction_type_id" x-model="editingTransaction.transaction_type_id" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" required>
                        @foreach($transactionTypes as $type)
                            <option value="{{ $type->id }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Contact (Required) --}}
                <div>
                    <label for="edit_debt_contact" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Contact</label>
                    <select id="edit_debt_contact" name="contact_id" x-model="editingTransaction.contact_id" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" required>
                        @foreach($contacts as $contact)
                            <option value="{{ $contact->id }}">{{ $contact->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Account (Required) --}}
                <div class="sm:col-span-2">
                    <label for="edit_debt_account" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Account</label>
                    <select id="edit_debt_account" name="account_id" x-model="editingTransaction.account_id" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" required>
                        @foreach($accounts as $account)
                            <option value="{{ $account->id }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Notes --}}
                <div class="sm:col-span-2">
                    <label for="edit_debt_notes" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Notes</label>
                    <input id="edit_debt_notes" name="notes" type="text" class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100" x-model="editingTransaction.notes" />
                </div>

                {{-- Attachment Management --}}
                <div class="sm:col-span-2 space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400">
                        Voucher / Receipt Attachment
                    </label>

                    {{-- Existing Attachment Info --}}
                    <div x-show="editingTransaction.attachment" x-cloak class="flex items-center justify-between p-2.5 bg-gray-50 dark:bg-gray-900/60 rounded-xl border border-gray-200 dark:border-gray-700 text-xs">
                        <div class="flex items-center gap-2 text-gray-700 dark:text-gray-300">
                            <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path>
                            </svg>
                            <span class="font-medium">Current file attached</span>
                            <a :href="editingTransaction.attachment_url || ('{{ url('/debt-loans') }}/' + editingTransaction.id + '/attachment')" target="_blank" class="text-amber-600 dark:text-amber-400 hover:underline font-semibold ml-1">
                                [View / Download]
                            </a>
                        </div>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer text-red-600 dark:text-red-400 hover:text-red-700">
                            <input type="checkbox" name="remove_attachment" value="1" x-model="editingTransaction.remove_attachment" class="rounded border-gray-300 dark:border-gray-600 text-red-600 focus:ring-red-500 text-xs">
                            <span class="text-xs font-medium">Remove file</span>
                        </label>
                    </div>

                    {{-- Upload Replacement Attachment --}}
                    <div>
                        <input
                            id="edit_debt_attachment"
                            name="attachment"
                            type="file"
                            accept=".png,.jpg,.jpeg,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt"
                            class="w-full text-xs text-gray-500 dark:text-gray-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-amber-50 file:text-amber-700 dark:file:bg-amber-950/60 dark:file:text-amber-300 hover:file:bg-amber-100 cursor-pointer border border-gray-300 dark:border-gray-700 rounded-xl bg-white dark:bg-gray-900 py-1 px-2 focus:outline-none focus:ring-1 focus:ring-amber-500" />
                        <span class="text-[10px] text-gray-400 mt-0.5 block">Upload a file to replace or add attachment (Max 10MB)</span>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-3">
                <button type="button" x-on:click="$dispatch('close')" class="px-4 py-2 text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 transition">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2 text-xs font-bold uppercase tracking-wider text-white bg-amber-600 hover:bg-amber-700 rounded-xl shadow-sm transition">
                    Update Entry
                </button>
            </div>
        </form>
    </div>
</x-modal>
