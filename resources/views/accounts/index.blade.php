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
            <div class="flex justify-between items-center">
                <h2 class="font-bold text-3xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ 'Accounts' }}
                </h2>
                <!-- Trigger Create Modal -->
                <button 
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-account-modal')"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-bold text-sm text-white uppercase tracking-wide hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Add New Account
                </button>
            </div>
        </x-slot>

        <div class="space-y-6">
            <!-- Status Message -->
            @if (session('status'))
                <div 
                    x-data="{ show: true }"
                    x-show="show"
                    x-init="setTimeout(() => show = false, 3000)"
                    class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-700 text-green-700 dark:text-green-300 px-4 py-3 rounded-lg relative transition-all duration-500" role="alert">
                    <span class="block sm:inline">{{ session('status') }}</span>
                </div>
            @endif

            <!-- Accounts Table -->
            <div class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700/50">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Account Name
                                </th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Balance
                                </th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Total Balance
                                </th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($accounts as $account)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/25 transition duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                            {{ $account->name }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                            ৳{{ number_format($account->balance, 2) }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if($account->exclude_from_total)
                                            <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">Excluded</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">Included</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <!-- Edit Button (Triggers Alpine Function) -->
                                        <button 
                                            @click="openEditModal({{ json_encode($account) }})"
                                            class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 font-semibold mr-4 focus:outline-none">
                                            Edit
                                        </button>
                                        
                                        <!-- Delete Form -->
                                        <form action="{{ route('accounts.destroy', $account->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this account?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300 font-semibold focus:outline-none">
                                                Delete
                                            </button>
                                        </form>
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
                
                @if($accounts->hasPages())
                    <div class="px-6 py-4 bg-gray-50 dark:bg-gray-700/50 border-t border-gray-200 dark:border-gray-700">
                        {{ $accounts->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- ==================== CREATE ACCOUNT MODAL ==================== -->
        <x-modal name="create-account-modal" :show="$errors->has('name')" focusable>
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                    {{ 'Create New Account' }}
                </h2>

                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ 'Enter the details for the new account below.' }}
                </p>

                <form method="POST" action="{{ route('accounts.store') }}" class="mt-6 space-y-6">
                    @csrf

                    <div>
                        <x-input-label for="create_account_name" :value="__('Account Name')" />
                        <x-text-input id="create_account_name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required autofocus placeholder="e.g., Cash Wallet" />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <label class="flex items-start gap-3">
                        <input type="checkbox" name="exclude_from_total" value="1" class="mt-1 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <span>
                            <span class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Exclude from total balance</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">Use for reserved money, such as cash kept at home.</span>
                        </span>
                    </label>

                    <div class="mt-6 flex justify-end gap-3">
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
                <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                    {{ 'Edit Account' }}
                </h2>

                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ 'Update the account details below.' }}
                </p>

                <!-- Dynamic Form Action using x-bind -->
                <form method="POST" x-bind:action="'{{ route('accounts.index') }}/' + editingAccount.id" class="mt-6 space-y-6">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="edit_account_name" :value="__('Account Name')" />
                        <!-- x-model binds this input to the Alpine data -->
                        <x-text-input id="edit_account_name" name="name" type="text" class="mt-1 block w-full" x-model="editingAccount.name" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <label class="flex items-start gap-3">
                        <input type="checkbox" name="exclude_from_total" value="1" x-model="editingAccount.exclude_from_total" class="mt-1 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                        <span>
                            <span class="block text-sm font-semibold text-gray-700 dark:text-gray-300">Exclude from total balance</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">Keep this account's balance separate from the main total.</span>
                        </span>
                    </label>

                    <div class="mt-6 flex justify-end gap-3">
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