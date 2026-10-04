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
                <div class="max-w-[1600px] w-full mx-auto px-4 sm:px-6 lg:px-8 2xl:px-12">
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
