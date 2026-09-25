<x-modal name="import-transactions-modal" maxWidth="2xl" focusable>
    <div class="p-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100">Import transactions from Excel</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Use names from your accounts, categories, contacts, and transaction types.</p>
            </div>
            <a href="{{ route('transactions.template') }}" class="shrink-0 text-xs font-semibold text-indigo-600 hover:text-indigo-800 dark:text-indigo-400">Download template</a>
        </div>

        <div class="mt-5 rounded-xl border border-indigo-200 bg-indigo-50 dark:border-indigo-800 dark:bg-indigo-950/30 p-4 text-sm text-indigo-900 dark:text-indigo-200">
            <p class="font-semibold">Use names, not IDs</p>
            <p class="mt-1 text-xs leading-5">Enter the visible name, such as <strong>Expense</strong> or <strong>Cash</strong>. Do not enter database numbers like 1 or 2. Names are matched without considering capitalization.</p>
            <p class="mt-2 text-xs leading-5">Required columns: <strong>transaction_type</strong>, <strong>account</strong>, <strong>amount</strong>, and <strong>transaction_date</strong>. Leave <strong>to_account</strong>, <strong>category</strong>, or <strong>contact</strong> blank when they do not apply.</p>
        </div>

        <div class="mt-4 overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
            <table class="min-w-full text-xs">
                <thead class="bg-gray-50 dark:bg-gray-900/60 text-left text-gray-600 dark:text-gray-300">
                    <tr>
                        <th class="px-3 py-2 font-semibold">Column</th>
                        <th class="px-3 py-2 font-semibold">What to enter</th>
                        <th class="px-3 py-2 font-semibold">Valid values</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700 text-gray-700 dark:text-gray-300">
                    <tr><td class="px-3 py-2 font-medium">transaction_type</td><td class="px-3 py-2">Transaction kind</td><td class="px-3 py-2">{{ $transactionTypes->pluck('name')->join(', ') }}</td></tr>
                    <tr><td class="px-3 py-2 font-medium">account</td><td class="px-3 py-2">Source or main account</td><td class="px-3 py-2">{{ $accounts->pluck('name')->join(', ') ?: 'No accounts available' }}</td></tr>
                    <tr><td class="px-3 py-2 font-medium">to_account</td><td class="px-3 py-2">Destination account for transfers</td><td class="px-3 py-2">Same account names as above</td></tr>
                    <tr><td class="px-3 py-2 font-medium">category</td><td class="px-3 py-2">Income or expense category</td><td class="px-3 py-2">{{ $categories->flatMap(fn ($category) => $category->children->isNotEmpty() ? $category->children : collect([$category]))->pluck('name')->join(', ') ?: 'No categories available' }}</td></tr>
                    <tr><td class="px-3 py-2 font-medium">contact</td><td class="px-3 py-2">Person for borrow, lend, repay, or collect</td><td class="px-3 py-2">{{ $contacts->pluck('name')->join(', ') ?: 'No contacts available' }}</td></tr>
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('transactions.import') }}" enctype="multipart/form-data" class="mt-5 space-y-5">
            @csrf
            <div>
                <label for="transaction_import_file" class="block text-xs font-bold uppercase tracking-wider text-gray-600 dark:text-gray-400 mb-2">Excel file (.xlsx)</label>
                <input id="transaction_import_file" name="file" type="file" accept=".xlsx" required class="w-full text-sm text-gray-600 dark:text-gray-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-950/60 dark:file:text-indigo-300 border border-gray-300 dark:border-gray-700 rounded-xl bg-white dark:bg-gray-900 py-2 px-2" />
            </div>
            <div class="pt-4 border-t border-gray-200 dark:border-gray-700 flex items-center justify-end gap-3">
                <button type="button" x-on:click="$dispatch('close')" class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-50 transition">Cancel</button>
                <button type="submit" class="px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-sm transition">Import transactions</button>
            </div>
        </form>
    </div>
</x-modal>