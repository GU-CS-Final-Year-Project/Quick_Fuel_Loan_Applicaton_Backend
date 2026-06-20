<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-white dark:bg-zinc-800">
    <flux:sidebar sticky stashable class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

        {{-- App brand at top of sidebar --}}
        <div class="hidden lg:flex items-center gap-2 px-3 py-3 border-b border-neutral-200 dark:border-neutral-700 mb-2">
            <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-gradient-to-br from-orange-500 to-amber-500 shrink-0">
                <svg class="h-4 w-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <span class="text-sm font-bold text-neutral-900 dark:text-white truncate">
                {{ \App\Services\SettingsService::appName() }}
            </span>
        </div>


        <flux:navlist variant="outline">

            {{-- Platform --}}
            <flux:navlist.group :heading="__('Platform')" class="grid">
                <flux:navlist.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                    {{ __('Dashboard') }}
                </flux:navlist.item>
            </flux:navlist.group>

            {{-- Riders & Loans --}}
            <flux:navlist.group :heading="__('Riders & Loans')" class="grid">
                @if(auth()->user()?->hasPermission('view_riders'))
                    <flux:navlist.item icon="users" :href="route('riders.index')" :current="request()->routeIs('riders.*')" wire:navigate>{{ __('Riders') }}</flux:navlist.item>
                @endif
                @if(auth()->user()?->hasPermission('view_loans'))
                    <flux:navlist.item icon="credit-card" :href="route('loans.index')" :current="request()->routeIs('loans.*')" wire:navigate>{{ __('Loans') }}</flux:navlist.item>
                @endif
                @if(auth()->user()?->hasPermission('view_payments'))
                    <flux:navlist.item icon="banknotes" :href="route('payments.index')" :current="request()->routeIs('payments.*')" wire:navigate>{{ __('Payments') }}</flux:navlist.item>
                @endif
                @if(auth()->user()?->hasPermission('view_guarantors'))
                    <flux:navlist.item icon="shield-check" :href="route('guarantors.index')" :current="request()->routeIs('guarantors.*')" wire:navigate>{{ __('Guarantors') }}</flux:navlist.item>
                @endif
            </flux:navlist.group>

            {{-- Fleet --}}
            <flux:navlist.group :heading="__('Fleet')" class="grid">
                @if(auth()->user()?->hasPermission('view_bikes'))
                    <flux:navlist.item icon="truck" :href="route('bikes.index')" :current="request()->routeIs('bikes.*')" wire:navigate>{{ __('Bikes') }}</flux:navlist.item>
                @endif
                @if(auth()->user()?->hasPermission('view_stages'))
                    <flux:navlist.item icon="map" :href="route('stages.index')" :current="request()->routeIs('stages.*')" wire:navigate>{{ __('Stages') }}</flux:navlist.item>
                @endif
            </flux:navlist.group>

            {{-- Fuel Stations --}}
            <flux:navlist.group :heading="__('Fuel Stations')" class="grid">
                @if(auth()->user()?->hasPermission('view_fuel_stations'))
                    <flux:navlist.item icon="building-office-2" :href="route('fuel-stations.index')" :current="request()->routeIs('fuel-stations.*')" wire:navigate>{{ __('Stations') }}</flux:navlist.item>
                @endif
                @if(auth()->user()?->hasPermission('view_station_users'))
                    <flux:navlist.item icon="user-circle" :href="route('fuel-station-users.index')" :current="request()->routeIs('fuel-station-users.*')" wire:navigate>{{ __('Station Staff') }}</flux:navlist.item>
                @endif
            </flux:navlist.group>

            {{-- Administration --}}
            <flux:navlist.group :heading="__('Administration')" class="grid">
                @if(auth()->user()?->hasPermission('view_system_users'))
                    <flux:navlist.item icon="computer-desktop" :href="route('system-users.index')" :current="request()->routeIs('system-users.*')" wire:navigate>{{ __('System Users') }}</flux:navlist.item>
                @endif
                @if(auth()->user()?->hasPermission('view_users'))
                    <flux:navlist.item icon="key" :href="route('users.index')" :current="request()->routeIs('users.*')" wire:navigate>{{ __('User Access') }}</flux:navlist.item>
                @endif
                @if(auth()->user()?->hasPermission('view_roles'))
                    <flux:navlist.item icon="shield-check" :href="route('roles.index')" :current="request()->routeIs('roles.*')" wire:navigate>{{ __('Roles & Permissions') }}</flux:navlist.item>
                @endif
            </flux:navlist.group>

            {{-- Mobile App --}}
            <flux:navlist.group :heading="__('Mobile App')" class="grid">
                @if(auth()->user()?->hasPermission('view_app_versions'))
                    <flux:navlist.item icon="cpu-chip" :href="route('app-versions.index')" :current="request()->routeIs('app-versions.*')" wire:navigate>{{ __('App Versions') }}</flux:navlist.item>
                @endif
            </flux:navlist.group>

            {{-- Configuration --}}
            <flux:navlist.group :heading="__('Configuration')" class="grid">
                @if(auth()->user()?->hasPermission('view_fuel_types'))
                    <flux:navlist.item icon="fire" :href="route('fuel-types.index')" :current="request()->routeIs('fuel-types.*')" wire:navigate>{{ __('Fuel Types') }}</flux:navlist.item>
                @endif
                @if(auth()->user()?->hasPermission('view_loan_types'))
                    <flux:navlist.item icon="banknotes" :href="route('loan-types.index')" :current="request()->routeIs('loan-types.*')" wire:navigate>{{ __('Loan Types') }}</flux:navlist.item>
                @endif
                @if(auth()->user()?->hasPermission('view_payment_methods'))
                    <flux:navlist.item icon="credit-card" :href="route('payment-methods.index')" :current="request()->routeIs('payment-methods.*')" wire:navigate>{{ __('Payment Methods') }}</flux:navlist.item>
                @endif
                @if(auth()->user()?->hasPermission('view_system_settings'))
                    <flux:navlist.item icon="cog-8-tooth" :href="route('system-settings.index')" :current="request()->routeIs('system-settings.*')" wire:navigate>{{ __('System Settings') }}</flux:navlist.item>
                @endif
            </flux:navlist.group>

            {{-- Support --}}
            <flux:navlist.group :heading="__('Support')" class="grid">
                @if(auth()->user()?->hasPermission('view_support_messages'))
                    <flux:navlist.item icon="chat-bubble-left-right" :href="route('support-messages.index')" :current="request()->routeIs('support-messages.*')" wire:navigate>{{ __('Messages') }}</flux:navlist.item>
                @endif
            </flux:navlist.group>

        </flux:navlist>

        <flux:spacer />

        <!-- Desktop User Menu -->
        <flux:dropdown class="hidden lg:block" position="bottom" align="start">
            <flux:profile :name="auth()->user()->name" :initials="auth()->user()->initials()"
                icon:trailing="chevrons-up-down" data-test="sidebar-menu-button" />

            <flux:menu class="w-[220px]">
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                <span
                                    class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white">
                                    {{ auth()->user()->initials() }}
                                </span>
                            </span>

                            <div class="grid flex-1 text-start text-sm leading-tight">
                                <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                            </div>
                        </div>
                    </div>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <flux:menu.radio.group>
                    <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>{{ __('Settings') }}
                    </flux:menu.item>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full"
                        data-test="logout-button">
                        {{ __('Log Out') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:sidebar>

    {{-- Desktop Top Header — sticky within the main content column, not covering sidebar --}}
    <flux:header class="hidden lg:flex sticky top-0 z-40 border-b border-neutral-200 dark:border-neutral-700 bg-white/95 dark:bg-zinc-900/95 backdrop-blur-md h-14">

        {{-- Search bar — takes all available space --}}
        <div class="flex flex-1 items-center px-4">
            <button
                onclick="openSearch()"
                class="flex items-center gap-2 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-neutral-50 dark:bg-zinc-800 px-3 py-1.5 text-sm text-neutral-500 dark:text-neutral-400 hover:border-neutral-300 dark:hover:border-neutral-600 transition-colors w-full max-w-lg"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <span class="flex-1 text-left">Search riders, loans, stations...</span>
                <kbd class="inline-flex items-center gap-0.5 rounded border border-neutral-200 dark:border-neutral-700 px-1.5 py-0.5 text-xs shrink-0">
                    <span>Ctrl</span><span class="mx-0.5">+</span><span>K</span>
                </kbd>
            </button>
        </div>

        {{-- Right actions --}}
        <div class="flex items-center gap-1 px-3 shrink-0">

            {{-- Dark mode toggle --}}
            <flux:tooltip content="Toggle theme">
                <flux:button icon="moon" variant="ghost" size="sm" x-data @click="$flux.dark = !$flux.dark" />
            </flux:tooltip>

            {{-- Notifications --}}
            <flux:tooltip content="Notifications">
                <flux:button icon="bell" variant="ghost" size="sm" />
            </flux:tooltip>

            {{-- User avatar dropdown --}}
            <flux:dropdown position="bottom" align="end">
                <button class="flex items-center gap-2 rounded-lg px-2 py-1.5 hover:bg-neutral-100 dark:hover:bg-zinc-800 transition-colors ml-1">
                    <div class="flex h-7 w-7 items-center justify-center rounded-full bg-gradient-to-br from-orange-500 to-amber-500 text-xs font-bold text-white shrink-0">
                        {{ auth()->user()->initials() }}
                    </div>
                    <div class="text-left hidden xl:block">
                        <p class="text-xs font-semibold text-neutral-900 dark:text-white leading-none">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 leading-none mt-0.5">{{ auth()->user()->roles->first()?->role_name ?? 'User' }}</p>
                    </div>
                    <svg class="h-3.5 w-3.5 text-neutral-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <flux:menu class="w-48">
                    <flux:menu.item :href="route('profile.edit')" icon="user" wire:navigate>Profile</flux:menu.item>
                    <flux:menu.item :href="route('system-settings.index')" icon="cog" wire:navigate>System Settings</flux:menu.item>
                    <flux:menu.separator />
                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full text-red-600 dark:text-red-400">
                            Log Out
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </div>
    </flux:header>

    <!-- Mobile User Menu -->
    <flux:header class="lg:hidden">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
        <flux:spacer />
        <flux:dropdown position="top" align="end">
            <flux:profile :initials="auth()->user()->initials()" icon-trailing="chevron-down" />

            <flux:menu>
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                <span
                                    class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white">
                                    {{ auth()->user()->initials() }}
                                </span>
                            </span>

                            <div class="grid flex-1 text-start text-sm leading-tight">
                                <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                            </div>
                        </div>
                    </div>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <flux:menu.radio.group>
                    <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>{{ __('Settings') }}
                    </flux:menu.item>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full"
                        data-test="logout-button">
                        {{ __('Log Out') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:header>

    {{ $slot }}

    {{-- Global Search Modal --}}
    <div
        id="global-search-modal"
        style="display:none;"
        class="fixed inset-0 z-[9998] flex items-start justify-center pt-[10vh] px-4"
    >
        {{-- Backdrop --}}
        <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="closeSearch()"></div>

        {{-- Panel --}}
        <div class="relative w-full max-w-xl rounded-2xl bg-white dark:bg-zinc-900 shadow-2xl border border-neutral-200 dark:border-neutral-700 overflow-hidden">
            {{-- Search input --}}
            <div class="flex items-center gap-3 px-4 py-3 border-b border-neutral-200 dark:border-neutral-700">
                <svg class="h-5 w-5 text-neutral-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input
                    id="global-search-input"
                    type="text"
                    placeholder="Search riders, loans, stations..."
                    class="flex-1 bg-transparent text-sm text-neutral-900 dark:text-white placeholder-neutral-400 outline-none"
                    oninput="runSearch(this.value)"
                    autocomplete="off"
                />
                <kbd class="hidden sm:inline-flex items-center gap-1 rounded border border-neutral-200 dark:border-neutral-700 px-1.5 py-0.5 text-xs text-neutral-400">Esc</kbd>
            </div>

            {{-- Results --}}
            <div id="search-results" class="max-h-80 overflow-y-auto py-2">
                <div id="search-empty" class="px-4 py-8 text-center text-sm text-neutral-400">
                    Type to search across riders, loans, fuel stations and more...
                </div>
            </div>

            {{-- Footer --}}
            <div class="flex items-center gap-4 border-t border-neutral-200 dark:border-neutral-700 px-4 py-2 text-xs text-neutral-400">
                <span><kbd class="rounded border border-neutral-200 dark:border-neutral-700 px-1">↑↓</kbd> navigate</span>
                <span><kbd class="rounded border border-neutral-200 dark:border-neutral-700 px-1">↵</kbd> open</span>
                <span><kbd class="rounded border border-neutral-200 dark:border-neutral-700 px-1">Esc</kbd> close</span>
            </div>
        </div>
    </div>

    <x-confirm-dialog />

    {{-- Toast notification --}}
    <div id="toast-container" class="fixed bottom-6 right-6 z-[9999] flex flex-col gap-2 pointer-events-none"></div>

    @fluxScripts
</body>

</html>
