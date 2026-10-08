<x-app-layout>
    <div x-data="{
        approveModalOpen: false,
        rejectModalOpen: false,
        assignModalOpen: false,
        selectedSub: null,
        selectedUser: null,
        openApprove(sub) {
            this.selectedSub = sub;
            this.approveModalOpen = true;
        },
        openReject(sub) {
            this.selectedSub = sub;
            this.rejectModalOpen = true;
        },
        openAssign(user, currentPlanId) {
            this.selectedUser = user;
            this.assignModalOpen = true;
        }
    }">
        <x-slot name="header">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                            Super Admin
                        </span>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                            Subscription Approval & Management
                        </h1>
                    </div>
                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Review customer plan upgrade requests, approve subscriptions, and manage user tiers.
                    </p>
                </div>
            </div>
        </x-slot>

        <div class="space-y-6">
            {{-- KPI Stats Bar --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                {{-- Pending Approvals --}}
                <div class="p-5 rounded-2xl bg-white dark:bg-gray-800/90 border {{ $stats['pending_count'] > 0 ? 'border-amber-300 dark:border-amber-700/80 bg-amber-50/20' : 'border-gray-200/80 dark:border-gray-700/80' }} shadow-sm">
                    <div class="flex items-center justify-between text-xs mb-2">
                        <span class="font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Pending Approvals</span>
                        @if($stats['pending_count'] > 0)
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
                        @endif
                    </div>
                    <div class="text-3xl font-black {{ $stats['pending_count'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-900 dark:text-white' }}">
                        {{ $stats['pending_count'] }}
                    </div>
                    <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1">Requires admin review</p>
                </div>

                {{-- Active Subscriptions --}}
                <div class="p-5 rounded-2xl bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 shadow-sm">
                    <span class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Active Subscriptions</span>
                    <div class="text-3xl font-black text-emerald-600 dark:text-emerald-400 mt-2">
                        {{ $stats['active_count'] }}
                    </div>
                    <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1">Currently operating</p>
                </div>

                {{-- Paid Tiers --}}
                <div class="p-5 rounded-2xl bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 shadow-sm">
                    <span class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Paid Subscribers</span>
                    <div class="text-3xl font-black text-indigo-600 dark:text-indigo-400 mt-2">
                        {{ $stats['paid_count'] }}
                    </div>
                    <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1">Pro & Enterprise active</p>
                </div>

                {{-- Total Registered Users --}}
                <div class="p-5 rounded-2xl bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 shadow-sm">
                    <span class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Total Registered Users</span>
                    <div class="text-3xl font-black text-gray-900 dark:text-white mt-2">
                        {{ $stats['total_users'] }}
                    </div>
                    <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-1">All accounts</p>
                </div>
            </div>

            {{-- Filter Tabs & Search Bar --}}
            <div class="bg-white dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/80 rounded-3xl p-4 sm:p-6 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    {{-- Tabs --}}
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0">
                        <a href="{{ route('admin.subscriptions.index', ['tab' => 'all', 'search' => $search]) }}"
                           class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $tab === 'all' ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                            All
                        </a>
                        <a href="{{ route('admin.subscriptions.index', ['tab' => 'pending', 'search' => $search]) }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $tab === 'pending' ? 'bg-amber-600 text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                            <span>Pending</span>
                            @if($stats['pending_count'] > 0)
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $tab === 'pending' ? 'bg-white text-amber-600' : 'bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300' }}">
                                    {{ $stats['pending_count'] }}
                                </span>
                            @endif
                        </a>
                        <a href="{{ route('admin.subscriptions.index', ['tab' => 'active', 'search' => $search]) }}"
                           class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $tab === 'active' ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                            Active
                        </a>
                        <a href="{{ route('admin.subscriptions.index', ['tab' => 'rejected', 'search' => $search]) }}"
                           class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $tab === 'rejected' ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                            Rejected
                        </a>
                        <a href="{{ route('admin.subscriptions.index', ['tab' => 'canceled', 'search' => $search]) }}"
                           class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $tab === 'canceled' ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700' }}">
                            Canceled
                        </a>
                    </div>

                    {{-- Search Input --}}
                    <form method="GET" action="{{ route('admin.subscriptions.index') }}" class="flex items-center gap-2">
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        <div class="relative w-full sm:w-64">
                            <input type="text" name="search" value="{{ $search }}" placeholder="Search user name or email..."
                                   class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white pl-8 pr-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                            <svg class="w-4 h-4 text-gray-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        @if($search)
                            <a href="{{ route('admin.subscriptions.index', ['tab' => $tab]) }}" class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">Clear</a>
                        @endif
                    </form>
                </div>

                {{-- Subscriptions Table --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-gray-100 dark:border-gray-700/60 text-gray-400 dark:text-gray-500 uppercase tracking-wider">
                                <th class="py-3 px-3">Subscriber</th>
                                <th class="py-3 px-3">Current Plan</th>
                                <th class="py-3 px-3">Requested Plan</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 px-3">Approved By / Date</th>
                                <th class="py-3 px-3 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($subscriptions as $sub)
                                <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-900/40 transition">
                                    {{-- Subscriber --}}
                                    <td class="py-3.5 px-3">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-7 h-7 rounded-lg bg-indigo-100 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 font-bold text-xs flex items-center justify-center shrink-0">
                                                {{ strtoupper(substr($sub->user->name ?? 'U', 0, 2)) }}
                                            </div>
                                            <div>
                                                <div class="font-bold text-gray-900 dark:text-white">{{ $sub->user->name ?? 'Unknown' }}</div>
                                                <div class="text-[11px] text-gray-400 dark:text-gray-500">{{ $sub->user->email ?? '' }}</div>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Current Plan --}}
                                    <td class="py-3.5 px-3">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-bold
                                            {{ $sub->plan->slug === 'enterprise' ? 'bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300' : ($sub->plan->slug === 'pro' ? 'bg-indigo-100 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300') }}">
                                            {{ $sub->plan->name ?? 'None' }}
                                        </span>
                                    </td>

                                    {{-- Requested Plan --}}
                                    <td class="py-3.5 px-3">
                                        @if($sub->requestedPlan)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg font-extrabold bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-300 dark:border-amber-700/60">
                                                <span>&uarr; {{ $sub->requestedPlan->name }}</span>
                                                <span class="text-[10px] uppercase font-bold">(Pending)</span>
                                            </span>
                                        @else
                                            <span class="text-gray-400 dark:text-gray-500">&mdash;</span>
                                        @endif
                                    </td>

                                    {{-- Status --}}
                                    <td class="py-3.5 px-3">
                                        @if($sub->isPending())
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300">
                                                Pending Approval
                                            </span>
                                        @elseif($sub->status === 'active')
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300">
                                                Active
                                            </span>
                                        @elseif($sub->status === 'rejected')
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300">
                                                Rejected
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300">
                                                {{ ucfirst($sub->status) }}
                                            </span>
                                        @endif
                                    </td>

                                    {{-- Approved By / Date --}}
                                    <td class="py-3.5 px-3 text-gray-500 dark:text-gray-400">
                                        @if($sub->approved_at)
                                            <div>{{ $sub->approved_at->format('M d, Y') }}</div>
                                            <div class="text-[10px] text-gray-400">By {{ $sub->approver->name ?? 'System' }}</div>
                                        @else
                                            <span class="text-gray-400 dark:text-gray-600">&mdash;</span>
                                        @endif
                                    </td>

                                    {{-- Actions --}}
                                    <td class="py-3.5 px-3 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            @if($sub->isPending())
                                                {{-- Quick Approve Button --}}
                                                <button type="button" @click="openApprove(@js($sub))"
                                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition">
                                                    Approve
                                                </button>
                                                {{-- Quick Reject Button --}}
                                                <button type="button" @click="openReject(@js($sub))"
                                                        class="px-3 py-1.5 rounded-lg border border-rose-300 dark:border-rose-700 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 font-bold text-xs transition">
                                                    Reject
                                                </button>
                                            @endif

                                            {{-- Manually Assign / Change Plan --}}
                                            <button type="button" @click="openAssign(@js($sub->user), {{ $sub->plan_id }})"
                                                    class="px-3 py-1.5 rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 font-semibold text-xs transition">
                                                Assign Plan
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-gray-400 dark:text-gray-500">
                                        No subscription records found matching your filters.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination Links --}}
                @if($subscriptions->hasPages())
                    <div class="pt-4 border-t border-gray-100 dark:border-gray-700/60">
                        {{ $subscriptions->links() }}
                    </div>
                @endif
            </div>
        </div>

        {{-- Approve Confirmation Modal --}}
        <div x-cloak x-show="approveModalOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
                <div x-show="approveModalOpen" x-transition.opacity class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" @click="approveModalOpen = false"></div>

                <div x-show="approveModalOpen" x-transition.scale.95 class="relative bg-white dark:bg-gray-800 rounded-3xl p-6 sm:p-8 text-left shadow-2xl sm:max-w-md w-full border border-gray-100 dark:border-gray-700">
                    <form method="POST" :action="'{{ url('/admin/subscriptions') }}/' + (selectedSub ? selectedSub.id : '') + '/approve'">
                        @csrf
                        <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700">
                            <h3 class="text-lg font-black text-emerald-600 dark:text-emerald-400">
                                Approve Subscription
                            </h3>
                            <button type="button" @click="approveModalOpen = false" class="text-gray-400 text-xl font-bold">&times;</button>
                        </div>

                        <div class="py-5 space-y-4 text-xs sm:text-sm">
                            <p class="text-gray-600 dark:text-gray-300">
                                You are approving the subscription request for <strong class="text-gray-900 dark:text-white" x-text="selectedSub && selectedSub.user ? selectedSub.user.name : ''"></strong>.
                            </p>
                            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800">
                                <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-300">Plan to Activate:</span>
                                <div class="text-xl font-black text-gray-900 dark:text-white mt-0.5" x-text="selectedSub && selectedSub.requested_plan ? selectedSub.requested_plan.name : (selectedSub && selectedSub.plan ? selectedSub.plan.name : '')"></div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Admin Notes (Optional)</label>
                                <textarea name="admin_notes" rows="2" placeholder="e.g. Approved via bank transfer or direct confirmation" class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                            <button type="button" @click="approveModalOpen = false" class="px-4 py-2 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-xs font-semibold">
                                Cancel
                            </button>
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-600/20">
                                Confirm & Activate Plan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Reject Confirmation Modal --}}
        <div x-cloak x-show="rejectModalOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
                <div x-show="rejectModalOpen" x-transition.opacity class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" @click="rejectModalOpen = false"></div>

                <div x-show="rejectModalOpen" x-transition.scale.95 class="relative bg-white dark:bg-gray-800 rounded-3xl p-6 sm:p-8 text-left shadow-2xl sm:max-w-md w-full border border-gray-100 dark:border-gray-700">
                    <form method="POST" :action="'{{ url('/admin/subscriptions') }}/' + (selectedSub ? selectedSub.id : '') + '/reject'">
                        @csrf
                        <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700">
                            <h3 class="text-lg font-black text-rose-600 dark:text-rose-400">
                                Reject Subscription Request
                            </h3>
                            <button type="button" @click="rejectModalOpen = false" class="text-gray-400 text-xl font-bold">&times;</button>
                        </div>

                        <div class="py-5 space-y-4 text-xs sm:text-sm">
                            <p class="text-gray-600 dark:text-gray-300">
                                Reject the pending upgrade request for <strong class="text-gray-900 dark:text-white" x-text="selectedSub && selectedSub.user ? selectedSub.user.name : ''"></strong>.
                            </p>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Reason for Rejection</label>
                                <textarea name="admin_notes" rows="3" placeholder="Reason communicated to user or internal records..." class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                            <button type="button" @click="rejectModalOpen = false" class="px-4 py-2 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-xs font-semibold">
                                Cancel
                            </button>
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-md shadow-rose-600/20">
                                Confirm Rejection
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Manually Assign Plan Modal --}}
        <div x-cloak x-show="assignModalOpen" class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen p-4 text-center sm:p-0">
                <div x-show="assignModalOpen" x-transition.opacity class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" @click="assignModalOpen = false"></div>

                <div x-show="assignModalOpen" x-transition.scale.95 class="relative bg-white dark:bg-gray-800 rounded-3xl p-6 sm:p-8 text-left shadow-2xl sm:max-w-md w-full border border-gray-100 dark:border-gray-700">
                    <form method="POST" :action="'{{ url('/admin/users') }}/' + (selectedUser ? selectedUser.id : '') + '/assign-plan'">
                        @csrf
                        <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700">
                            <h3 class="text-lg font-black text-gray-900 dark:text-white">
                                Assign Plan to User
                            </h3>
                            <button type="button" @click="assignModalOpen = false" class="text-gray-400 text-xl font-bold">&times;</button>
                        </div>

                        <div class="py-5 space-y-4 text-xs sm:text-sm">
                            <p class="text-gray-600 dark:text-gray-300">
                                Target user: <strong class="text-gray-900 dark:text-white" x-text="selectedUser ? selectedUser.name + ' (' + selectedUser.email + ')' : ''"></strong>
                            </p>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Select Plan Tier</label>
                                <select name="plan_id" class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                    @foreach($plans as $plan)
                                        <option value="{{ $plan->id }}">{{ $plan->name }} ({{ $plan->isFree() ? 'Free' : '৳ ' . number_format($plan->price, 2) . '/' . $plan->billing_interval }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">Admin Notes</label>
                                <input type="text" name="admin_notes" placeholder="e.g. VIP client / complimentary upgrade" class="w-full text-xs rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                            <button type="button" @click="assignModalOpen = false" class="px-4 py-2 rounded-xl border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-xs font-semibold">
                                Cancel
                            </button>
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md shadow-indigo-600/20">
                                Assign Plan Directly
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>