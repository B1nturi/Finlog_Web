<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                        Admin
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                        Plans & Pricing Management
                    </h1>
                </div>
                <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Create, modify, and manage subscription tiers and resource quotas for your application.
                </p>
            </div>
            <button 
                type="button" 
                x-data
                x-on:click.prevent="$dispatch('open-modal', 'create-plan-modal')"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white font-bold text-xs sm:text-sm shadow-md shadow-indigo-600/20 transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                <span>Create New Plan</span>
            </button>
        </div>
    </x-slot>

    <div x-data="{
        editingPlan: {
            id: null,
            name: '',
            slug: '',
            price: '0.00',
            billing_interval: 'month',
            description: '',
            max_accounts: '',
            max_transactions_per_month: '',
            max_contacts: '',
            max_categories: '',
            features_text: '',
            has_export_import: true,
            has_attachments: false,
            has_advanced_analytics: false,
            badge_color: 'indigo',
            is_popular: false,
            is_active: true,
            sort_order: 0
        },
        deletingPlan: {
            id: null,
            name: ''
        },
        openEditModal(plan) {
            this.editingPlan = {
                id: plan.id,
                name: plan.name,
                slug: plan.slug,
                price: plan.price,
                billing_interval: plan.billing_interval || 'month',
                description: plan.description || '',
                max_accounts: plan.max_accounts !== null ? plan.max_accounts : '',
                max_transactions_per_month: plan.max_transactions_per_month !== null ? plan.max_transactions_per_month : '',
                max_contacts: plan.max_contacts !== null ? plan.max_contacts : '',
                max_categories: plan.max_categories !== null ? plan.max_categories : '',
                features_text: Array.isArray(plan.features) ? plan.features.join('\n') : '',
                has_export_import: Boolean(plan.has_export_import),
                has_attachments: Boolean(plan.has_attachments),
                has_advanced_analytics: Boolean(plan.has_advanced_analytics),
                badge_color: plan.badge_color || 'indigo',
                is_popular: Boolean(plan.is_popular),
                is_active: Boolean(plan.is_active),
                sort_order: plan.sort_order || 0
            };
            $dispatch('open-modal', 'edit-plan-modal');
        },
        openDeleteModal(plan) {
            this.deletingPlan = {
                id: plan.id,
                name: plan.name
            };
            $dispatch('open-modal', 'delete-plan-modal');
        }
    }" class="space-y-6">

        {{-- Plans Overview Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach($plans as $p)
                <div class="rounded-3xl bg-white dark:bg-gray-800/90 border {{ $p->is_active ? ($p->is_popular ? 'border-2 border-indigo-500 shadow-lg shadow-indigo-500/10' : 'border-gray-200/80 dark:border-gray-700/80') : 'border-dashed border-gray-300 dark:border-gray-700 opacity-70' }} p-6 flex flex-col justify-between transition-all duration-200">
                    
                    <div>
                        {{-- Top Header Badges --}}
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <h3 class="text-xl font-black text-gray-900 dark:text-white">
                                    {{ $p->name }}
                                </h3>
                                @if($p->is_popular)
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase tracking-wider bg-indigo-100 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300">
                                        Popular
                                    </span>
                                @endif
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $p->is_active ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300' : 'bg-gray-100 dark:bg-gray-700 text-gray-500' }}">
                                {{ $p->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>

                        <p class="text-xs text-gray-500 dark:text-gray-400 min-h-[2.5rem]">
                            {{ $p->description ?? 'No description provided.' }}
                        </p>

                        {{-- Price & Subscribers --}}
                        <div class="my-4 p-4 rounded-2xl bg-gray-50 dark:bg-gray-900/60 border border-gray-100 dark:border-gray-800 flex items-center justify-between">
                            <div>
                                <div class="text-[11px] text-gray-400 font-semibold uppercase">Pricing</div>
                                <div class="text-2xl font-black text-gray-900 dark:text-white mt-0.5">
                                    ৳ {{ number_format($p->price, 2) }}
                                    <span class="text-xs font-normal text-gray-400">/{{ $p->billing_interval }}</span>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-[11px] text-gray-400 font-semibold uppercase">Active Users</div>
                                <div class="text-xl font-black text-indigo-600 dark:text-indigo-400 mt-0.5">
                                    {{ $p->subscriptions_count }}
                                </div>
                            </div>
                        </div>

                        {{-- Quota Limits Details --}}
                        <div class="space-y-2 text-xs border-t border-gray-100 dark:border-gray-700/60 pt-4">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Max Accounts:</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ $p->isUnlimited('max_accounts') ? 'Unlimited' : $p->max_accounts }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Monthly Transactions:</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ $p->isUnlimited('max_transactions_per_month') ? 'Unlimited' : number_format($p->max_transactions_per_month) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Max Contacts:</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ $p->isUnlimited('max_contacts') ? 'Unlimited' : $p->max_contacts }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Max Categories:</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ $p->isUnlimited('max_categories') ? 'Unlimited' : $p->max_categories }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Receipt Attachments:</span>
                                <span class="font-bold {{ $p->has_attachments ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400' }}">
                                    {{ $p->has_attachments ? 'Enabled' : 'Disabled' }}
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Export / Import:</span>
                                <span class="font-bold {{ $p->has_export_import ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400' }}">
                                    {{ $p->has_export_import ? 'Enabled' : 'Disabled' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex items-center gap-2 pt-6 mt-6 border-t border-gray-100 dark:border-gray-700/60">
                        <button 
                            type="button" 
                            @click="openEditModal(@js($p))"
                            class="flex-1 py-2 px-3 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 font-bold text-xs transition cursor-pointer text-center">
                            Edit Plan
                        </button>
                        <button 
                            type="button" 
                            @click="openDeleteModal(@js($p))"
                            class="py-2 px-3 rounded-xl border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 font-bold text-xs transition cursor-pointer">
                            Remove
                        </button>
                    </div>

                </div>
            @endforeach
        </div>

        {{-- ==================== CREATE PLAN MODAL ==================== --}}
        <x-modal name="create-plan-modal" focusable maxWidth="2xl">
            <div class="p-6 sm:p-8">
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-black text-gray-900 dark:text-white">
                        Create New SaaS Plan
                    </h3>
                    <button type="button" x-on:click="$dispatch('close')" class="text-gray-400 hover:text-gray-600 text-2xl font-bold leading-none">&times;</button>
                </div>

                <form method="POST" action="{{ route('admin.plans.store') }}" class="space-y-4 pt-4">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-bold text-xs text-gray-700 dark:text-gray-300 mb-1">Plan Name *</label>
                            <input type="text" name="name" required placeholder="e.g. Starter, Agency"
                                   class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block font-bold text-xs text-gray-700 dark:text-gray-300 mb-1">Slug (Identifier)</label>
                            <input type="text" name="slug" placeholder="e.g. starter (auto-generated if empty)"
                                   class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block font-bold text-xs text-gray-700 dark:text-gray-300 mb-1">Price (৳) *</label>
                            <input type="number" step="0.01" min="0" name="price" value="0.00" required
                                   class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block font-bold text-xs text-gray-700 dark:text-gray-300 mb-1">Billing Interval</label>
                            <select name="billing_interval" class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                <option value="month">Monthly</option>
                                <option value="year">Yearly</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-xs text-gray-700 dark:text-gray-300 mb-1">Display Sort Order</label>
                            <input type="number" name="sort_order" value="0" class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-xs text-gray-700 dark:text-gray-300 mb-1">Description</label>
                        <input type="text" name="description" placeholder="Brief marketing summary of this tier"
                               class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>

                    {{-- Resource Limits Box --}}
                    <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-900/50 border border-gray-200/70 dark:border-gray-800 space-y-3">
                        <div class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">
                            Resource Quota Limits (Leave blank for Unlimited)
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                            <div>
                                <label class="block text-gray-500 mb-1">Max Accounts</label>
                                <input type="number" min="0" name="max_accounts" placeholder="Unlimited"
                                       class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-gray-500 mb-1">Monthly Transactions</label>
                                <input type="number" min="0" name="max_transactions_per_month" placeholder="Unlimited"
                                       class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-gray-500 mb-1">Max Contacts</label>
                                <input type="number" min="0" name="max_contacts" placeholder="Unlimited"
                                       class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-gray-500 mb-1">Max Categories</label>
                                <input type="number" min="0" name="max_categories" placeholder="Unlimited"
                                       class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            </div>
                        </div>
                    </div>

                    {{-- Feature Checklist Bullets --}}
                    <div>
                        <label class="block font-bold text-xs text-gray-700 dark:text-gray-300 mb-1">Features Included (One bullet per line)</label>
                        <textarea name="features_text" rows="3" placeholder="Up to 10 Accounts&#10;Receipt Attachments&#10;Excel & CSV Export"
                                  class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white font-mono"></textarea>
                    </div>

                    {{-- Feature Flags & Checkboxes --}}
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-2 text-xs">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="has_attachments" value="1" class="rounded text-indigo-600">
                            <span class="text-gray-700 dark:text-gray-300">Allow Attachments</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="has_export_import" value="1" checked class="rounded text-indigo-600">
                            <span class="text-gray-700 dark:text-gray-300">Export / Import</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="has_advanced_analytics" value="1" class="rounded text-indigo-600">
                            <span class="text-gray-700 dark:text-gray-300">Advanced Analytics</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_popular" value="1" class="rounded text-indigo-600">
                            <span class="text-gray-700 dark:text-gray-300">Most Popular Badge</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" checked class="rounded text-indigo-600">
                            <span class="text-gray-700 dark:text-gray-300">Active (Visible)</span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                        <x-secondary-button type="button" x-on:click="$dispatch('close')">
                            Cancel
                        </x-secondary-button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white font-bold text-xs shadow-md shadow-indigo-600/20 cursor-pointer">
                            Save New Plan
                        </button>
                    </div>
                </form>
            </div>
        </x-modal>

        {{-- ==================== EDIT PLAN MODAL ==================== --}}
        <x-modal name="edit-plan-modal" focusable maxWidth="2xl">
            <div class="p-6 sm:p-8">
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-black text-gray-900 dark:text-white">
                        Edit Plan: <span class="text-indigo-600 dark:text-indigo-400" x-text="editingPlan.name"></span>
                    </h3>
                    <button type="button" x-on:click="$dispatch('close')" class="text-gray-400 hover:text-gray-600 text-2xl font-bold leading-none">&times;</button>
                </div>

                <form method="POST" x-bind:action="'{{ url('/admin/plans') }}/' + editingPlan.id" class="space-y-4 pt-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-bold text-xs text-gray-700 dark:text-gray-300 mb-1">Plan Name *</label>
                            <input type="text" name="name" x-model="editingPlan.name" required
                                   class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block font-bold text-xs text-gray-700 dark:text-gray-300 mb-1">Slug (Identifier) *</label>
                            <input type="text" name="slug" x-model="editingPlan.slug" required
                                   class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block font-bold text-xs text-gray-700 dark:text-gray-300 mb-1">Price (৳) *</label>
                            <input type="number" step="0.01" min="0" name="price" x-model="editingPlan.price" required
                                   class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block font-bold text-xs text-gray-700 dark:text-gray-300 mb-1">Billing Interval</label>
                            <select name="billing_interval" x-model="editingPlan.billing_interval" class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                <option value="month">Monthly</option>
                                <option value="year">Yearly</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-xs text-gray-700 dark:text-gray-300 mb-1">Display Sort Order</label>
                            <input type="number" name="sort_order" x-model="editingPlan.sort_order" class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-xs text-gray-700 dark:text-gray-300 mb-1">Description</label>
                        <input type="text" name="description" x-model="editingPlan.description"
                               class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>

                    {{-- Resource Limits Box --}}
                    <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-900/50 border border-gray-200/70 dark:border-gray-800 space-y-3">
                        <div class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">
                            Resource Quota Limits (Leave blank for Unlimited)
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                            <div>
                                <label class="block text-gray-500 mb-1">Max Accounts</label>
                                <input type="number" min="0" name="max_accounts" x-model="editingPlan.max_accounts" placeholder="Unlimited"
                                       class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-gray-500 mb-1">Monthly Transactions</label>
                                <input type="number" min="0" name="max_transactions_per_month" x-model="editingPlan.max_transactions_per_month" placeholder="Unlimited"
                                       class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-gray-500 mb-1">Max Contacts</label>
                                <input type="number" min="0" name="max_contacts" x-model="editingPlan.max_contacts" placeholder="Unlimited"
                                       class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-gray-500 mb-1">Max Categories</label>
                                <input type="number" min="0" name="max_categories" x-model="editingPlan.max_categories" placeholder="Unlimited"
                                       class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            </div>
                        </div>
                    </div>

                    {{-- Feature Checklist Bullets --}}
                    <div>
                        <label class="block font-bold text-xs text-gray-700 dark:text-gray-300 mb-1">Features Included (One bullet per line)</label>
                        <textarea name="features_text" x-model="editingPlan.features_text" rows="3"
                                  class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white font-mono"></textarea>
                    </div>

                    {{-- Feature Flags & Checkboxes --}}
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-2 text-xs">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="has_attachments" value="1" x-model="editingPlan.has_attachments" class="rounded text-indigo-600">
                            <span class="text-gray-700 dark:text-gray-300">Allow Attachments</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="has_export_import" value="1" x-model="editingPlan.has_export_import" class="rounded text-indigo-600">
                            <span class="text-gray-700 dark:text-gray-300">Export / Import</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="has_advanced_analytics" value="1" x-model="editingPlan.has_advanced_analytics" class="rounded text-indigo-600">
                            <span class="text-gray-700 dark:text-gray-300">Advanced Analytics</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_popular" value="1" x-model="editingPlan.is_popular" class="rounded text-indigo-600">
                            <span class="text-gray-700 dark:text-gray-300">Most Popular Badge</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" x-model="editingPlan.is_active" class="rounded text-indigo-600">
                            <span class="text-gray-700 dark:text-gray-300">Active (Visible)</span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                        <x-secondary-button type="button" x-on:click="$dispatch('close')">
                            Cancel
                        </x-secondary-button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white font-bold text-xs shadow-md shadow-indigo-600/20 cursor-pointer">
                            Update Plan
                        </button>
                    </div>
                </form>
            </div>
        </x-modal>

        {{-- ==================== REMOVE PLAN CONFIRMATION MODAL ==================== --}}
        <x-modal name="delete-plan-modal" focusable maxWidth="md">
            <div class="p-6 sm:p-8">
                <form method="POST" x-bind:action="'{{ url('/admin/plans') }}/' + deletingPlan.id">
                    @csrf
                    @method('DELETE')

                    <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700">
                        <h3 class="text-lg font-black text-rose-600 dark:text-rose-400">
                            Remove Plan?
                        </h3>
                        <button type="button" x-on:click="$dispatch('close')" class="text-gray-400 hover:text-gray-600 text-2xl font-bold leading-none">&times;</button>
                    </div>

                    <div class="py-5 space-y-3 text-xs sm:text-sm text-gray-600 dark:text-gray-300">
                        <p>
                            Are you sure you want to remove the plan <strong class="text-gray-900 dark:text-white" x-text="deletingPlan.name"></strong>?
                        </p>
                        <p class="text-gray-500 text-xs">
                            Note: If active users are currently subscribed to this plan, the system will safely deactivate it instead of breaking user access.
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                        <x-secondary-button type="button" x-on:click="$dispatch('close')">
                            Cancel
                        </x-secondary-button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-md shadow-rose-600/20 cursor-pointer">
                            Confirm Remove
                        </button>
                    </div>
                </form>
            </div>
        </x-modal>

    </div>
</x-app-layout>