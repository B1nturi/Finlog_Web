{{-- ==================== CREATE TRANSACTIONS MODAL (DUAL MODE) ==================== --}}
<x-modal name="create-transaction-modal" :show="$errors->any() && !session('import_modal')" maxWidth="4xl" focusable>
    <div class="p-6">
        {{-- Modal Title & Mode Switcher Tabs --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between pb-4 border-b border-gray-200 dark:border-gray-700 gap-3">
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100 tracking-tight">
                    {{ __('Add Transaction') }}
                </h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Record a single entry or bulk batch multiple receipts.
                </p>
            </div>

            {{-- Segmented Mode Tabs --}}
            <div class="inline-flex p-1 bg-gray-100 dark:bg-gray-800 rounded-xl">
                <button
                    type="button"
                    @click="createTab = 'single'"
                    :class="createTab === 'single' ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900'"
                    class="px-4 py-1.5 text-xs font-semibold rounded-lg transition">
                    Single Entry
                </button>
                <button
                    type="button"
                    @click="createTab = 'bulk'"
                    :class="createTab === 'bulk' ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-400 shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900'"
                    class="px-4 py-1.5 text-xs font-semibold rounded-lg transition flex items-center gap-1.5">
                    <span>Batch / Bulk Mode</span>
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] bg-indigo-100 dark:bg-indigo-900 text-indigo-700 dark:text-indigo-300" x-text="bulkRows.length"></span>
                </button>
            </div>
        </div>

        {{-- ================= TAB 1: QUICK SINGLE TRANSACTION ================= --}}
        <div x-show="createTab === 'single'" class="mt-5">
            <form method="POST" action="{{ route('transactions.store') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf

                {{-- Type Selector Pills --}}
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-2">Transaction Type</label>
                    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-7 gap-2">
                        @foreach($transactionTypes as $type)
                            <button
                                type="button"
                                @click="singleTx.transaction_type_id = '{{ $type->id }}'; syncFields(singleTx, 'transaction_type_id', 'to_account_id', 'category_id', 'contact_id')"
                                :class="singleTx.transaction_type_id == '{{ $type->id }}' ? 'bg-indigo-600 text-white shadow-md ring-2 ring-indigo-500' : 'bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-100'"
                                class="py-2 px-2 rounded-xl text-xs font-semibold text-center transition">
                                {{ $type->name }}
                            </button>
                        @endforeach
                    </div>
                    <input type="hidden" name="transaction_type_id" x-model="singleTx.transaction_type_id" />
                </div>

                {{-- Amount & Date (Hero Row) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-gray-50 dark:bg-gray-900/60 p-4 rounded-2xl border border-gray-100 dark:border-gray-700/60">
                    <div>
                        <label for="single_amount" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Amount (৳)</label>
                        <div class="relative rounded-xl shadow-sm">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-500 font-bold text-base">৳</div>
                            <input
                                id="single_amount"
                                name="amount"
                                type="number"
                                step="0.01"
                                min="0.01"
                                x-model="singleTx.amount"
                                placeholder="0.00"
                                class="w-full pl-9 pr-4 py-2.5 text-xl font-bold bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-gray-900 dark:text-gray-100"
                                required
                                autofocus />
                        </div>
                    </div>

                    <div>
                        <label for="single_date" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-1">Date</label>
                        <input
                            id="single_date"
                            name="transaction_date"
                            type="date"
                            x-model="singleTx.transaction_date"
                            class="w-full py-3 px-3 text-sm bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-gray-900 dark:text-gray-100"
                            required />
                    </div>
                </div>

                {{-- Secondary Row: Accounts, Categories, Contacts --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- From Account --}}
                    <div>
                        <label for="single_account" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            <span x-text="showToAccount(singleTx.transaction_type_id) ? 'From Account (Source)' : 'Account'"></span>
                        </label>
                        <select
                            id="single_account"
                            name="account_id"
                            x-model="singleTx.account_id"
                            class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2.5 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500"
                            required>
                            <option value="" disabled>Select Account...</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }} (৳{{ number_format($acc->balance, 2) }})</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- To Account (Only for Transfer) --}}
                    <div x-show="showToAccount(singleTx.transaction_type_id)" x-cloak>
                        <label for="single_to_account" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            To Account (Destination)
                        </label>
                        <select
                            id="single_to_account"
                            name="to_account_id"
                            x-model="singleTx.to_account_id"
                            :required="showToAccount(singleTx.transaction_type_id)"
                            class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2.5 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">Select Destination Account...</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" x-show="singleTx.account_id != '{{ $acc->id }}'">
                                    {{ $acc->name }} (৳{{ number_format($acc->balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Category (for Expense) --}}
                    <div x-show="categoryType(singleTx.transaction_type_id) === 'Expense'" x-cloak>
                        <label for="single_category_expense" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Category</label>
                        <select
                            id="single_category_expense"
                            x-model="singleTx.category_id"
                            :name="categoryType(singleTx.transaction_type_id) === 'Expense' ? 'category_id' : ''"
                            :disabled="categoryType(singleTx.transaction_type_id) !== 'Expense'"
                            class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2.5 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">Select Category...</option>
                            @foreach($categories->where('type', 'Expense') as $cat)
                                @if($cat->children->where('type', 'Expense')->isNotEmpty())
                                    <optgroup label="{{ $cat->name }}">
                                        @foreach($cat->children->where('type', 'Expense') as $child)
                                            <option value="{{ $child->id }}">{{ $child->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @else
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    {{-- Category (for Income) --}}
                    <div x-show="categoryType(singleTx.transaction_type_id) === 'Income'" x-cloak>
                        <label for="single_category_income" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Category</label>
                        <select
                            id="single_category_income"
                            x-model="singleTx.category_id"
                            :name="categoryType(singleTx.transaction_type_id) === 'Income' ? 'category_id' : ''"
                            :disabled="categoryType(singleTx.transaction_type_id) !== 'Income'"
                            class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2.5 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">Select Category...</option>
                            @foreach($categories->where('type', 'Income') as $cat)
                                @if($cat->children->where('type', 'Income')->isNotEmpty())
                                    <optgroup label="{{ $cat->name }}">
                                        @foreach($cat->children->where('type', 'Income') as $child)
                                            <option value="{{ $child->id }}">{{ $child->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @else
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    {{-- Contact (Borrow, Lend, Repay, Collect) --}}
                    <div x-show="showContact(singleTx.transaction_type_id)" x-cloak>
                        <label for="single_contact" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Contact</label>
                        <select
                            id="single_contact"
                            name="contact_id"
                            x-model="singleTx.contact_id"
                            class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2.5 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">Select Contact...</option>
                            @foreach($contacts as $contact)
                                <option value="{{ $contact->id }}">{{ $contact->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Notes --}}
                    <div>
                        <label for="single_notes" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            Notes / Description (Optional)
                        </label>
                        <input
                            id="single_notes"
                            name="notes"
                            type="text"
                            x-model="singleTx.notes"
                            placeholder="e.g., Grocery shopping at Agora, Client retainer fee"
                            class="w-full text-sm bg-white dark:bg-gray-900 border-gray-300 dark:border-gray-700 rounded-xl py-2 px-3 text-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500" />
                    </div>

                    {{-- Attachment / Receipt --}}
                    <div>
                        <label for="single_attachment" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            Receipt / File Attachment (Optional)
                        </label>
                        <input
                            id="single_attachment"
                            name="attachment"
                            type="file"
                            accept=".png,.jpg,.jpeg,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt"
                            class="w-full text-xs text-gray-500 dark:text-gray-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-950/60 dark:file:text-indigo-300 hover:file:bg-indigo-100 dark:hover:file:bg-indigo-900 cursor-pointer border border-gray-300 dark:border-gray-700 rounded-xl bg-white dark:bg-gray-900 py-1 px-2 focus:outline-none focus:ring-1 focus:ring-indigo-500" />
                        <span class="text-[10px] text-gray-400 mt-0.5 block">Images, PDF, Doc (Max 10MB)</span>
                    </div>
                </div>

                {{-- Footer Actions --}}
                <div class="pt-4 border-t border-gray-200 dark:border-gray-700 flex items-center justify-end gap-3">
                    <button type="button" x-on:click="$dispatch('close')" class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 transition">
                        Cancel
                    </button>
                    <button type="submit" class="px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-sm transition">
                        Save Transaction
                    </button>
                </div>
            </form>
        </div>

        {{-- ================= TAB 2: SPEED BULK / BATCH MODE ================= --}}
        <div x-show="createTab === 'bulk'" class="mt-5">
            <form method="POST" action="{{ route('transactions.store') }}" enctype="multipart/form-data">
                @csrf

                {{-- Batch Running Total Banner --}}
                <div class="flex items-center justify-between bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/80 px-4 py-3 rounded-xl mb-4">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold text-indigo-900 dark:text-indigo-300">Batch Total:</span>
                        <span class="text-lg font-black text-indigo-600 dark:text-indigo-400">
                            ৳<span x-text="bulkTotal.toFixed(2)"></span>
                        </span>
                    </div>
                    <div class="text-xs text-indigo-700 dark:text-indigo-300 font-medium">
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
                                    <label class="block text-[11px] font-bold text-gray-500 uppercase">Type</label>
                                    <select :name="'transactions[' + index + '][transaction_type_id]'" x-model="row.type" @change="syncFields(row, 'type', 'to_account', 'category', 'contact')" class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" required>
                                        @foreach($transactionTypes as $t)
                                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- From Account --}}
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-500 uppercase">Account</label>
                                    <select :name="'transactions[' + index + '][account_id]'" x-model="row.account" class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" required>
                                        @foreach($accounts as $acc)
                                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Dynamic: Category / Contact / ToAccount --}}
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-500 uppercase">Detail</label>

                                    {{-- Category Dropdown (Expense) --}}
                                    <template x-if="categoryType(row.type) === 'Expense'">
                                        <select :name="'transactions[' + index + '][category_id]'" x-model="row.category" class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100">
                                            <option value="">Select Category...</option>
                                            @foreach($categories->where('type', 'Expense') as $cat)
                                                @if($cat->children->where('type', 'Expense')->isNotEmpty())
                                                    <optgroup label="{{ $cat->name }}">
                                                        @foreach($cat->children->where('type', 'Expense') as $c)
                                                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                                                        @endforeach
                                                    </optgroup>
                                                @else
                                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </template>

                                    {{-- Category Dropdown (Income) --}}
                                    <template x-if="categoryType(row.type) === 'Income'">
                                        <select :name="'transactions[' + index + '][category_id]'" x-model="row.category" class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100">
                                            <option value="">Select Category...</option>
                                            @foreach($categories->where('type', 'Income') as $cat)
                                                @if($cat->children->where('type', 'Income')->isNotEmpty())
                                                    <optgroup label="{{ $cat->name }}">
                                                        @foreach($cat->children->where('type', 'Income') as $c)
                                                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                                                        @endforeach
                                                    </optgroup>
                                                @else
                                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </template>

                                    {{-- To Account Dropdown --}}
                                    <template x-if="showToAccount(row.type)">
                                        <select :name="'transactions[' + index + '][to_account_id]'" x-model="row.to_account" class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" required>
                                            <option value="">To Account...</option>
                                            @foreach($accounts as $acc)
                                                <option value="{{ $acc->id }}" x-show="row.account != '{{ $acc->id }}'">{{ $acc->name }}</option>
                                            @endforeach
                                        </select>
                                    </template>

                                    {{-- Contact Dropdown --}}
                                    <template x-if="showContact(row.type)">
                                        <select :name="'transactions[' + index + '][contact_id]'" x-model="row.contact" class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100">
                                            <option value="">Contact...</option>
                                            @foreach($contacts as $cnt)
                                                <option value="{{ $cnt->id }}">{{ $cnt->name }}</option>
                                            @endforeach
                                        </select>
                                    </template>
                                </div>

                                {{-- Amount --}}
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-500 uppercase">Amount (৳)</label>
                                    <input type="number" step="0.01" min="0.01" :name="'transactions[' + index + '][amount]'" x-model="row.amount" placeholder="0.00" class="mt-1 w-full text-xs font-bold py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" required />
                                </div>

                                {{-- Notes --}}
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-500 uppercase">Notes</label>
                                    <input type="text" :name="'transactions[' + index + '][notes]'" x-model="row.notes" placeholder="Memo..." class="mt-1 w-full text-xs py-1.5 px-2 bg-white dark:bg-gray-800 border-gray-300 dark:border-gray-700 rounded-lg text-gray-900 dark:text-gray-100" />
                                </div>

                                {{-- Receipt Attachment --}}
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-500 uppercase">Receipt</label>
                                    <input type="file" :name="'transactions[' + index + '][attachment]'" accept=".png,.jpg,.jpeg,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt" class="mt-1 w-full text-[10px] text-gray-500 file:mr-1 file:py-1 file:px-1.5 file:rounded file:border-0 file:text-[10px] file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-950/60 dark:file:text-indigo-300 py-0.5 px-1 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 rounded-lg cursor-pointer" />
                                </div>

                            </div>
                        </div>
                    </template>
                </div>

                {{-- Add Row & Action Buttons --}}
                <div class="mt-4 pt-3 border-t border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <button type="button" @click="addBulkRow()" class="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <span>Add Another Row</span>
                    </button>

                    <div class="flex items-center gap-2">
                        <button type="button" x-on:click="$dispatch('close')" class="px-4 py-2 text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 transition">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2 text-xs font-bold uppercase tracking-wider text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-sm transition">
                            Save All Transactions
                        </button>
                    </div>
                </div>

            </form>
        </div>

    </div>
</x-modal>
