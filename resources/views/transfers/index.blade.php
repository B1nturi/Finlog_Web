<x-app-layout>
    <!-- Alpine Data Context for Editing -->
    <div x-data="{
        editingTransfer: { 
            id: null, 
            from_account_id: '', 
            to_account_id: '', 
            amount: '', 
            transfer_date: '', 
            notes: '' 
        },
        openEditModal(transfer) {
            this.editingTransfer.id = transfer.transfer_id;
            this.editingTransfer.from_account_id = transfer.from_account_id;
            this.editingTransfer.to_account_id = transfer.to_account_id;
            this.editingTransfer.amount = transfer.amount;
            this.editingTransfer.transfer_date = transfer.transfer_date.substring(0, 10);
            this.editingTransfer.notes = transfer.notes;
            $dispatch('open-modal', 'edit-transfer-modal');
        }
    }">
        <x-slot name="header">
            <div class="flex justify-between items-center">
                <h2 class="font-bold text-3xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ 'Transfers' }}
                </h2>
                <!-- Trigger Create Modal -->
                <button 
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-transfer-modal')"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-bold text-sm text-white uppercase tracking-wide hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    New Transfer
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

            <!-- Transfers Table -->
            <div class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700/50">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Date
                                </th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    From Account
                                </th>
                                <th scope="col" class="px-6 py-4 text-center text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    To Account
                                </th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Amount
                                </th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($transfers as $transfer)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/25 transition duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-300">
                                        {{ $transfer->transfer_date->format('M d, Y') }}
                                        @if($transfer->notes)
                                            <div class="text-xs text-gray-400 mt-1 truncate max-w-xs">{{ $transfer->notes }}</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-semibold text-red-600 dark:text-red-400">
                                            {{ $transfer->fromAccount->account_name ?? 'Deleted Account' }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-center">
                                        <svg class="w-5 h-5 text-gray-400 inline-block mx-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
                                        <span class="text-sm font-semibold text-green-600 dark:text-green-400">
                                            {{ $transfer->toAccount->account_name ?? 'Deleted Account' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400">
                                            ${{ number_format($transfer->amount, 2) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <button 
                                            @click="openEditModal({{ json_encode($transfer) }})"
                                            class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 font-semibold mr-4 focus:outline-none">
                                            Edit
                                        </button>
                                        
                                        <form action="{{ route('transfers.destroy', $transfer->transfer_id) }}" method="POST" class="inline-block" onsubmit="confirmDelete(event)">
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
                                    <td colspan="5" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                        No transfers found. Create your first transfer!
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                @if($transfers->hasPages())
                    <div class="px-6 py-4 bg-gray-50 dark:bg-gray-700/50 border-t border-gray-200 dark:border-gray-700">
                        {{ $transfers->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- ==================== CREATE TRANSFER MODAL ==================== -->
        <x-modal name="create-transfer-modal" :show="$errors->any()" focusable>
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                    {{ 'New Transfer' }}
                </h2>

                <form method="POST" action="{{ route('transfers.store') }}" class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                    @csrf

                    <!-- From Account -->
                    <div class="col-span-1">
                        <x-input-label for="create_from_account_id" :value="__('From Account')" />
                        <select id="create_from_account_id" name="from_account_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                            <option value="">Select Origin</option>
                            @foreach($accounts as $account)
                                <option value="{{ $account->account_id }}" {{ old('from_account_id') == $account->account_id ? 'selected' : '' }}>
                                    {{ $account->account_name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('from_account_id')" class="mt-2" />
                    </div>

                    <!-- To Account -->
                    <div class="col-span-1">
                        <x-input-label for="create_to_account_id" :value="__('To Account')" />
                        <select id="create_to_account_id" name="to_account_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                            <option value="">Select Destination</option>
                            @foreach($accounts as $account)
                                <option value="{{ $account->account_id }}" {{ old('to_account_id') == $account->account_id ? 'selected' : '' }}>
                                    {{ $account->account_name }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('to_account_id')" class="mt-2" />
                    </div>

                    <!-- Amount -->
                    <div class="col-span-1">
                        <x-input-label for="create_amount" :value="__('Amount')" />
                        <x-text-input id="create_amount" name="amount" type="number" step="0.01" class="mt-1 block w-full" :value="old('amount')" required placeholder="0.00" />
                        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                    </div>

                    <!-- Date -->
                    <div class="col-span-1">
                        <x-input-label for="create_date" :value="__('Date')" />
                        <x-text-input id="create_date" name="transfer_date" type="date" class="mt-1 block w-full" :value="old('transfer_date', date('Y-m-d'))" required />
                        <x-input-error :messages="$errors->get('transfer_date')" class="mt-2" />
                    </div>

                    <!-- Notes -->
                    <div class="col-span-1 md:col-span-2">
                        <x-input-label for="create_notes" :value="__('Notes (Optional)')" />
                        <textarea id="create_notes" name="notes" rows="3" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm">{{ old('notes') }}</textarea>
                        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                    </div>

                    <div class="col-span-1 md:col-span-2 flex justify-end gap-3 mt-2">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ 'Cancel' }}
                        </x-secondary-button>
                        <x-primary-button class="ml-3">
                            {{ 'Save Transfer' }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>

        <!-- ==================== EDIT TRANSFER MODAL ==================== -->
        <x-modal name="edit-transfer-modal" focusable>
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                    {{ 'Edit Transfer' }}
                </h2>

                <form method="POST" x-bind:action="'{{ route('transfers.index') }}/' + editingTransfer.id" class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                    @csrf
                    @method('PUT')

                    <!-- From Account -->
                    <div class="col-span-1">
                        <x-input-label for="edit_from_account_id" :value="__('From Account')" />
                        <select id="edit_from_account_id" name="from_account_id" x-model="editingTransfer.from_account_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                            @foreach($accounts as $account)
                                <option value="{{ $account->account_id }}">{{ $account->account_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- To Account -->
                    <div class="col-span-1">
                        <x-input-label for="edit_to_account_id" :value="__('To Account')" />
                        <select id="edit_to_account_id" name="to_account_id" x-model="editingTransfer.to_account_id" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                            @foreach($accounts as $account)
                                <option value="{{ $account->account_id }}">{{ $account->account_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Amount -->
                    <div class="col-span-1">
                        <x-input-label for="edit_amount" :value="__('Amount')" />
                        <x-text-input id="edit_amount" name="amount" type="number" step="0.01" class="mt-1 block w-full" x-model="editingTransfer.amount" required />
                    </div>

                    <!-- Date -->
                    <div class="col-span-1">
                        <x-input-label for="edit_date" :value="__('Date')" />
                        <x-text-input id="edit_date" name="transfer_date" type="date" class="mt-1 block w-full" x-model="editingTransfer.transfer_date" required />
                    </div>

                    <!-- Notes -->
                    <div class="col-span-1 md:col-span-2">
                        <x-input-label for="edit_notes" :value="__('Notes')" />
                        <textarea id="edit_notes" name="notes" rows="3" x-model="editingTransfer.notes" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm"></textarea>
                    </div>

                    <div class="col-span-1 md:col-span-2 flex justify-end gap-3 mt-2">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ 'Cancel' }}
                        </x-secondary-button>
                        <x-primary-button class="ml-3">
                            {{'Update Transfer'}}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>
    </div>

    <!-- SweetAlert2 Script -->
    <script>
        function confirmDelete(event) {
            event.preventDefault();
            const form = event.target;
            
            // Assumes window.Swal is defined in app.js
            Swal.fire({
                title: 'Are you sure?',
                text: "This will delete the transfer record.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        }
    </script>
</x-app-layout>