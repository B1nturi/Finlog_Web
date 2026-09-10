@php
    $incomeType = $transactionTypes->where('name', 'Income')->first();
    $expenseType = $transactionTypes->where('name', 'Expense')->first();
@endphp

<form method="POST" action="{{ route('transactions.store') }}" x-data="{ selectedType: '{{ old('transaction_type_id', $expenseType->id) }}' }">
    @csrf
    
    <!-- Type Selector Pills -->
    <div class="flex gap-4 mb-6">
        <label class="flex-1 cursor-pointer">
            <input type="radio" name="transaction_type_id" value="{{ $expenseType->id }}" x-model="selectedType" class="peer sr-only">
            <div class="p-4 text-center rounded-xl border-2 transition-all peer-checked:border-red-500 peer-checked:bg-red-50 dark:peer-checked:bg-red-900/20 peer-checked:text-red-700 dark:peer-checked:text-red-400 border-gray-200 dark:border-gray-700 text-gray-500 hover:bg-gray-50">
                <span class="font-bold block">Expense</span>
                <span class="text-xs font-normal">Money leaving your account</span>
            </div>
        </label>
        
        <label class="flex-1 cursor-pointer">
            <input type="radio" name="transaction_type_id" value="{{ $incomeType->id }}" x-model="selectedType" class="peer sr-only">
            <div class="p-4 text-center rounded-xl border-2 transition-all peer-checked:border-green-500 peer-checked:bg-green-50 dark:peer-checked:bg-green-900/20 peer-checked:text-green-700 dark:peer-checked:text-green-400 border-gray-200 dark:border-gray-700 text-gray-500 hover:bg-gray-50">
                <span class="font-bold block">Income</span>
                <span class="text-xs font-normal">Money entering your account</span>
            </div>
        </label>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
        <div>
            <x-input-label for="amount" value="Amount" />
            <div class="relative mt-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-500">$</div>
                <input type="number" step="0.01" name="amount" id="amount" value="{{ old('amount') }}" required class="block w-full pl-8 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
            </div>
        </div>

        <div>
            <x-input-label for="transaction_date" value="Date" />
            <input type="date" name="transaction_date" id="transaction_date" value="{{ old('transaction_date', now()->format('Y-m-d')) }}" required class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
        </div>

        <div>
            <x-input-label for="account_id" value="Account" />
            <select name="account_id" id="account_id" required class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="" disabled selected>Select an account</option>
                @foreach($accounts as $account)
                    <option value="{{ $account->id }}" {{ old('account_id') == $account->id ? 'selected' : '' }}>{{ $account->account_name }}</option>
                @endforeach
            </select>
        </div>

        <!-- Hierarchical Category Dropdown -->
        <div>
            <x-input-label for="category_id" value="Category" />
            <select name="category_id" id="category_id" required class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="" disabled selected>Select a category</option>
                @foreach($categories as $category)
                    <option 
                        value="{{ $category->id }}" 
                        x-show="selectedType == '{{ $expenseType->id }}' ? '{{ $category->type }}' === 'Expense' : '{{ $category->type }}' === 'Income'"
                        class="font-semibold"
                    >
                        {{ $category->icon ? $category->icon . ' ' : '' }}{{ $category->name }}
                    </option>
                    
                    @foreach($category->children as $child)
                        <option 
                            value="{{ $child->id }}" 
                            x-show="selectedType == '{{ $expenseType->id }}' ? '{{ $child->type }}' === 'Expense' : '{{ $child->type }}' === 'Income'"
                        >
                            &nbsp;&nbsp;&mdash; {{ $child->icon ? $child->icon . ' ' : '' }}{{ $child->name }}
                        </option>
                    @endforeach
                @endforeach
            </select>
        </div>
    </div>

    <div class="mb-6">
        <x-input-label for="notes" value="Notes (Optional)" />
        <textarea name="notes" id="notes" rows="2" class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:ring-indigo-500 focus:border-indigo-500">{{ old('notes') }}</textarea>
    </div>

    <div class="flex justify-end">
        <x-primary-button>Save Transaction</x-primary-button>
    </div>
</form>