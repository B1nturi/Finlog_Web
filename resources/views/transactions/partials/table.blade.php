{{-- === TRANSACTIONS LIST (DESKTOP TABLE + MOBILE CARDS) === --}}
<div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700/80 rounded-2xl shadow-sm overflow-hidden">

    {{-- Desktop Table View --}}
    <div class="hidden md:block overflow-x-auto">
        <table id="transactions-table" class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50/80 dark:bg-gray-900/40">
                <tr>
                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Type</th>
                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Account(s)</th>
                    <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Category & Notes</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Debit (Dr)</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Credit (Cr)</th>
                    <th scope="col" class="px-6 py-3.5 text-right text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 bg-white dark:bg-gray-800">
                @forelse ($transactions as $tx)
                    @php
                        $typeName = $tx->transactionType->name ?? '';
                        $operation = $tx->transactionType->operation ?? '';

                        if ($typeName === 'Income') {
                            $badgeBg    = 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800';
                            $amountColor = 'text-emerald-600 dark:text-emerald-400';
                            $sign = '+';
                        } elseif ($typeName === 'Expense') {
                            $badgeBg    = 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-200 dark:border-rose-800';
                            $amountColor = 'text-rose-600 dark:text-rose-400';
                            $sign = '-';
                        } elseif ($typeName === 'Transfer') {
                            $badgeBg    = 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300 border border-sky-200 dark:border-sky-800';
                            $amountColor = 'text-sky-600 dark:text-sky-400';
                            $sign = '⇄';
                        } elseif (in_array($typeName, ['Borrow', 'Collect'])) {
                            $badgeBg    = 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200 dark:border-amber-800';
                            $amountColor = 'text-amber-600 dark:text-amber-400';
                            $sign = '+';
                        } else { // Lend, Repay
                            $badgeBg    = 'bg-purple-50 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300 border border-purple-200 dark:border-purple-800';
                            $amountColor = 'text-purple-600 dark:text-purple-400';
                            $sign = '-';
                        }
                    @endphp
                    <tr class="hover:bg-gray-50/75 dark:hover:bg-gray-700/20 transition duration-150 group">
                        {{-- Date --}}
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100 font-medium">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full {{ $operation === 'add' ? 'bg-emerald-500' : ($operation === 'subtract' ? 'bg-rose-500' : 'bg-sky-500') }}"></span>
                                <span>{{ \Carbon\Carbon::parse($tx->transaction_date)->format('M d, Y') }}</span>
                            </div>
                        </td>

                        {{-- Type Badge --}}
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold {{ $badgeBg }}">
                                {{ $typeName }}
                            </span>
                        </td>

                        {{-- Account(s) --}}
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 dark:text-gray-300">
                            @if($tx->toAccount)
                                <div class="flex items-center gap-1.5 font-medium">
                                    <span class="text-gray-900 dark:text-gray-100 font-semibold">{{ $tx->account->name ?? 'N/A' }}</span>
                                    <svg class="w-4 h-4 text-sky-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                                    </svg>
                                    <span class="text-gray-900 dark:text-gray-100 font-semibold">{{ $tx->toAccount->name }}</span>
                                </div>
                            @else
                                <div class="flex items-center gap-1.5 font-medium">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                    </svg>
                                    <span>{{ $tx->account->name ?? 'N/A' }}</span>
                                </div>
                            @endif
                        </td>

                        {{-- Category & Notes --}}
                        <td class="px-6 py-4 text-sm">
                            <div class="space-y-1">
                                @if($tx->category)
                                    <div class="inline-flex items-center gap-1 font-semibold text-gray-900 dark:text-gray-100">
                                        <span>{{ $tx->category->name }}</span>
                                    </div>
                                @elseif($tx->transactionType?->name === 'Transfer')
                                    <div class="inline-flex items-center gap-1 text-xs font-semibold px-2 py-0.5 rounded bg-sky-100 dark:bg-sky-900/60 text-sky-800 dark:text-sky-300">
                                        <span>Transfer</span>
                                    </div>
                                @else
                                    <span class="text-gray-400 italic text-xs">Uncategorized</span>
                                @endif

                                @if($tx->notes)
                                    <div class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1">
                                        <svg class="w-3 h-3 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"></path>
                                        </svg>
                                        <span class="truncate max-w-xs">{{ $tx->notes }}</span>
                                    </div>
                                @endif

                                @if($tx->attachment)
                                    <div class="pt-0.5">
                                        <a href="{{ route('transactions.attachment', $tx) }}" target="_blank" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900 border border-indigo-200 dark:border-indigo-800 transition" title="View / Download Attachment">
                                            <svg class="w-3 h-3 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path>
                                            </svg>
                                            <span>Receipt</span>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </td>

                        {{-- Debit --}}
                        <td class="px-4 py-4 whitespace-nowrap text-right">
                            @if((float) $tx->debit > 0)
                                <span class="text-sm font-black tracking-tight text-rose-600 dark:text-rose-400">
                                    ৳{{ number_format($tx->debit, 2) }}
                                </span>
                            @else
                                <span class="text-xs text-gray-400 dark:text-gray-500">-</span>
                            @endif
                        </td>

                        {{-- Credit --}}
                        <td class="px-4 py-4 whitespace-nowrap text-right">
                            @if((float) $tx->credit > 0)
                                <span class="text-sm font-black tracking-tight text-emerald-600 dark:text-emerald-400">
                                    ৳{{ number_format($tx->credit, 2) }}
                                </span>
                            @else
                                <span class="text-xs text-gray-400 dark:text-gray-500">-</span>
                            @endif
                        </td>

                        {{-- Actions --}}
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <div class="flex items-center justify-end gap-2">
                                <button
                                    type="button"
                                    @click="openEditModal(@js($tx))"
                                    class="p-1.5 text-gray-500 hover:text-indigo-600 dark:text-gray-400 dark:hover:text-indigo-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition"
                                    title="Edit Transaction">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                    </svg>
                                </button>

                                <form id="delete-form-{{ $tx->id }}" action="{{ route('transactions.destroy', $tx->id) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="button"
                                        @click="confirmDelete('delete-form-{{ $tx->id }}', '{{ $typeName }} (৳{{ number_format($tx->amount, 2) }})')"
                                        class="p-1.5 text-gray-500 hover:text-red-600 dark:text-gray-400 dark:hover:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 rounded-lg transition"
                                        title="Delete Transaction">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-16 text-center">
                            <div class="max-w-sm mx-auto flex flex-col items-center">
                                <div class="w-14 h-14 rounded-2xl bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-gray-400 mb-3">
                                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                </div>
                                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">No transactions found</h3>
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">No records match your selected filters or date range.</p>
                                <div class="mt-4 flex gap-2">
                                    <a href="{{ route('transactions.index') }}" class="px-3.5 py-2 text-xs font-semibold text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 rounded-xl transition">
                                        Reset Filters
                                    </a>
                                    <button type="button" @click="$dispatch('open-modal', 'create-transaction-modal')" class="px-3.5 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl transition">
                                        + Add Transaction
                                    </button>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Card View --}}
    <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/60">
        @forelse ($transactions as $tx)
            @php
                $typeName = $tx->transactionType->name ?? '';
                $operation = $tx->transactionType->operation ?? '';

                if ($typeName === 'Income') {
                    $badgeBg    = 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800';
                    $amountColor = 'text-emerald-600 dark:text-emerald-400';
                    $sign = '+';
                } elseif ($typeName === 'Expense') {
                    $badgeBg    = 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-200 dark:border-rose-800';
                    $amountColor = 'text-rose-600 dark:text-rose-400';
                    $sign = '-';
                } elseif ($typeName === 'Transfer') {
                    $badgeBg    = 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300 border border-sky-200 dark:border-sky-800';
                    $amountColor = 'text-sky-600 dark:text-sky-400';
                    $sign = '⇄';
                } else {
                    $badgeBg    = 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200 dark:border-amber-800';
                    $amountColor = 'text-amber-600 dark:text-amber-400';
                    $sign = $operation === 'add' ? '+' : '-';
                }
            @endphp
            <div class="p-4 space-y-3">
                {{-- Top: Date + Badge --}}
                <div class="flex items-center justify-between">
                    <div class="text-xs text-gray-500 dark:text-gray-400 font-medium">
                        {{ \Carbon\Carbon::parse($tx->transaction_date)->format('M d, Y') }}
                    </div>
                    <span class="px-2 py-0.5 rounded-lg text-xs font-semibold {{ $badgeBg }}">
                        {{ $typeName }}
                    </span>
                </div>

                {{-- Middle: Category & Amount --}}
                <div class="flex items-center justify-between">
                    <div>
                        <h4 class="font-bold text-gray-900 dark:text-gray-100 text-sm">
                            {{ $tx->category->name ?? ($tx->transactionType?->name === 'Transfer' ? 'Transfer' : 'Uncategorized') }}
                        </h4>
                        @if($tx->notes)
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 line-clamp-1">{{ $tx->notes }}</p>
                        @endif
                        @if($tx->attachment)
                            <div class="mt-1">
                                <a href="{{ route('transactions.attachment', $tx) }}" target="_blank" class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                                    <svg class="w-3 h-3 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path>
                                    </svg>
                                    <span>Receipt</span>
                                </a>
                            </div>
                        @endif
                    </div>
                    <div class="text-right">
                        @if((float) $tx->credit > 0)
                            <div class="text-base font-black tracking-tight text-emerald-600 dark:text-emerald-400">
                                +৳{{ number_format($tx->credit, 2) }}
                            </div>
                            <span class="text-[10px] uppercase font-bold tracking-wider text-emerald-600 dark:text-emerald-400">Credit</span>
                        @else
                            <div class="text-base font-black tracking-tight text-rose-600 dark:text-rose-400">
                                -৳{{ number_format($tx->debit, 2) }}
                            </div>
                            <span class="text-[10px] uppercase font-bold tracking-wider text-rose-600 dark:text-rose-400">Debit</span>
                        @endif
                    </div>
                </div>

                {{-- Bottom: Account + Actions --}}
                <div class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-700/50 text-xs text-gray-500">
                    <div>
                        @if($tx->toAccount)
                            <span>{{ $tx->account->name }} ➔ {{ $tx->toAccount->name }}</span>
                        @else
                            <span>Account: <b class="text-gray-700 dark:text-gray-300">{{ $tx->account->name ?? 'N/A' }}</b></span>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" @click="openEditModal(@js($tx))" class="px-3 py-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400 bg-indigo-50/70 dark:bg-indigo-950/50 rounded-lg">
                            Edit
                        </button>
                        <button type="button" @click="confirmDelete('delete-form-{{ $tx->id }}', '{{ $typeName }} (৳{{ number_format($tx->amount, 2) }})')" class="px-3 py-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400 bg-rose-50/70 dark:bg-rose-950/50 rounded-lg">
                            Delete
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="p-8 text-center text-sm text-gray-500">
                No transactions found matching your criteria.
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($transactions->hasPages())
        <div class="px-6 py-4 bg-gray-50/80 dark:bg-gray-900/40 border-t border-gray-200 dark:border-gray-700">
            {{ $transactions->links() }}
        </div>
    @endif
</div>
