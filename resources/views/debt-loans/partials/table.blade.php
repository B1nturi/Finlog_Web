{{-- ==================== DEBT & LOANS DESKTOP TABLE & MOBILE CARDS ==================== --}}
<div class="bg-white dark:bg-gray-800/90 rounded-2xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm overflow-hidden">

    {{-- Desktop Table View (hidden on mobile) --}}
    <div class="hidden md:block overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-left text-sm">
            <thead class="bg-gray-50/75 dark:bg-gray-900/50 text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                <tr>
                    <th class="px-6 py-3.5">Date</th>
                    <th class="px-6 py-3.5">Type</th>
                    <th class="px-6 py-3.5">Contact</th>
                    <th class="px-6 py-3.5">Account</th>
                    <th class="px-6 py-3.5">Notes & Receipt</th>
                    <th class="px-4 py-3.5 text-right">Debit (Dr)</th>
                    <th class="px-4 py-3.5 text-right">Credit (Cr)</th>
                    <th class="px-6 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300">
                @forelse($transactions as $tx)
                    @php
                        $typeName = $tx->transactionType?->name;
                        // Determine badge styling and amount direction:
                        // Borrow: Money added to account (Inflow +), Liability
                        // Lend: Money removed from account (Outflow -), Asset/Receivable
                        // Repay: Money removed from account (Outflow -), Settles Liability
                        // Collect: Money added to account (Inflow +), Settles Receivable
                        $isInflow = in_array($typeName, ['Borrow', 'Collect']);
                    @endphp
                    <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-700/30 transition duration-150">
                        
                        {{-- Date --}}
                        <td class="px-6 py-4 whitespace-nowrap text-xs font-semibold text-gray-900 dark:text-gray-100">
                            {{ \Carbon\Carbon::parse($tx->transaction_date)->format('M d, Y') }}
                        </td>

                        {{-- Type Badge --}}
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($typeName === 'Borrow')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-xs font-bold bg-amber-500/10 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60">
                                    <svg class="w-3 h-3 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path></svg>
                                    <span>Borrow</span>
                                </span>
                            @elseif($typeName === 'Lend')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-xs font-bold bg-purple-500/10 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-800/60">
                                    <svg class="w-3 h-3 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18"></path></svg>
                                    <span>Lend</span>
                                </span>
                            @elseif($typeName === 'Repay')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-xs font-bold bg-blue-500/10 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60">
                                    <svg class="w-3 h-3 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                    <span>Repay</span>
                                </span>
                            @elseif($typeName === 'Collect')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-xs font-bold bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60">
                                    <svg class="w-3 h-3 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                    <span>Collect</span>
                                </span>
                            @else
                                <span class="text-xs font-medium text-gray-500">{{ $typeName }}</span>
                            @endif
                        </td>

                        {{-- Contact --}}
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($tx->contact)
                                <div class="inline-flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-amber-100 dark:bg-amber-950/80 text-amber-700 dark:text-amber-300 font-bold text-xs flex items-center justify-center">
                                        {{ strtoupper(substr($tx->contact->name, 0, 1)) }}
                                    </div>
                                    <span class="font-bold text-gray-900 dark:text-gray-100 text-xs">
                                        {{ $tx->contact->name }}
                                    </span>
                                </div>
                            @else
                                <span class="text-xs text-gray-400 italic">No contact</span>
                            @endif
                        </td>

                        {{-- Account --}}
                        <td class="px-6 py-4 whitespace-nowrap text-xs">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200 font-semibold text-[11px]">
                                {{ $tx->account->name }}
                            </span>
                        </td>

                        {{-- Notes & Receipt --}}
                        <td class="px-6 py-4 text-xs">
                            <div class="space-y-1">
                                @if($tx->notes)
                                    <div class="text-gray-600 dark:text-gray-300 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"></path>
                                        </svg>
                                        <span class="truncate max-w-xs">{{ $tx->notes }}</span>
                                    </div>
                                @endif

                                @if($tx->attachment)
                                    <div>
                                        <a href="{{ route('debt-loans.attachment', $tx) }}" target="_blank" class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 hover:bg-amber-100 transition">
                                            <svg class="w-3 h-3 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path>
                                            </svg>
                                            <span>Receipt</span>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </td>

                        {{-- Debit --}}
                        <td class="px-4 py-4 whitespace-nowrap text-right font-black text-sm">
                            @if((float) $tx->debit > 0)
                                <span class="text-rose-600 dark:text-rose-400">৳{{ number_format($tx->debit, 2) }}</span>
                            @else
                                <span class="text-xs text-gray-400 dark:text-gray-500 font-normal">-</span>
                            @endif
                        </td>

                        {{-- Credit --}}
                        <td class="px-4 py-4 whitespace-nowrap text-right font-black text-sm">
                            @if((float) $tx->credit > 0)
                                <span class="text-emerald-600 dark:text-emerald-400">৳{{ number_format($tx->credit, 2) }}</span>
                            @else
                                <span class="text-xs text-gray-400 dark:text-gray-500 font-normal">-</span>
                            @endif
                        </td>

                        {{-- Actions --}}
                        <td class="px-6 py-4 whitespace-nowrap text-right text-xs font-medium">
                            <div class="flex items-center justify-end gap-2">
                                <button
                                    type="button"
                                    @click="openEditModal(@js($tx))"
                                    class="p-1.5 rounded-lg text-gray-500 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-950/40 transition"
                                    title="Edit Entry">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                </button>

                                <form method="POST" action="{{ route('debt-loans.destroy', $tx) }}" onsubmit="return confirm('Delete this debt/loan transaction? Account balance will adjust automatically.')" class="inline-block">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="p-1.5 rounded-lg text-gray-500 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition"
                                        title="Delete Entry">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </form>
                            </div>
                        </td>

                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500 text-xs">
                            <div class="flex flex-col items-center justify-center gap-2">
                                <svg class="w-8 h-8 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                                </svg>
                                <p class="font-semibold text-sm text-gray-600 dark:text-gray-400">No debt or loan records found</p>
                                <p class="text-xs text-gray-400">Try adjusting your filters or record a new entry.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Responsive Card View (visible only on mobile) --}}
    <div class="block md:hidden divide-y divide-gray-100 dark:divide-gray-700/60">
        @forelse($transactions as $tx)
            @php
                $typeName = $tx->transactionType?->name;
                $isInflow = in_array($typeName, ['Borrow', 'Collect']);
            @endphp
            <div class="p-4 space-y-3 hover:bg-gray-50/50 dark:hover:bg-gray-700/20 transition">
                
                {{-- Top: Contact & Type Badge --}}
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-amber-100 dark:bg-amber-950/80 text-amber-700 dark:text-amber-300 font-bold text-xs flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($tx->contact?->name ?? '?', 0, 1)) }}
                        </div>
                        <div>
                            <div class="font-bold text-gray-900 dark:text-gray-100 text-sm">
                                {{ $tx->contact?->name ?? 'Unknown Contact' }}
                            </div>
                            <div class="text-[11px] text-gray-500 dark:text-gray-400">
                                {{ \Carbon\Carbon::parse($tx->transaction_date)->format('M d, Y') }} • {{ $tx->account->name }}
                            </div>
                        </div>
                    </div>

                    {{-- Type Pill --}}
                    <div>
                        @if($typeName === 'Borrow')
                            <span class="px-2 py-0.5 rounded-lg text-[11px] font-bold bg-amber-100 dark:bg-amber-950/70 text-amber-700 dark:text-amber-300">Borrow</span>
                        @elseif($typeName === 'Lend')
                            <span class="px-2 py-0.5 rounded-lg text-[11px] font-bold bg-purple-100 dark:bg-purple-950/70 text-purple-700 dark:text-purple-300">Lend</span>
                        @elseif($typeName === 'Repay')
                            <span class="px-2 py-0.5 rounded-lg text-[11px] font-bold bg-blue-100 dark:bg-blue-950/70 text-blue-700 dark:text-blue-300">Repay</span>
                        @elseif($typeName === 'Collect')
                            <span class="px-2 py-0.5 rounded-lg text-[11px] font-bold bg-emerald-100 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300">Collect</span>
                        @endif
                    </div>
                </div>

                {{-- Middle: Notes & Amount --}}
                <div class="flex items-center justify-between pt-1">
                    <div class="min-w-0 pr-2">
                        @if($tx->notes)
                            <p class="text-xs text-gray-500 dark:text-gray-400 line-clamp-1">{{ $tx->notes }}</p>
                        @endif
                        @if($tx->attachment)
                            <a href="{{ route('debt-loans.attachment', $tx) }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-600 dark:text-amber-400 hover:underline mt-0.5">
                                [Receipt Attached]
                            </a>
                        @endif
                    </div>

                    <div class="text-right">
                        @if((float) $tx->credit > 0)
                            <div class="font-black text-base text-emerald-600 dark:text-emerald-400">
                                +৳{{ number_format($tx->credit, 2) }}
                            </div>
                            <span class="text-[10px] uppercase font-bold tracking-wider text-emerald-600 dark:text-emerald-400">Credit</span>
                        @else
                            <div class="font-black text-base text-rose-600 dark:text-rose-400">
                                -৳{{ number_format($tx->debit, 2) }}
                            </div>
                            <span class="text-[10px] uppercase font-bold tracking-wider text-rose-600 dark:text-rose-400">Debit</span>
                        @endif
                    </div>
                </div>

                {{-- Bottom Action Row --}}
                <div class="flex items-center justify-end gap-3 pt-2 border-t border-gray-100 dark:border-gray-700/50">
                    <button
                        type="button"
                        @click="openEditModal(@js($tx))"
                        class="text-xs font-semibold text-amber-600 dark:text-amber-400 hover:underline">
                        Edit
                    </button>
                    <form method="POST" action="{{ route('debt-loans.destroy', $tx) }}" onsubmit="return confirm('Delete this debt/loan transaction?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline">
                            Delete
                        </button>
                    </form>
                </div>

            </div>
        @empty
            <div class="p-8 text-center text-gray-400 text-xs">
                No debt or loan transactions recorded.
            </div>
        @endforelse
    </div>

    {{-- Pagination Bar --}}
    @if($transactions->hasPages())
        <div class="p-4 border-t border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/40">
            {{ $transactions->links() }}
        </div>
    @endif

</div>
