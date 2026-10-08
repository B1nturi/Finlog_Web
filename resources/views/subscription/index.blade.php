<x-app-layout>
    <div x-data="{
        selectedPlan: null,
        confirmModalOpen: false,
        cancelModalOpen: false,
        openUpgradeModal(plan) {
            this.selectedPlan = plan;
            this.confirmModalOpen = true;
        }
    }">
        <x-slot name="header">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                        {{ __('Subscription & Plans') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Scale your financial control with transparent, flexible tiers designed for individuals and businesses.
                    </p>
                </div>
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200/80 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300 text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Current Tier: {{ $currentPlan->name }}</span>
                </div>
            </div>
        </x-slot>

        <div class="space-y-8">
            {{-- Pending Approval Alert Banner --}}
            @if($currentSubscription && $currentSubscription->isPending() && $currentSubscription->requestedPlan)
                <div class="p-5 rounded-3xl bg-amber-50 dark:bg-amber-950/40 border-2 border-amber-300 dark:border-amber-700/80 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300">Upgrade Request Pending Admin Approval</div>
                            <p class="text-xs text-amber-800/80 dark:text-amber-200/80 mt-0.5">
                                You requested an upgrade to the <strong class="text-amber-900 dark:text-amber-100 font-extrabold">{{ $currentSubscription->requestedPlan->name }} Plan</strong>. An administrator is reviewing your request.
                            </p>
                        </div>
                    </div>
                    <span class="px-3 py-1.5 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-200 text-xs font-bold shrink-0 self-start sm:self-center">
                        Under Review
                    </span>
                </div>
            @endif

            {{-- Current Subscription & Resource Usage Card --}}
            <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-3xl p-6 sm:p-8 shadow-sm relative overflow-hidden">
                <div class="absolute -right-16 -top-16 w-64 h-64 bg-gradient-to-br from-indigo-500/10 to-violet-500/10 rounded-full blur-2xl pointer-events-none"></div>

                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6 pb-6 border-b border-gray-100 dark:border-gray-700/60">
                    <div>
                        <div class="flex items-center gap-3">
                            <span class="text-xs uppercase font-extrabold tracking-wider text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/50 px-2.5 py-1 rounded-lg">Active Subscription</span>
                            @if($currentSubscription && $currentSubscription->isCanceled())
                                <span class="text-xs uppercase font-extrabold tracking-wider text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/50 px-2.5 py-1 rounded-lg">Cancels on Cycle End</span>
                            @endif
                        </div>
                        <h2 class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white mt-2 flex items-center gap-2">
                            <span>{{ $currentPlan->name }} Plan</span>
                            @if($currentPlan->isFree())
                                <span class="text-sm font-semibold text-gray-500 dark:text-gray-400">(Always Free)</span>
                            @else
                                <span class="text-sm font-semibold text-indigo-600 dark:text-indigo-400">৳ {{ number_format($currentPlan->price, 2) }}/month</span>
                            @endif
                        </h2>
                        <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1 max-w-2xl">
                            {{ $currentPlan->description }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        @if(!$currentPlan->isFree())
                            @if($currentSubscription && $currentSubscription->isCanceled())
                                <form method="POST" action="{{ route('subscription.resume') }}">
                                    @csrf
                                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold shadow-md shadow-emerald-600/20 transition">
                                        Resume Subscription
                                    </button>
                                </form>
                            @else
                                <button type="button" @click="cancelModalOpen = true" class="px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs sm:text-sm font-semibold transition">
                                    Cancel Subscription
                                </button>
                            @endif
                        @endif

                        @if($currentPlan->slug !== 'enterprise')
                            <a href="#plans-section" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white text-xs sm:text-sm font-bold shadow-md shadow-indigo-600/25 transition">
                                Request Upgrade
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Usage Progress Meters Grid --}}
                <div class="mt-6">
                    <h3 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-4">
                        Current Resource Usage & Limits
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        
                        {{-- Accounts Usage --}}
                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-800">
                            <div class="flex items-center justify-between text-xs mb-2">
                                <span class="font-bold text-gray-600 dark:text-gray-400">Accounts</span>
                                <span class="font-extrabold text-gray-900 dark:text-white">
                                    {{ $usage['accounts']['used'] }} / {{ $usage['accounts']['unlimited'] ? 'Unlimited' : $usage['accounts']['max'] }}
                                </span>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-gray-700 h-2 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-500 {{ $usage['accounts']['percentage'] >= 100 ? 'bg-rose-500' : ($usage['accounts']['percentage'] >= 75 ? 'bg-amber-500' : 'bg-indigo-600') }}"
                                     style="width: {{ $usage['accounts']['unlimited'] ? 10 : $usage['accounts']['percentage'] }}%"></div>
                            </div>
                            <div class="flex items-center justify-between mt-2 text-[11px] text-gray-400 dark:text-gray-500">
                                <span>{{ $usage['accounts']['unlimited'] ? 'Unlimited' : ($usage['accounts']['percentage'] . '% used') }}</span>
                                @if(!$usage['accounts']['can_create'] && !$usage['accounts']['unlimited'])
                                    <span class="text-rose-500 font-bold">Limit reached</span>
                                @endif
                            </div>
                        </div>

                        {{-- Monthly Transactions Usage --}}
                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-800">
                            <div class="flex items-center justify-between text-xs mb-2">
                                <span class="font-bold text-gray-600 dark:text-gray-400">Transactions (This Month)</span>
                                <span class="font-extrabold text-gray-900 dark:text-white">
                                    {{ $usage['transactions']['used'] }} / {{ $usage['transactions']['unlimited'] ? 'Unlimited' : $usage['transactions']['max'] }}
                                </span>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-gray-700 h-2 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-500 {{ $usage['transactions']['percentage'] >= 100 ? 'bg-rose-500' : ($usage['transactions']['percentage'] >= 75 ? 'bg-amber-500' : 'bg-indigo-600') }}"
                                     style="width: {{ $usage['transactions']['unlimited'] ? 10 : $usage['transactions']['percentage'] }}%"></div>
                            </div>
                            <div class="flex items-center justify-between mt-2 text-[11px] text-gray-400 dark:text-gray-500">
                                <span>{{ $usage['transactions']['unlimited'] ? 'Unlimited' : ($usage['transactions']['percentage'] . '% used') }}</span>
                                @if(!$usage['transactions']['can_create'] && !$usage['transactions']['unlimited'])
                                    <span class="text-rose-500 font-bold">Limit reached</span>
                                @endif
                            </div>
                        </div>

                        {{-- Contacts Usage --}}
                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-800">
                            <div class="flex items-center justify-between text-xs mb-2">
                                <span class="font-bold text-gray-600 dark:text-gray-400">Debt/Loan Contacts</span>
                                <span class="font-extrabold text-gray-900 dark:text-white">
                                    {{ $usage['contacts']['used'] }} / {{ $usage['contacts']['unlimited'] ? 'Unlimited' : $usage['contacts']['max'] }}
                                </span>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-gray-700 h-2 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-500 {{ $usage['contacts']['percentage'] >= 100 ? 'bg-rose-500' : ($usage['contacts']['percentage'] >= 75 ? 'bg-amber-500' : 'bg-indigo-600') }}"
                                     style="width: {{ $usage['contacts']['unlimited'] ? 10 : $usage['contacts']['percentage'] }}%"></div>
                            </div>
                            <div class="flex items-center justify-between mt-2 text-[11px] text-gray-400 dark:text-gray-500">
                                <span>{{ $usage['contacts']['unlimited'] ? 'Unlimited' : ($usage['contacts']['percentage'] . '% used') }}</span>
                                @if(!$usage['contacts']['can_create'] && !$usage['contacts']['unlimited'])
                                    <span class="text-rose-500 font-bold">Limit reached</span>
                                @endif
                            </div>
                        </div>

                        {{-- Categories Usage --}}
                        <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-800">
                            <div class="flex items-center justify-between text-xs mb-2">
                                <span class="font-bold text-gray-600 dark:text-gray-400">Categories</span>
                                <span class="font-extrabold text-gray-900 dark:text-white">
                                    {{ $usage['categories']['used'] }} / {{ $usage['categories']['unlimited'] ? 'Unlimited' : $usage['categories']['max'] }}
                                </span>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-gray-700 h-2 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-500 {{ $usage['categories']['percentage'] >= 100 ? 'bg-rose-500' : ($usage['categories']['percentage'] >= 75 ? 'bg-amber-500' : 'bg-indigo-600') }}"
                                     style="width: {{ $usage['categories']['unlimited'] ? 10 : $usage['categories']['percentage'] }}%"></div>
                            </div>
                            <div class="flex items-center justify-between mt-2 text-[11px] text-gray-400 dark:text-gray-500">
                                <span>{{ $usage['categories']['unlimited'] ? 'Unlimited' : ($usage['categories']['percentage'] . '% used') }}</span>
                                @if(!$usage['categories']['can_create'] && !$usage['categories']['unlimited'])
                                    <span class="text-rose-500 font-bold">Limit reached</span>
                                @endif
                            </div>
                        </div>

                    </div>
                </div>

                {{-- Feature Badges --}}
                <div class="mt-6 pt-5 border-t border-gray-100 dark:border-gray-700/60 flex flex-wrap items-center gap-3 text-xs">
                    <span class="text-gray-500 dark:text-gray-400 font-semibold">Plan Capabilities:</span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg {{ $usage['features']['attachments'] ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-400 dark:text-gray-500' }}">
                        @if($usage['features']['attachments']) &check; Receipt Attachments @else &cross; No Attachments @endif
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg {{ $usage['features']['export_import'] ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-400 dark:text-gray-500' }}">
                        &check; Excel/CSV Portability
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg {{ $usage['features']['advanced_analytics'] ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-400 dark:text-gray-500' }}">
                        @if($usage['features']['advanced_analytics']) &check; Advanced Financial Analytics @else &cross; Basic Analytics @endif
                    </span>
                </div>
            </div>

            {{-- Plans Comparison Grid --}}
            <div id="plans-section" class="space-y-6">
                <div class="text-center max-w-2xl mx-auto">
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                        Choose the Plan That Fits Your Ambition
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-2">
                        Simple, transparent pricing. Upgrade requests are reviewed and approved directly by administrators.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8 items-stretch">
                    @foreach($plans as $plan)
                        @php
                            $isCurrent = $currentPlan->id === $plan->id;
                            $isRequested = $currentSubscription && $currentSubscription->requested_plan_id === $plan->id;
                        @endphp
                        <div class="rounded-3xl flex flex-col justify-between transition-all duration-200 relative
                            {{ $plan->is_popular 
                                ? 'bg-white dark:bg-gray-800/95 border-2 border-indigo-500 shadow-xl shadow-indigo-500/10 scale-102 z-10' 
                                : 'bg-white dark:bg-gray-800/80 border border-gray-200/80 dark:border-gray-700/80 shadow-sm hover:shadow-md' }}">
                            
                            @if($plan->is_popular)
                                <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 bg-gradient-to-r from-indigo-600 to-violet-600 text-white text-[11px] font-extrabold tracking-wider uppercase px-3.5 py-1 rounded-full shadow-md">
                                    Most Popular
                                </div>
                            @endif

                            <div class="p-6 sm:p-8">
                                <div class="flex items-center justify-between mb-4">
                                    <h3 class="text-xl font-extrabold text-gray-900 dark:text-white">
                                        {{ $plan->name }}
                                    </h3>
                                    @if($isCurrent)
                                        <span class="px-2.5 py-1 text-[11px] font-extrabold uppercase tracking-wider rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                            Current Active
                                        </span>
                                    @elseif($isRequested)
                                        <span class="px-2.5 py-1 text-[11px] font-extrabold uppercase tracking-wider rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                            Pending Approval
                                        </span>
                                    @endif
                                </div>

                                <div class="flex items-baseline gap-1 my-4">
                                    <span class="text-4xl sm:text-5xl font-black text-gray-900 dark:text-white">
                                        ৳ {{ $plan->isFree() ? '0' : number_format($plan->price, 2) }}
                                    </span>
                                    <span class="text-sm font-semibold text-gray-500 dark:text-gray-400">
                                        /{{ $plan->billing_interval }}
                                    </span>
                                </div>

                                <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 min-h-[3rem]">
                                    {{ $plan->description }}
                                </p>

                                {{-- Plan Limits Box --}}
                                <div class="my-6 p-4 rounded-2xl bg-gray-50 dark:bg-gray-900/60 border border-gray-100 dark:border-gray-800 space-y-2 text-xs">
                                    <div class="flex items-center justify-between">
                                        <span class="text-gray-500 dark:text-gray-400 font-medium">Bank/Cash Accounts</span>
                                        <span class="font-bold text-gray-900 dark:text-white">
                                            {{ $plan->isUnlimited('max_accounts') ? 'Unlimited' : $plan->max_accounts }}
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-gray-500 dark:text-gray-400 font-medium">Monthly Transactions</span>
                                        <span class="font-bold text-gray-900 dark:text-white">
                                            {{ $plan->isUnlimited('max_transactions_per_month') ? 'Unlimited' : number_format($plan->max_transactions_per_month) }}
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-gray-500 dark:text-gray-400 font-medium">Debt & Loan Contacts</span>
                                        <span class="font-bold text-gray-900 dark:text-white">
                                            {{ $plan->isUnlimited('max_contacts') ? 'Unlimited' : $plan->max_contacts }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Features Checklist --}}
                                <div class="space-y-3">
                                    <div class="text-[11px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">Features included</div>
                                    @if(is_array($plan->features))
                                        @foreach($plan->features as $feature)
                                            <div class="flex items-start gap-2.5 text-xs text-gray-700 dark:text-gray-300">
                                                <svg class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                                <span>{{ $feature }}</span>
                                            </div>
                                        @endforeach
                                    @endif
                                </div>
                            </div>

                            <div class="p-6 sm:p-8 pt-0">
                                @if($isCurrent)
                                    <button type="button" disabled class="w-full py-3 px-4 rounded-2xl bg-gray-100 dark:bg-gray-700/60 text-gray-400 dark:text-gray-500 font-bold text-xs sm:text-sm cursor-not-allowed">
                                        Current Active Plan
                                    </button>
                                @elseif($isRequested)
                                    <button type="button" disabled class="w-full py-3 px-4 rounded-2xl bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 font-bold text-xs sm:text-sm cursor-not-allowed">
                                        Upgrade Requested &bull; Pending
                                    </button>
                                @else
                                    <button type="button"
                                            @click="openUpgradeModal({{ json_encode($plan) }})"
                                            class="w-full py-3 px-4 rounded-2xl font-bold text-xs sm:text-sm transition-all duration-150 shadow-md
                                            {{ $plan->is_popular 
                                                ? 'bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white shadow-indigo-600/30' 
                                                : 'bg-gray-900 dark:bg-white text-white dark:text-gray-900 hover:bg-gray-800 dark:hover:bg-gray-100' }}">
                                        {{ $plan->isFree() ? 'Switch to Free' : 'Request ' . $plan->name }}
                                    </button>
                                @endif
                            </div>

                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Upgrade/Switch Request Modal (No payment method needed) --}}
        <div x-cloak x-show="confirmModalOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
                <div x-show="confirmModalOpen" x-transition.opacity class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" @click="confirmModalOpen = false"></div>

                <div x-show="confirmModalOpen" x-transition.scale.95 class="relative bg-white dark:bg-gray-800 rounded-3xl p-6 sm:p-8 text-left shadow-2xl transform transition-all sm:max-w-md w-full border border-gray-100 dark:border-gray-700">
                    <form method="POST" action="{{ route('subscription.change') }}">
                        @csrf
                        <input type="hidden" name="plan_id" :value="selectedPlan ? selectedPlan.id : ''">

                        <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700">
                            <h3 class="text-lg font-black text-gray-900 dark:text-white">
                                <span x-text="selectedPlan && selectedPlan.price > 0 ? 'Request Plan Upgrade' : 'Switch to Free Plan'"></span>
                            </h3>
                            <button type="button" @click="confirmModalOpen = false" class="text-gray-400 hover:text-gray-500 text-xl font-bold">&times;</button>
                        </div>

                        <div class="py-6 space-y-4">
                            <div class="p-4 rounded-2xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-100 dark:border-indigo-800">
                                <div class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">Target Plan Tier</div>
                                <div class="text-2xl font-black text-gray-900 dark:text-white mt-1" x-text="selectedPlan ? selectedPlan.name : ''"></div>
                                <div class="text-sm font-bold text-indigo-700 dark:text-indigo-300 mt-0.5">
                                    <span x-text="selectedPlan && selectedPlan.price > 0 ? '$' + Number(selectedPlan.price).toFixed(2) + ' / month' : 'Free'"></span>
                                </div>
                            </div>

                            <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed" x-show="selectedPlan && selectedPlan.price > 0">
                                Your upgrade request will be sent to the administrator for review and approval. Once approved, the new limits and features will be activated on your account.
                            </p>

                            <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed" x-show="selectedPlan && selectedPlan.price <= 0">
                                Switching to the Free plan will be applied immediately.
                            </p>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                            <button type="button" @click="confirmModalOpen = false" class="px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-semibold">
                                Cancel
                            </button>
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 hover:from-indigo-700 hover:to-violet-700 text-white text-xs font-bold shadow-md shadow-indigo-600/25">
                                <span x-text="selectedPlan && selectedPlan.price > 0 ? 'Submit Request for Approval' : 'Confirm Switch to Free'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Cancel Subscription Confirmation Modal --}}
        <div x-cloak x-show="cancelModalOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
                <div x-show="cancelModalOpen" x-transition.opacity class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" @click="cancelModalOpen = false"></div>

                <div x-show="cancelModalOpen" x-transition.scale.95 class="relative bg-white dark:bg-gray-800 rounded-3xl p-6 sm:p-8 text-left shadow-2xl sm:max-w-md w-full border border-gray-100 dark:border-gray-700">
                    <form method="POST" action="{{ route('subscription.cancel') }}">
                        @csrf
                        <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700">
                            <h3 class="text-lg font-black text-rose-600 dark:text-rose-400">
                                Cancel Subscription?
                            </h3>
                            <button type="button" @click="cancelModalOpen = false" class="text-gray-400 hover:text-gray-500 text-xl font-bold">&times;</button>
                        </div>

                        <div class="py-5 space-y-3 text-xs sm:text-sm text-gray-600 dark:text-gray-300">
                            <p>
                                Are you sure you want to cancel your <strong>{{ $currentPlan->name }}</strong> subscription?
                            </p>
                            <p class="text-gray-500 dark:text-gray-400 text-xs">
                                You will retain full access to all features until the end of your current period. Afterwards, your account will revert to the Free tier.
                            </p>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                            <button type="button" @click="cancelModalOpen = false" class="px-4 py-2.5 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-semibold">
                                Keep My Plan
                            </button>
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-md shadow-rose-600/20">
                                Yes, Cancel Subscription
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>