<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider mb-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                    <span>Data Management</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-gray-100 tracking-tight">
                    Import & Export Hub
                </h1>
                <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1 max-w-2xl">
                    Unified import and export for all transactions (Income, Expense, Transfer) and debt & loan records (Borrow, Lend, Repay, Collect).
                </p>
            </div>

            {{-- Quick Summary Stats --}}
            <div class="flex flex-wrap items-center gap-2 sm:gap-2.5">
                <div class="px-3 py-1.5 rounded-xl bg-white dark:bg-gray-800/90 border border-gray-200 dark:border-gray-700/80 shadow-xs flex items-center gap-2 text-xs">
                    <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                    <span class="text-gray-500 dark:text-gray-400">Total Records:</span>
                    <span class="font-bold text-gray-900 dark:text-gray-100">{{ number_format($stats['total_count']) }}</span>
                </div>
                <div class="px-3 py-1.5 rounded-xl bg-white dark:bg-gray-800/90 border border-gray-200 dark:border-gray-700/80 shadow-xs flex items-center gap-2 text-xs">
                    <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                    <span class="text-gray-500 dark:text-gray-400">Transactions:</span>
                    <span class="font-bold text-gray-900 dark:text-gray-100">{{ number_format($stats['transactions_count']) }}</span>
                </div>
                <div class="px-3 py-1.5 rounded-xl bg-white dark:bg-gray-800/90 border border-gray-200 dark:border-gray-700/80 shadow-xs flex items-center gap-2 text-xs">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    <span class="text-gray-500 dark:text-gray-400">Debt & Loans:</span>
                    <span class="font-bold text-gray-900 dark:text-gray-100">{{ number_format($stats['debt_loans_count']) }}</span>
                </div>
                <div class="px-3 py-1.5 rounded-xl bg-white dark:bg-gray-800/90 border border-gray-200 dark:border-gray-700/80 shadow-xs flex items-center gap-2 text-xs">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span class="text-gray-500 dark:text-gray-400">Accounts:</span>
                    <span class="font-bold text-gray-900 dark:text-gray-100">{{ number_format($stats['accounts_count']) }}</span>
                </div>
                <div class="px-3 py-1.5 rounded-xl bg-white dark:bg-gray-800/90 border border-gray-200 dark:border-gray-700/80 shadow-xs flex items-center gap-2 text-xs">
                    <span class="w-2 h-2 rounded-full bg-purple-500"></span>
                    <span class="text-gray-500 dark:text-gray-400">Contacts:</span>
                    <span class="font-bold text-gray-900 dark:text-gray-100">{{ number_format($stats['contacts_count']) }}</span>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6" x-data="{
        copyFeedback: null,
        copyText(text) {
            navigator.clipboard.writeText(text);
            this.copyFeedback = text;
            setTimeout(() => {
                if (this.copyFeedback === text) this.copyFeedback = null;
            }, 1800);
        }
    }">

        {{-- Status Notification --}}
        @if (session('status'))
            <div
                x-data="{ show: true }"
                x-show="show"
                x-init="setTimeout(() => show = false, 5000)"
                class="flex items-center gap-3 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 px-4 py-3 rounded-2xl shadow-xs transition-all duration-500" role="alert">
                <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                </svg>
                <span class="text-sm font-semibold">{{ session('status') }}</span>
            </div>
        @endif

        {{-- Validation Errors Notification --}}
        @if ($errors->any())
            <div class="bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 px-4 py-3.5 rounded-2xl shadow-xs">
                <div class="flex items-center gap-2 font-bold text-sm mb-1.5">
                    <svg class="w-4 h-4 text-rose-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                    </svg>
                    <span>Import Validation Errors</span>
                </div>
                <ul class="list-disc list-inside text-xs space-y-1 ml-2 font-medium">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Unified Workspace: Import (Left) & Export (Right) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            @include('import-export.partials.import-card')
            @include('import-export.partials.export-card')
        </div>

        {{-- Unified Reference Guide & Data Dictionary (Bottom) --}}
        @include('import-export.partials.unified-guide')

    </div>
</x-app-layout>