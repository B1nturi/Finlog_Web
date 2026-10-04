<nav x-data="{ open: false }"
    class="bg-white/90 dark:bg-gray-900/90 backdrop-blur-md border-b border-gray-200/80 dark:border-gray-800/80 sticky top-0 z-50 transition-colors">
    <div class="max-w-[1600px] w-full mx-auto px-4 sm:px-6 lg:px-8 2xl:px-12">
        <div class="flex justify-between h-16 items-center">
            
            {{-- Left: Brand + Nav Links --}}
            <div class="flex items-center gap-6 lg:gap-8">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 group">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-indigo-600 to-violet-600 flex items-center justify-center text-white shadow-md shadow-indigo-500/20 group-hover:scale-105 transition-transform duration-200">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <span class="text-xl font-black tracking-tight text-gray-900 dark:text-white">Fin<span class="text-indigo-600 dark:text-indigo-400">log</span></span>
                    </a>
                </div>

                <!-- Dynamic Desktop Navigation Links -->
                <div class="hidden sm:flex sm:items-center sm:gap-2">
                    @foreach($menus as $menu)
                        @if($menu->children->isEmpty())
                            <!-- Standard Link -->
                            <x-nav-link :href="route($menu->route)" :active="request()->routeIs($menu->route)">
                                {{ $menu->name }}
                            </x-nav-link>
                        @else
                            <!-- Dropdown Menu / Header -->
                            <x-dropdown align="left" width="48">
                                <x-slot name="trigger">
                                    <button class="inline-flex items-center px-3 py-2 rounded-xl text-sm font-semibold text-gray-600 dark:text-gray-300 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-gray-100/60 dark:hover:bg-gray-800/60 focus:outline-none transition duration-150 ease-in-out">
                                        <span>{{ $menu->name }}</span>
                                        <svg class="ms-1.5 h-4 w-4 text-gray-400 transition-transform duration-150" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </x-slot>

                                <x-slot name="content">
                                    @foreach($menu->children as $child)
                                        <x-dropdown-link :href="route($child->route)" :active="request()->routeIs($child->route)">
                                            {{ $child->name }}
                                        </x-dropdown-link>
                                    @endforeach
                                </x-slot>
                            </x-dropdown>
                        @endif
                    @endforeach
                </div>
            </div>

            {{-- Right: Quick Add + Profile Dropdown + Mobile Hamburger --}}
            <div class="flex items-center gap-3">
                
                {{-- Desktop Quick Add Transaction Shortcut --}}
                <div class="hidden sm:block">
                    <a href="{{ route('transactions.index', ['open_create' => 1]) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white rounded-xl text-xs font-bold tracking-wide uppercase shadow-sm hover:shadow transition-all duration-150">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                        <span>Record</span>
                    </a>
                </div>

                <!-- Profile Dropdown -->
                <div class="hidden sm:flex sm:items-center">
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center gap-2.5 px-3 py-1.5 rounded-xl border border-gray-200 dark:border-gray-700/80 bg-white dark:bg-gray-800/80 hover:bg-gray-50 dark:hover:bg-gray-700 text-sm font-medium text-gray-700 dark:text-gray-200 shadow-sm focus:outline-none transition duration-150">
                                <div class="w-7 h-7 rounded-lg bg-indigo-100 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 font-bold text-xs flex items-center justify-center">
                                    {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                                </div>
                                <span class="max-w-[120px] truncate font-semibold text-xs text-gray-800 dark:text-gray-200">{{ Auth::user()->name }}</span>
                                <svg class="h-3.5 w-3.5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <div class="px-4 py-2 border-b border-gray-100 dark:border-gray-700/60 text-xs">
                                <p class="text-gray-400 dark:text-gray-500">Signed in as</p>
                                <p class="font-bold text-gray-800 dark:text-gray-200 truncate mt-0.5">{{ Auth::user()->email }}</p>
                            </div>

                            <x-dropdown-link :href="route('profile.edit')">
                                {{ 'Profile Settings' }}
                            </x-dropdown-link>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();" class="text-rose-600 dark:text-rose-400">
                                    {{ 'Log Out' }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>

                <!-- Hamburger Button -->
                <div class="flex items-center sm:hidden">
                    <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-xl text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-800 focus:outline-none transition duration-150 ease-in-out" aria-label="Toggle Navigation">
                        <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                            <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Responsive (Mobile) Navigation Drawer -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden bg-white dark:bg-gray-900 border-t border-gray-100 dark:border-gray-800 shadow-xl transition-all duration-200">
        <div class="p-4 space-y-3">
            
            {{-- Mobile Quick Add Button --}}
            <a href="{{ route('transactions.index', ['open_create' => 1]) }}"
               class="flex items-center justify-center gap-2 w-full py-2.5 bg-gradient-to-r from-indigo-600 to-violet-600 text-white rounded-xl text-sm font-bold shadow-md shadow-indigo-600/20 active:scale-98 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                <span>Record New Transaction</span>
            </a>

            <!-- Dynamic Mobile Menus -->
            <div class="space-y-1 pt-1">
                @foreach($menus as $menu)
                    @if($menu->children->isEmpty())
                        <x-responsive-nav-link :href="route($menu->route)" :active="request()->routeIs($menu->route)">
                            {{ $menu->name }}
                        </x-responsive-nav-link>
                    @else
                        <!-- Menu Header -->
                        <div class="pt-3 pb-1 px-4 text-[11px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider">
                            {{ $menu->name }}
                        </div>
                        <!-- Child Links -->
                        <div class="space-y-1">
                            @foreach($menu->children as $child)
                                <x-responsive-nav-link :href="route($child->route)" :active="request()->routeIs($child->route)" class="ps-6">
                                    {{ $child->name }}
                                </x-responsive-nav-link>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </div>
        </div>

        <!-- Responsive Profile Settings -->
        <div class="p-4 border-t border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-950/40">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-100 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 font-bold text-sm flex items-center justify-center shrink-0">
                    {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-bold text-sm text-gray-900 dark:text-gray-100 truncate">{{ Auth::user()->name }}</div>
                    <div class="font-medium text-xs text-gray-500 dark:text-gray-400 truncate">{{ Auth::user()->email }}</div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('profile.edit') }}" class="flex items-center justify-center py-2 px-3 text-xs font-semibold rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 transition">
                    Profile
                </a>

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center py-2 px-3 text-xs font-semibold rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 hover:bg-rose-100 transition">
                        Log Out
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
