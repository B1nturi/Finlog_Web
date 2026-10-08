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

                    {{-- Admin Dropdown Menu (Directly Beside Setup Menu - Visible Only for Admin) --}}
                    @auth
                        @if(Auth::user()->isAdmin())
                            <x-dropdown align="left" width="48">
                                <x-slot name="trigger">
                                    <button class="inline-flex items-center px-3 py-2 rounded-xl text-sm font-bold text-rose-600 dark:text-rose-400 hover:text-rose-700 dark:hover:text-rose-300 hover:bg-rose-50/70 dark:hover:bg-rose-950/40 focus:outline-none transition duration-150 ease-in-out {{ request()->routeIs('admin.*') ? 'bg-rose-50/80 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300' : '' }}">
                                        <svg class="me-1.5 w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                                        <span>Admin</span>
                                        <svg class="ms-1.5 h-4 w-4 text-rose-400 transition-transform duration-150" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                        </svg>
                                    </button>
                                </x-slot>

                                <x-slot name="content">
                                    <x-dropdown-link :href="route('admin.subscriptions.index')" :active="request()->routeIs('admin.subscriptions.*')">
                                        {{ 'Subscriptions' }}
                                    </x-dropdown-link>
                                    <x-dropdown-link :href="route('admin.plans.index')" :active="request()->routeIs('admin.plans.*')">
                                        {{ 'Plan Management' }}
                                    </x-dropdown-link>
                                </x-slot>
                            </x-dropdown>
                        @endif
                    @endauth
                </div>
            </div>

            {{-- Right: SaaS Badge + Quick Add + Profile Dropdown + Mobile Hamburger --}}
            <div class="flex items-center gap-2.5 sm:gap-3">
                
                {{-- SaaS Active Plan Pill --}}
                @auth
                    @php
                        $navPlan = Auth::user()->currentPlan();
                    @endphp
                    @if($navPlan)
                        <a href="{{ route('subscription.index') }}" 
                           class="hidden md:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border transition-all duration-150 hover:scale-102
                           @if($navPlan->slug === 'enterprise')
                               bg-amber-500/10 text-amber-700 dark:text-amber-300 border-amber-300/80 dark:border-amber-700/60 hover:bg-amber-500/20
                           @elseif($navPlan->slug === 'pro')
                               bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border-indigo-300/80 dark:border-indigo-700/60 hover:bg-indigo-500/20
                           @else
                               bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:bg-gray-200/60
                           @endif">
                            <span class="w-2 h-2 rounded-full {{ $navPlan->slug === 'free' ? 'bg-gray-400' : 'bg-emerald-500 animate-pulse' }}"></span>
                            <span>{{ $navPlan->name }}</span>
                            @if($navPlan->slug === 'free')
                                <span class="text-[10px] uppercase font-extrabold text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/60 px-1.5 py-0.5 rounded">Upgrade</span>
                            @endif
                        </a>
                    @endif
                @endauth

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

                            @if(Auth::user()->isAdmin())
                                <x-dropdown-link :href="route('admin.subscriptions.index')" class="text-rose-600 dark:text-rose-400 font-bold">
                                    {{ 'Admin: Subscriptions' }}
                                </x-dropdown-link>
                            @endif

                            <x-dropdown-link :href="route('subscription.index')">
                                {{ 'Subscription & Plans' }}
                            </x-dropdown-link>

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

                {{-- Admin Menu (Mobile - Beside Setup) --}}
                @auth
                    @if(Auth::user()->isAdmin())
                        <div class="pt-3 pb-1 px-4 text-[11px] font-bold text-rose-500 dark:text-rose-400 uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                            <span>Admin Management</span>
                        </div>
                        <div class="space-y-1">
                            <x-responsive-nav-link :href="route('admin.subscriptions.index')" :active="request()->routeIs('admin.subscriptions.*')" class="ps-6">
                                {{ 'Subscriptions' }}
                            </x-responsive-nav-link>
                            <x-responsive-nav-link :href="route('admin.plans.index')" :active="request()->routeIs('admin.plans.*')" class="ps-6">
                                {{ 'Plan Management' }}
                            </x-responsive-nav-link>
                        </div>
                    @endif
                @endauth
            </div>
        </div>

        <!-- Responsive Profile & Subscription Settings -->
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

            @if(Auth::user()->isAdmin())
                <div class="mb-2">
                    <a href="{{ route('admin.subscriptions.index') }}" class="flex items-center justify-center gap-1.5 w-full py-2 px-3 text-xs font-bold rounded-xl bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                        Admin: Manage Subscriptions
                    </a>
                </div>
            @endif

            <div class="mb-3 px-3 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 flex items-center justify-between">
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Current Plan</span>
                <a href="{{ route('subscription.index') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                    {{ Auth::user()->currentPlan()->name }} &bull; Manage
                </a>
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