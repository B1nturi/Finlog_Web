{{-- ==================== CREATE DEBT / LOAN MODAL ==================== --}}
<x-modal name="create-debt-loan-modal" :show="$errors->any() && !session('import_modal')" maxWidth="4xl" focusable>
    <div class="p-6">
        {{-- Modal Title & Mode Switcher Tabs --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-gray-200 dark:border-gray-700 gap-3">
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100 tracking-tight">
                    {{ __('Record Debt / Loan') }}
                </h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Record borrowing, lending, repaying, or collecting with a contact.
                </p>
            </div>

            {{-- Segmented Mode Tabs --}}
            <div class="inline-flex p-1 bg-gray-100 dark:bg-gray-800 rounded-xl">
                <button
                    type="button"
                    @click="createTab = 'single'"
                    :class="createTab === 'single' ? 'bg-white dark:bg-gray-700 text-amber-600 dark:text-amber-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900'"
                    class="px-4 py-1.5 text-xs font-semibold rounded-lg transition">
                    Single Entry
                </button>
                <button
                    type="button"
                    @click="createTab = 'bulk'"
                    :class="createTab === 'bulk' ? 'bg-white dark:bg-gray-700 text-amber-600 dark:text-amber-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900'"
                    class="px-4 py-1.5 text-xs font-semibold rounded-lg transition flex items-center gap-1.5">
                    <span>Batch Mode</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-amber-100 dark:bg-amber-900 text-amber-700 dark:text-amber-300" x-text="bulkRows.length"></span>
                </button>
            </div>
        </div>

        {{-- ================= TAB 1: QUICK SINGLE ENTRY ================= --}}
        <div x-show="createTab === 'single'" class="mt-5">
            <form method="POST" action="{{ route('debt-loans.store') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf

                {{-- Type Selector Pills (Borrow, Lend, Repay, Collect) --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-2">Debt / Loan Action</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach($transactionTypes as $type)
                            <button
                                type="button"
                                @click="singleTx.transaction_type_id = '{{ $type->id }}'"
                                :class="singleTx.transaction_type_id == '{{ $type->id }}' ? 'bg-amber-600 text-white shadow-md ring-2 ring-amber-500' : 'bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-100'"
                                class="py-2.5 px-3 rounded-xl text-xs font-semibold text-center transition">
                                {{ $type->name }}
                            </button>
                        @endforeach
                    </div>
                    <input type="hidden" name="transaction_type_id" x-model="singleTx.transaction_type_id" />
                </div>

                {{-- Amount & Date (Hero Row) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-gray-50 dark:bg-gray-900/60 p-4 rounded-2xl border border-gray-100 dark:border-gray-700/60">
                    <div>
                        <label for="single_debt_amount" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Amount (৳)</label>
                        <div class="relative rounded-xl shadow-sm">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-500 font-bold text-base">৳</div>
                            <input
                                id="single_debt_amount"
                                name="amount"
                                type="number"
                                step="0.01"
                                min="0.01"
                                x-model="singleTx.amount"
                                placeholder="0.00"
                                class="w-full pl-9 pr-4 py-2.5 text-xl font-bold bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-gray-900 dark:text-gray-100"
                                required
                                autofocus />
                        </div>
                    </div>

                    <div>
                        <label for="single_debt_date" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Date</label>
                        <input
                            id="single_debt_date"
                            name="transaction_date"
                            type="date"
                            x-model="singleTx.transaction_date"
                            class="w-full py-3 px-3 text-sm bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-gray-900 dark:text-gray-100"
                            required />
                    </div>
                </div>

                {{-- Secondary Row: Contact & Account --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Contact Selector (Required) --}}
                    <div>
                        <label for="single_debt_contact" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            Contact (Person / Entity) <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="single_debt_contact"
                            name="contact_id"
                            x-model="singleTx.contact_id"
                            class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2.5 px-3 text-gray-900 dark:text-gray-100 focus:ring-amber-500 focus:border-amber-500"
                            required>
                            <option value="" disabled>Select Contact...</option>
                            @foreach($contacts as $cnt)
                                <option value="{{ $cnt->id }}">{{ $cnt->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Account Selector (Required) --}}
                    <div>
                        <label for="single_debt_account" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            Account (Funds Source / Destination) <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="single_debt_account"
                            name="account_id"
                            x-model="singleTx.account_id"
                            class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2.5 px-3 text-gray-900 dark:text-gray-100 focus:ring-amber-500 focus:border-amber-500"
                            required>
                            <option value="" disabled>Select Account...</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }} (৳{{ number_format($acc->balance, 2) }})</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Notes --}}
                    <div class="sm:col-span-2">
                        <label for="single_debt_notes" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            Notes / Terms (Optional)
                        </label>
                        <input
                            id="single_debt_notes"
                            name="notes"
                            type="text"
                            x-model="singleTx.notes"
                            placeholder="e.g., Short-term personal loan, Expected repayment by end of month"
                            class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100 focus:ring-amber-500 focus:border-amber-500" />
                    </div>

                    {{-- Attachment / Receipt --}}
                    <div class="sm:col-span-2">
                        <label for="single_debt_attachment" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            Voucher / Agreement / Receipt (Optional)
                        </label>
                        <input
                            id="single_debt_attachment"
                            name="attachment"
                            type="file"
                            accept=".png,.jpg,.jpeg,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt"
                            class="w-full text-xs text-gray-500 dark:text-gray-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-amber-50 file:text-amber-700 dark:file:bg-amber-950/60 dark:file:text-amber-300 hover:file:bg-amber-100 cursor-pointer border border-gray-300 dark:border-gray-700 rounded-xl bg-white dark:bg-gray-900 py-1 px-2 focus:outline-none focus:ring-1 focus:ring-amber-500" />
                        <span class="text-[10px] text-gray-400 mt-0.5 block">Images, PDF, Doc (Max 10MB)</span>
                    </div>
                </div>

                {{-- Footer Actions --}}
                <div class="pt-4 border-t border-gray-200 dark:border-gray-700 flex items-center justify-end gap-3">
                    <button type="button" x-on:click="$dispatch('close')" class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white bg-amber-600 hover:bg-amber-700 rounded-xl shadow-sm transition">
                        Save Debt / Loan
                    </button>
                </div>
            </form>
        </div>

        {{-- ================= TAB 2: SPEED BULK / BATCH MODE ================= --}}
        <div x-show="createTab === 'bulk'" class="mt-5">
            <form method="POST" action="{{ route('debt-loans.store') }}" enctype="multipart/form-data">
                @csrf

                {{-- Batch Running Total Banner --}}
                <div class="flex items-center justify-between bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/80 px-4 py-3 rounded-xl mb-4">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold text-amber-900 dark:text-amber-300">Batch Total:</span>
                        <span class="text-lg font-black text-amber-600 dark:text-amber-400">
                            ৳<span x-text="bulkTotal.toFixed(2)"></span>
                        </span>
                    </div>
                    <div class="text-xs text-amber-700 dark:text-amber-300 font-medium">
                        <span x-text="bulkRows.length"></span> row(s) ready to insert
                    </div>
                </div>

                {{-- Scrollable Rows Container --}}
                <div class="space-y-3 max-h-[55vh] overflow-y-auto pr-1">
                    <template x-for="(row, index) in bulkRows" :key="row.id">
                        <div class="bg-gray-50 dark:bg-gray-900/60 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700/80 relative transition">

                            {{-- Delete Row Button --}}
                            <button
                                type="button"
                                @click="removeBulkRow(row.id)"
                                x-show="bulkRows.length > 1"
                                class="absolute top-3 right-3 text-gray-400 hover:text-red-500 focus:outline-none transition"
                                title="Remove Row">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3 pt-1">

                                {{-- Date --}}
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-500 uppercase">Date</label>
                                    <input type="date" :name="'transactions[' + index + '][transaction_date]'" x-model="row.date" class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" required />
                                </div>

                                {{-- Type --}}
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-500 uppercase">Action</label>
                                    <select :name="'transactions[' + index + '][transaction_type_id]'" x-model="row.type" class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" required>
                                        @foreach($transactionTypes as $t)
                                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Contact --}}
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-500 uppercase">Contact</label>
                                    <select :name="'transactions[' + index + '][contact_id]'" x-model="row.contact" class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" required>
                                        @foreach($contacts as $cnt)
                                            <option value="{{ $cnt->id }}">{{ $cnt->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Account --}}
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-500 uppercase">Account</label>
                                    <select :name="'transactions[' + index + '][account_id]'" x-model="row.account" class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" required>
                                        @foreach($accounts as $acc)
                                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Amount --}}
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-500 uppercase">Amount (৳)</label>
                                    <input type="number" step="0.01" min="0.01" :name="'transactions[' + index + '][amount]'" x-model="row.amount" placeholder="0.00" class="mt-1 w-full text-xs font-bold py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" required />
                                </div>

                                {{-- Notes --}}
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-500 uppercase">Memo</label>
                                    <input type="text" :name="'transactions[' + index + '][notes]'" x-model="row.notes" placeholder="Notes..." class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" />
                                </div>

                                {{-- Receipt Attachment --}}
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-500 uppercase">Receipt</label>
                                    <input type="file" :name="'transactions[' + index + '][attachment]'" accept=".png,.jpg,.jpeg,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt" class="mt-1 w-full text-[10px] text-gray-500 file:mr-1 file:py-1 file:px-1.5 file:rounded file:border-0 file:text-[10px] file:bg-amber-50 file:text-amber-700 dark:file:bg-amber-950/60 dark:file:text-amber-300 py-0.5 px-1 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg cursor-pointer" />
                                </div>

                            </div>
                        </div>
                    </template>
                </div>

                {{-- Add Row & Action Buttons --}}
                <div class="mt-4 pt-3 border-t border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <button type="button" @click="addBulkRow()" class="inline-flex items-center gap-1 text-xs font-bold text-amber-600 dark:text-amber-400 hover:text-amber-800 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <span>Add Another Entry</span>
                    </button>

                    <div class="flex items-center gap-2">
                        <button type="button" x-on:click="$dispatch('close')" class="px-4 py-2 text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 transition">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2 text-xs font-bold uppercase tracking-wider text-white bg-amber-600 hover:bg-amber-700 rounded-xl shadow-sm transition">
                            Save All Records
                        </button>
                    </div>
                </div>

            </form>
        </div>

    </div>
</x-modal>
