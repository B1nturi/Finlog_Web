<x-app-layout>
    <!-- Alpine Data Context for Editing -->
    <div x-data="{
        editingAccount: { id: null, name: '', exclude_from_total: false },
        openEditModal(account) {
            this.editingAccount.id = account.id;
            this.editingAccount.name = account.name;
            this.editingAccount.exclude_from_total = Boolean(account.exclude_from_total);
            $dispatch('open-modal', 'edit-account-modal');
        }
    }">
        <x-slot name="header">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                        {{ __('Accounts & Wallets') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Manage your bank accounts, mobile wallets, and cash reserves.
                    </p>
                </div>
                <!-- Trigger Create Modal -->
                <button 
                    type="button"
                    x-on:click.prevent="$dispatch('open-modal', 'create-account-modal')"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 active:from-indigo-800 text-white rounded-xl text-xs sm:text-sm font-semibold shadow-md shadow-indigo-600/20 hover:shadow-lg transition-all duration-150">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                    <span>Add New Account</span>
                </button>
            </div>
        </x-slot>

        <div class="space-y-6">
            <!-- Status Message -->
            @if (session('status'))
                <div 
                    x-data="{ show: true }"
                    x-show="show"
                    x-init="setTimeout(() => show = false, 4000)"
                    class="flex items-center gap-3 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 px-4 py-3 rounded-xl shadow-sm transition-all duration-500" role="alert">
                    <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    </svg>
                    <span class="text-sm font-medium">{{ session('status') }}</span>
                </div>
            @endif

            <!-- Summary KPI Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 sm:gap-5">
                <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Net Balance</span>
                    <p class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white mt-1">
                        ৳{{ number_format($accounts->where('exclude_from_total', false)->sum('balance'), 2) }}
                    </p>
                    <p class="text-xs text-indigo-600 dark:text-indigo-400 font-medium mt-0.5">Active in total calculation</p>
                </div>
                <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Accounts</span>
                    <p class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white mt-1">
                        {{ $accounts->total() }}
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 font-medium mt-0.5">Created across your profile</p>
                </div>
                <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Excluded Accounts</span>
                    <p class="text-xl sm:text-2xl font-black text-amber-600 dark:text-amber-400 mt-1">
                        {{ $accounts->where('exclude_from_total', true)->count() }}
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 font-medium mt-0.5">Reserved / isolated funds</p>
                </div>
            </div>

            <!-- Accounts Listing (Desktop Table + Mobile Cards) -->
            <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl shadow-sm overflow-hidden">
                
                {{-- Desktop Table View --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700/60">
                        <thead class="bg-gray-50/70 dark:bg-gray-900/30">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Account Name
                                </th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Balance
                                </th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Total Balance Status
                                </th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 bg-white dark:bg-gray-800">
                            @forelse ($accounts as $account)
                                <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-700/20 transition duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                                <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                                </svg>
                                            </div>
                                            <span class="text-sm font-bold text-gray-900 dark:text-white">
                                                {{ $account->name }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-base font-black text-gray-900 dark:text-white">
                                            ৳{{ number_format($account->balance, 2) }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if($account->exclude_from_total)
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                                Excluded from Total
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                Included in Total
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex items-center justify-end gap-2">
                                            <button 
                                                type="button"
                                                @click="openEditModal({{ json_encode($account) }})"
                                                class="px-3 py-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 rounded-lg transition">
                                                Edit
                                            </button>
                                            
                                            <form action="{{ route('accounts.destroy', $account->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this account?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-3 py-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-lg transition">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                        No accounts found. Add one above!
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards View (eliminates table horizontal scroll) --}}
                <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/60">
                    @forelse ($accounts as $account)
                        <div class="p-4 space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                        <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <h4 class="text-sm font-bold text-gray-900 dark:text-white truncate">{{ $account->name }}</h4>
                                        <div class="mt-0.5">
                                            @if($account->exclude_from_total)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">
                                                    Excluded
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                    Included
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <span class="text-base font-black text-gray-900 dark:text-white">
                                        ৳{{ number_format($account->balance, 2) }}
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-50 dark:border-gray-800">
                                <button 
                                    type="button"
                                    @click="openEditModal({{ json_encode($account) }})"
                                    class="px-3.5 py-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/50 rounded-lg">
                                    Edit
                                </button>
                                
                                <form action="{{ route('accounts.destroy', $account->id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this account?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3.5 py-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400 bg-rose-50/70 dark:bg-rose-950/50 rounded-lg">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-sm text-gray-500">
                            No accounts found. Tap "Add New Account" to create your first wallet or bank.
                        </div>
                    @endforelse
                </div>
                
                @if($accounts->hasPages())
                    <div class="px-6 py-4 bg-gray-50/70 dark:bg-gray-900/30 border-t border-gray-100 dark:border-gray-700/60">
                        {{ $accounts->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- ==================== CREATE ACCOUNT MODAL ==================== -->
        <x-modal name="create-account-modal" :show="$errors->has('name')" focusable>
            <div class="p-6">
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700/70">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                        {{ __('Create New Account') }}
                    </h2>
                    <button type="button" x-on:click="$dispatch('close')" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form method="POST" action="{{ route('accounts.store') }}" class="mt-5 space-y-5">
                    @csrf

                    <div>
                        <x-input-label for="create_account_name" :value="__('Account Name')" />
                        <x-text-input id="create_account_name" name="name" type="text" class="mt-1 block w-full rounded-xl" :value="old('name')" required autofocus placeholder="e.g., BRAC Bank, bKash, Cash Wallet" />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700">
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" name="exclude_from_total" value="1" class="mt-1 rounded-md border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            <span>
                                <span class="block text-sm font-semibold text-gray-800 dark:text-gray-200">Exclude from Total Balance</span>
                                <span class="block text-xs text-gray-500 dark:text-gray-400 mt-0.5">Check this for separate funds, fixed deposits, or emergency cash kept at home.</span>
                            </span>
                        </label>
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-700/70 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ 'Cancel' }}
                        </x-secondary-button>

                        <x-primary-button class="ml-3">
                            {{ 'Create Account' }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>

        <!-- ==================== EDIT ACCOUNT MODAL ==================== -->
        <x-modal name="edit-account-modal" focusable>
            <div class="p-6">
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700/70">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                        {{ __('Edit Account') }}
                    </h2>
                    <button type="button" x-on:click="$dispatch('close')" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form method="POST" x-bind:action="'{{ route('accounts.index') }}/' + editingAccount.id" class="mt-5 space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="edit_account_name" :value="__('Account Name')" />
                        <x-text-input id="edit_account_name" name="name" type="text" class="mt-1 block w-full rounded-xl" x-model="editingAccount.name" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700">
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" name="exclude_from_total" value="1" x-model="editingAccount.exclude_from_total" class="mt-1 rounded-md border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            <span>
                                <span class="block text-sm font-semibold text-gray-800 dark:text-gray-200">Exclude from Total Balance</span>
                                <span class="block text-xs text-gray-500 dark:text-gray-400 mt-0.5">Keep this account's balance separate from the main financial total.</span>
                            </span>
                        </label>
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-700/70 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ 'Cancel' }}
                        </x-secondary-button>

                        <x-primary-button class="ml-3">
                            {{ 'Update Account' }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>

    </div>
</x-app-layout>
