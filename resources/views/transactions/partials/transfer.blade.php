@php
    $transferType = $transactionTypes->where('name', 'Transfer')->first();
@endphp

<form method="POST" action="{{ route('transactions.store') }}">
    @csrf
    <input type="hidden" name="transaction_type_id" value="{{ $transferType->id }}">

    <div class="bg-gray-50 dark:bg-gray-800/50 p-6 rounded-xl border border-gray-200 dark:border-gray-700 mb-6 flex flex-col sm:flex-row items-center gap-4">
        <div class="flex-1 w-full">
            <x-input-label for="account_id" value="From Account" class="text-red-600 dark:text-red-400" />
            <select name="account_id" id="account_id" required class="mt-1 block w-full rounded-lg border-red-300 focus:ring-red-500 focus:border-red-500 dark:bg-gray-900">
                <option value="" disabled selected>Source Account</option>
                @foreach($accounts as $account)
                    <option value="{{ $account->id }}" {{ old('account_id') == $account->id ? 'selected' : '' }}>{{ $account->account_name }}</option>
                @endforeach
            </select>
        </div>
        
        <!-- Arrow Icon -->
        <div class="hidden sm:block mt-6 text-gray-400">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
        </div>

        <div class="flex-1 w-full">
            <x-input-label for="to_account_id" value="To Account" class="text-green-600 dark:text-green-400" />
            <select name="to_account_id" id="to_account_id" required class="mt-1 block w-full rounded-lg border-green-300 focus:ring-green-500 focus:border-green-500 dark:bg-gray-900">
                <option value="" disabled selected>Destination Account</option>
                @foreach($accounts as $account)
                    <option value="{{ $account->id }}" {{ old('to_account_id') == $account->id ? 'selected' : '' }}>{{ $account->account_name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
        <div>
            <x-input-label for="amount" value="Transfer Amount" />
            <div class="relative mt-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-500">$</div>
                <input type="number" step="0.01" name="amount" id="amount" value="{{ old('amount') }}" required class="block w-full pl-8 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
            </div>
        </div>

        <div>
            <x-input-label for="transaction_date" value="Date" />
            <input type="date" name="transaction_date" id="transaction_date" value="{{ old('transaction_date', now()->format('Y-m-d')) }}" required class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
        </div>
    </div>

    <div class="mb-6">
        <x-input-label for="notes" value="Transfer Notes (Optional)" />
        <textarea name="notes" id="notes" rows="2" class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:ring-indigo-500 focus:border-indigo-500">{{ old('notes') }}</textarea>
    </div>

    <div class="flex justify-end">
        <x-primary-button>Execute Transfer</x-primary-button>
    </div>
</form>