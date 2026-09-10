@php
    $debtTypes = $transactionTypes->whereIn('name', ['Borrow', 'Lend', 'Repay', 'Collect']);
@endphp

<form method="POST" action="{{ route('transactions.store') }}">
    @csrf

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <!-- Debt Action -->
        <div>
            <x-input-label for="transaction_type_id" value="Action" />
            <select name="transaction_type_id" id="transaction_type_id" required class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="" disabled selected>Select Action</option>
                @foreach($debtTypes as $type)
                    <option value="{{ $type->id }}" {{ old('transaction_type_id') == $type->id ? 'selected' : '' }}>
                        {{ $type->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Contact (Person) -->
        <div>
            <x-input-label for="contact_id" value="With Who (Contact)" />
            <select name="contact_id" id="contact_id" required class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="" disabled selected>Select a contact</option>
                @foreach($contacts as $contact)
                    <option value="{{ $contact->id }}" {{ old('contact_id') == $contact->id ? 'selected' : '' }}>{{ $contact->name }}</option>
                @endforeach
            </select>
            <p class="text-xs text-gray-400 mt-1">Make sure you created a contact first.</p>
        </div>

        <!-- Which Account is affected -->
        <div>
            <x-input-label for="account_id" value="Your Account" />
            <select name="account_id" id="account_id" required class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                <option value="" disabled selected>Select your account</option>
                @foreach($accounts as $account)
                    <option value="{{ $account->id }}" {{ old('account_id') == $account->id ? 'selected' : '' }}>{{ $account->account_name }}</option>
                @endforeach
            </select>
        </div>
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
    </div>

    <div class="mb-6">
        <x-input-label for="notes" value="Notes / Terms (Optional)" />
        <textarea name="notes" id="notes" rows="2" class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:ring-indigo-500 focus:border-indigo-500">{{ old('notes') }}</textarea>
    </div>

    <div class="flex justify-end">
        <x-primary-button>Record Debt Operation</x-primary-button>
    </div>
</form>