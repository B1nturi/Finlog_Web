<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Finlog') }} - Modern Financial Management</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-gray-900 dark:text-gray-100 bg-gray-50/75 dark:bg-gray-950 selection:bg-indigo-500 selection:text-white">
        <div class="min-h-screen flex flex-col bg-gray-50/75 dark:bg-gray-950">
            @include('layouts.navigation')

            @isset($header)
                <header x-data class="bg-white/80 dark:bg-gray-900/80 backdrop-blur-md border-b border-gray-200/70 dark:border-gray-800 transition-colors">
                    <div class="max-w-[1600px] w-full mx-auto py-4 sm:py-5 px-4 sm:px-6 lg:px-8 2xl:px-12">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main class="flex-1 py-5 sm:py-7 lg:py-8">
                <div class="max-w-[1600px] w-full mx-auto px-4 sm:px-6 lg:px-8 2xl:px-12 space-y-4">
                    {{-- Global SaaS Alerts --}}
                    @if (session('status'))
                        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4500)" x-transition class="flex items-center justify-between gap-3 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 px-4 py-3 rounded-2xl shadow-sm">
                            <div class="flex items-center gap-3">
                                <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                                <span class="text-sm font-semibold">{{ session('status') }}</span>
                            </div>
                            <button @click="show = false" class="text-emerald-600 hover:text-emerald-800 dark:hover:text-emerald-200 text-sm font-bold">&times;</button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div x-data="{ show: true }" x-show="show" x-transition class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 px-4 py-3.5 rounded-2xl shadow-sm">
                            <div class="flex items-center gap-3">
                                <svg class="w-5 h-5 text-rose-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
                                <span class="text-sm font-semibold">{{ session('error') }}</span>
                            </div>
                            <div class="flex items-center gap-3 shrink-0">
                                <a href="{{ route('subscription.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 text-white text-xs font-bold hover:shadow-md transition">
                                    <span>Upgrade Plan</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path></svg>
                                </a>
                                <button @click="show = false" class="text-rose-500 hover:text-rose-700 text-base font-bold">&times;</button>
                            </div>
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </main>

            {{-- Mobile Floating Quick Action Button (FAB) --}}
            <div class="sm:hidden fixed bottom-6 right-5 z-40">
                <a href="{{ route('transactions.index', ['open_create' => 1]) }}"
                   class="flex items-center justify-center w-14 h-14 rounded-full bg-gradient-to-tr from-indigo-600 to-violet-600 text-white shadow-xl shadow-indigo-600/30 hover:scale-105 active:scale-95 transition-all duration-200 focus:outline-none focus:ring-4 focus:ring-indigo-500/30"
                   aria-label="Add Transaction">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path>
                    </svg>
                </a>
            </div>
        </div>
    </body>
</html>