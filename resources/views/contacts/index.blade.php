<x-app-layout>
    <!-- Alpine Data Context for Editing -->
    <div x-data="{
        editingContact: { id: null, name: '', contact_type: 'person', phone: '' },
        openEditModal(contact) {
            this.editingContact.id = contact.id;
            this.editingContact.name = contact.name;
            this.editingContact.contact_type = contact.contact_type;
            this.editingContact.phone = contact.phone || '';
            $dispatch('open-modal', 'edit-contact-modal');
        }
    }">
        <x-slot name="header">
            <div class="flex justify-between items-center">
                <h2 class="font-bold text-3xl text-gray-900 dark:text-gray-100 leading-tight">
                    {{ __('Contacts') }}
                </h2>
                <!-- Trigger Create Modal -->
                <button 
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-contact-modal')"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-bold text-sm text-white uppercase tracking-wide hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Add New Contact
                </button>
            </div>
        </x-slot>

        <div class="space-y-6 max-w-7xl mx-auto sm:px-6 lg:px-8 py-8">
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

            <!-- Contacts Table -->
            <div class="bg-white dark:bg-gray-800 shadow-xl sm:rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700/50">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Name</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Phone</th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Balance</th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($contacts as $contact)
                                @php($balance = $contact->balance)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/25 transition duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                                            {{ $contact->name }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <!-- Dynamic badges for Contact Type -->
                                        @if($contact->contact_type === 'person')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300">
                                                Person
                                            </span>
                                        @elseif($contact->contact_type === 'bank')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-300">
                                                Bank
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-300">
                                                Business
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $contact->phone ?: '-' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-bold {{ $balance >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ $balance >= 0 ? '+' : '' }}৳{{ number_format($balance, 2) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <button 
                                            @click="openEditModal({{ json_encode($contact) }})"
                                            class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 font-semibold mr-4 focus:outline-none">
                                            Edit
                                        </button>
                                        
                                        <form action="{{ route('contacts.destroy', $contact->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this contact?');">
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
                                        No contacts found. Add your first one!
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                @if($contacts->hasPages())
                    <div class="px-6 py-4 bg-gray-50 dark:bg-gray-700/50 border-t border-gray-200 dark:border-gray-700">
                        {{ $contacts->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- ==================== CREATE CONTACT MODAL ==================== -->
        <x-modal name="create-contact-modal" :show="$errors->any()" focusable>
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                    {{ __('Create New Contact') }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ __('Add a new person, bank, or business to your contacts.') }}
                </p>

                <form method="POST" action="{{ route('contacts.store') }}" class="mt-6 space-y-6">
                    @csrf

                    <!-- Name -->
                    <div>
                        <x-input-label for="create_name" :value="__('Name')" />
                        <x-text-input id="create_name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required autofocus placeholder="e.g., John Doe or Chase Bank" />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <!-- Contact Type Select -->
                    <div>
                        <x-input-label for="create_contact_type" :value="__('Contact Type')" />
                        <select id="create_contact_type" name="contact_type" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                            <option value="person" {{ old('contact_type', 'person') === 'person' ? 'selected' : '' }}>Person</option>
                            <option value="bank" {{ old('contact_type') === 'bank' ? 'selected' : '' }}>Bank</option>
                            <option value="business" {{ old('contact_type') === 'business' ? 'selected' : '' }}>Business</option>
                        </select>
                        <x-input-error :messages="$errors->get('contact_type')" class="mt-2" />
                    </div>
                    
                    <!-- Phone -->
                    <div>
                        <x-input-label for="create_phone" :value="__('Phone (Optional)')" />
                        <x-text-input id="create_phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone')" placeholder="e.g., +1 555-0123" />
                        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancel') }}
                        </x-secondary-button>
                        <x-primary-button class="ml-3">
                            {{ __('Create Contact') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>

        <!-- ==================== EDIT CONTACT MODAL ==================== -->
        <x-modal name="edit-contact-modal" focusable>
            <div class="p-6">
                <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                    {{ __('Edit Contact') }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    {{ __('Update the contact details below.') }}
                </p>

                <!-- Dynamic Action Binding -->
                <form method="POST" x-bind:action="'{{ route('contacts.index') }}/' + editingContact.id" class="mt-6 space-y-6">
                    @csrf
                    @method('PUT')

                    <!-- Name -->
                    <div>
                        <x-input-label for="edit_name" :value="__('Name')" />
                        <x-text-input id="edit_name" name="name" type="text" class="mt-1 block w-full" x-model="editingContact.name" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <!-- Contact Type Select -->
                    <div>
                        <x-input-label for="edit_contact_type" :value="__('Contact Type')" />
                        <select id="edit_contact_type" name="contact_type" x-model="editingContact.contact_type" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm" required>
                            <option value="person">Person</option>
                            <option value="bank">Bank</option>
                            <option value="business">Business</option>
                        </select>
                        <x-input-error :messages="$errors->get('contact_type')" class="mt-2" />
                    </div>
                    
                    <!-- Phone -->
                    <div>
                        <x-input-label for="edit_phone" :value="__('Phone (Optional)')" />
                        <x-text-input id="edit_phone" name="phone" type="text" class="mt-1 block w-full" x-model="editingContact.phone" />
                        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                    </div>

                    <div class="mt-6 flex justify-end gap-3">
                        <x-secondary-button x-on:click="$dispatch('close')">
                            {{ __('Cancel') }}
                        </x-secondary-button>
                        <x-primary-button class="ml-3">
                            {{ __('Update Contact') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </x-modal>

    </div>
</x-app-layout>