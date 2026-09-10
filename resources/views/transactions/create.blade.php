<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-extrabold text-2xl sm:text-3xl text-gray-900 dark:text-gray-100 leading-tight">
                    Add Transaction
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Select the type of transaction you want to record.</p>
            </div>
            <a href="{{ route('transactions.index') }}" class="text-sm font-medium text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 transition">
                &larr; Back to List
            </a>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto mt-6 space-y-6">
        <!-- Tab Navigation -->
        <div class="bg-white dark:bg-gray-800 p-2 rounded-xl shadow-sm ring-1 ring-gray-200 dark:ring-gray-700 flex gap-2 overflow-x-auto">
            <a href="{{ route('transactions.create', ['tab' => 'income_expense']) }}" 
               class="flex-1 text-center py-2.5 px-4 rounded-lg text-sm font-semibold transition-all {{ $tab === 'income_expense' ? 'bg-indigo-600 text-white shadow-md' : 'text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                Income & Expense
            </a>
            <a href="{{ route('transactions.create', ['tab' => 'transfer']) }}" 
               class="flex-1 text-center py-2.5 px-4 rounded-lg text-sm font-semibold transition-all {{ $tab === 'transfer' ? 'bg-indigo-600 text-white shadow-md' : 'text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                Transfer
            </a>
            <a href="{{ route('transactions.create', ['tab' => 'debt']) }}" 
               class="flex-1 text-center py-2.5 px-4 rounded-lg text-sm font-semibold transition-all {{ $tab === 'debt' ? 'bg-indigo-600 text-white shadow-md' : 'text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                Borrow & Lend
            </a>
        </div>

        <!-- Form Wrapper -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm ring-1 ring-gray-200 dark:ring-gray-700 p-6 sm:p-8">
            @if ($errors->any())
                <div class="mb-6 bg-red-50 text-red-700 p-4 rounded-lg text-sm border border-red-200">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @if($tab === 'income_expense')
                @include('transactions.partials.income_expense')
            @elseif($tab === 'transfer')
                @include('transactions.partials.transfer')
            @elseif($tab === 'debt')
                @include('transactions.partials.debt')
            @endif
        </div>
    </div>
</x-app-layout>