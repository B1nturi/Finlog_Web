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
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                        {{ __('Contacts Directory') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Track borrowers, lenders, banks, and businesses for debts and loans.
                    </p>
                </div>
                <!-- Trigger Create Modal -->
                <button 
                    type="button"
                    x-on:click.prevent="$dispatch('open-modal', 'create-contact-modal')"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-700 hover:to-indigo-800 active:from-indigo-800 text-white rounded-xl text-xs sm:text-sm font-semibold shadow-md shadow-indigo-600/20 hover:shadow-lg transition-all duration-150">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                    <span>Add New Contact</span>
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

            <!-- KPI Summary Cards -->
            @php
                $netReceivable = $contacts->sum(fn($c) => $c->balance > 0 ? $c->balance : 0);
                $netPayable = $contacts->sum(fn($c) => $c->balance < 0 ? abs($c->balance) : 0);
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 sm:gap-5">
                <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Contacts</span>
                    <p class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white mt-1">{{ $contacts->total() }}</p>
                    <p class="text-xs text-indigo-600 dark:text-indigo-400 font-medium mt-0.5">Active directory entries</p>
                </div>
                <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <span class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Net Receivable (You are owed)</span>
                    <p class="text-xl sm:text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1">৳{{ number_format($netReceivable, 2) }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 font-medium mt-0.5">From active loan/lend records</p>
                </div>
                <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl p-4 sm:p-5 shadow-sm">
                    <span class="text-xs font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">Net Payable (You owe)</span>
                    <p class="text-xl sm:text-2xl font-black text-rose-600 dark:text-rose-400 mt-1">৳{{ number_format($netPayable, 2) }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 font-medium mt-0.5">Outstanding borrowed money</p>
                </div>
            </div>

            <!-- Contacts Listing (Desktop Table + Mobile Cards) -->
            <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-2xl shadow-sm overflow-hidden">
                
                {{-- Desktop Table View --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-700/60">
                        <thead class="bg-gray-50/70 dark:bg-gray-900/30">
                            <tr>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Contact</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
                                <th scope="col" class="px-6 py-4 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Phone</th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Balance Status</th>
                                <th scope="col" class="px-6 py-4 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 bg-white dark:bg-gray-800">
                            @forelse ($contacts as $contact)
                                @php
                                    $balance = (float) $contact->balance;
                                    $typeColor = match($contact->contact_type) {
                                        'bank' => 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300 border-sky-200 dark:border-sky-800',
                                        'business' => 'bg-violet-50 text-violet-700 dark:bg-violet-950/60 dark:text-violet-300 border-violet-200 dark:border-violet-800',
                                        default => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800',
                                    };
                                @endphp
                                <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-700/20 transition duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-xl bg-gray-100 dark:bg-gray-700 font-bold text-xs text-gray-700 dark:text-gray-200 flex items-center justify-center shrink-0">
                                                {{ strtoupper(substr($contact->name, 0, 2)) }}
                                            </div>
                                            <span class="text-sm font-bold text-gray-900 dark:text-white">
                                                {{ $contact->name }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold capitalize border {{ $typeColor }}">
                                            {{ $contact->contact_type }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        @if($contact->phone)
                                            <a href="tel:{{ $contact->phone }}" class="hover:text-indigo-600 transition flex items-center gap-1.5">
                                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                                                <span>{{ $contact->phone }}</span>
                                            </a>
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                        @if ($balance > 0)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-black bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                +৳{{ number_format($balance, 2) }} (Receivable)
                                            </span>
                                        @elseif ($balance < 0)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-black bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">
                                                -৳{{ number_format(abs($balance), 2) }} (Payable)
                                            </span>
                                        @else
                                            <span class="text-xs font-semibold text-gray-400">Settled (৳0.00)</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <div class="flex items-center justify-end gap-2">
                                            <button 
                                                type="button"
                                                @click="openEditModal({{ json_encode($contact) }})"
                                                class="px-3 py-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 rounded-lg transition">
                                                Edit
                                            </button>
                                            
                                            <form action="{{ route('contacts.destroy', $contact->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to delete this contact?');">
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
                                    <td colspan="5" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                        No contacts found. Add your first one!
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards View (eliminates table horizontal scroll) --}}
                <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/60">
                    @forelse ($contacts as $contact)
                        @php
                            $balance = (float) $contact->balance;
                            $typeColor = match($contact->contact_type) {
                                'bank' => 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300',
                                'business' => 'bg-violet-50 text-violet-700 dark:bg-violet-950/60 dark:text-violet-300',
                                default => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300',
                            };
                        @endphp
                        <div class="p-4 space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-gray-100 dark:bg-gray-700 font-bold text-xs text-gray-700 dark:text-gray-200 flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($contact->name, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <h4 class="text-sm font-bold text-gray-900 dark:text-white truncate">{{ $contact->name }}</h4>
                                        <div class="flex items-center gap-2 mt-0.5">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold capitalize {{ $typeColor }}">
                                                {{ $contact->contact_type }}
                                            </span>
                                            @if($contact->phone)
                                                <a href="tel:{{ $contact->phone }}" class="text-xs text-indigo-600 dark:text-indigo-400 font-medium truncate flex items-center gap-1">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                                                    {{ $contact->phone }}
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right">
                                    @if ($balance > 0)
                                        <span class="text-sm font-black text-emerald-600 dark:text-emerald-400 block">+৳{{ number_format($balance, 2) }}</span>
                                        <span class="text-[10px] text-emerald-600 font-semibold uppercase">Owes you</span>
                                    @elseif ($balance < 0)
                                        <span class="text-sm font-black text-rose-600 dark:text-rose-400 block">-৳{{ number_format(abs($balance), 2) }}</span>
                                        <span class="text-[10px] text-rose-600 font-semibold uppercase">You owe</span>
                                    @else
                                        <span class="text-xs text-gray-400 font-medium">Settled</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-50 dark:border-gray-800">
                                <button 
                                    type="button"
                                    @click="openEditModal({{ json_encode($contact) }})"
                                    class="px-3.5 py-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/50 rounded-lg">
                                    Edit
                                </button>
                                
                                <form action="{{ route('contacts.destroy', $contact->id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this contact?');">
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
                            No contacts found. Tap "Add New Contact" to create one.
                        </div>
                    @endforelse
                </div>
                
                @if($contacts->hasPages())
                    <div class="px-6 py-4 bg-gray-50/70 dark:bg-gray-900/30 border-t border-gray-100 dark:border-gray-700/60">
                        {{ $contacts->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- ==================== CREATE CONTACT MODAL ==================== -->
        <x-modal name="create-contact-modal" :show="$errors->any()" focusable>
            <div class="p-6">
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700/70">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                        {{ __('Create New Contact') }}
                    </h2>
                    <button type="button" x-on:click="$dispatch('close')" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form method="POST" action="{{ route('contacts.store') }}" class="mt-5 space-y-5">
                    @csrf

                    <div>
                        <x-input-label for="create_name" :value="__('Name')" />
                        <x-text-input id="create_name" name="name" type="text" class="mt-1 block w-full rounded-xl" :value="old('name')" required autofocus placeholder="e.g., John Doe, Standard Chartered Bank" />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="create_contact_type" :value="__('Contact Type')" />
                        <select id="create_contact_type" name="contact_type" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-xl shadow-sm text-sm" required>
                            <option value="person" {{ old('contact_type', 'person') === 'person' ? 'selected' : '' }}>Person (Individual / Friend / Relative)</option>
                            <option value="bank" {{ old('contact_type') === 'bank' ? 'selected' : '' }}>Bank / Financial Institution</option>
                            <option value="business" {{ old('contact_type') === 'business' ? 'selected' : '' }}>Business / Vendor / Company</option>
                        </select>
                        <x-input-error :messages="$errors->get('contact_type')" class="mt-2" />
                    </div>
                    
                    <div>
                        <x-input-label for="create_phone" :value="__('Phone Number (Optional)')" />
                        <x-text-input id="create_phone" name="phone" type="tel" class="mt-1 block w-full rounded-xl" :value="old('phone')" placeholder="e.g., +8801712345678" />
                        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-700/70 flex justify-end gap-3">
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
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700/70">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                        {{ __('Edit Contact') }}
                    </h2>
                    <button type="button" x-on:click="$dispatch('close')" class="text-gray-400 hover:text-gray-600">✕</button>
                </div>

                <form method="POST" x-bind:action="'{{ route('contacts.index') }}/' + editingContact.id" class="mt-5 space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="edit_name" :value="__('Name')" />
                        <x-text-input id="edit_name" name="name" type="text" class="mt-1 block w-full rounded-xl" x-model="editingContact.name" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="edit_contact_type" :value="__('Contact Type')" />
                        <select id="edit_contact_type" name="contact_type" x-model="editingContact.contact_type" class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-xl shadow-sm text-sm" required>
                            <option value="person">Person</option>
                            <option value="bank">Bank</option>
                            <option value="business">Business</option>
                        </select>
                        <x-input-error :messages="$errors->get('contact_type')" class="mt-2" />
                    </div>
                    
                    <div>
                        <x-input-label for="edit_phone" :value="__('Phone Number (Optional)')" />
                        <x-text-input id="edit_phone" name="phone" type="tel" class="mt-1 block w-full rounded-xl" x-model="editingContact.phone" />
                        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-700/70 flex justify-end gap-3">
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
