<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800 @if (! auth()->user()->staffProfile()->exists()) customer-account @endif">
        <a class="skip-link" href="#main-content">{{ __('Skip to main content') }}</a>
        <flux:sidebar sticky collapsible="true" class="@if (! auth()->user()->staffProfile()->exists()) customer-account-sidebar @else border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 @endif">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Platform')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                @if (! auth()->user()->staffProfile()->exists())
                    <flux:sidebar.group :heading="__('Customer account')" class="grid">
                        <flux:sidebar.item icon="shopping-bag" :href="route('home')" wire:navigate>
                            {{ __('Shop') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="receipt-percent" :href="route('orders.index')" :current="request()->routeIs('orders.*')" wire:navigate>
                            {{ __('My orders') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="map-pin" :href="route('account.addresses.index')" :current="request()->routeIs('account.addresses.*')" wire:navigate>
                            {{ __('Saved addresses') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="user-circle" :href="route('profile.edit')" :current="request()->routeIs('profile.edit')" wire:navigate>
                            {{ __('Profile') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endif
                @can('catalog.products.view')
                    <flux:sidebar.group :heading="__('Catalog')" class="grid">
                        <flux:sidebar.item icon="tag" :href="route('catalog.products.index')" :current="request()->routeIs('catalog.products.*')" wire:navigate>
                            {{ __('Products') }}
                        </flux:sidebar.item>
                        @can('catalog.categories.manage')
                            <flux:sidebar.item icon="squares-2x2" :href="route('catalog.categories.index')" :current="request()->routeIs('catalog.categories.*')" wire:navigate>
                                {{ __('Categories') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('catalog.brands.manage')
                            <flux:sidebar.item icon="building-storefront" :href="route('catalog.brands.index')" :current="request()->routeIs('catalog.brands.*')" wire:navigate>
                                {{ __('Brands') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcan
                @can('inventory.stock.view')
                    <flux:sidebar.group :heading="__('Inventory')" class="grid">
                        <flux:sidebar.item icon="archive-box" :href="route('inventory.stock.index')" :current="request()->routeIs('inventory.stock.*')" wire:navigate>
                            {{ __('Stock') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="clipboard-document-list" :href="route('inventory.movements.index')" :current="request()->routeIs('inventory.movements.*')" wire:navigate>
                            {{ __('Stock movements') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan
                @if (auth()->user()->can('checkout.settings.manage') || auth()->user()->can('checkout.tax.manage'))
                    <flux:sidebar.group :heading="__('Checkout')" class="grid">
                        @can('checkout.settings.manage')
                            <flux:sidebar.item icon="truck" :href="route('admin.checkout.settings.edit')" :current="request()->routeIs('admin.checkout.settings.*')" wire:navigate>
                                {{ __('Shipping and tax') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('checkout.tax.manage')
                            <flux:sidebar.item icon="receipt-percent" :href="route('admin.checkout.tax-categories.index')" :current="request()->routeIs('admin.checkout.tax-categories.*')" wire:navigate>
                                {{ __('VAT categories') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endif
                @can('orders.view')
                    <flux:sidebar.group :heading="__('Orders')" class="grid">
                        <flux:sidebar.item icon="receipt-percent" :href="route('admin.orders.index')" :current="request()->routeIs('admin.orders.*')" wire:navigate>
                            {{ __('Order management') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan
                @can('fulfillment.shipments.view')
                    <flux:sidebar.group :heading="__('Fulfillment')" class="grid">
                        @can('fulfillment.shipments.assign')
                            <flux:sidebar.item icon="truck" :href="route('admin.fulfillment.index')" :current="request()->routeIs('admin.fulfillment.*')" wire:navigate>
                                {{ __('Shipment assignments') }}
                            </flux:sidebar.item>
                        @else
                            <flux:sidebar.item icon="truck" :href="route('delivery.shipments.index')" :current="request()->routeIs('delivery.shipments.*')" wire:navigate>
                                {{ __('Assigned deliveries') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcan
                @can('fulfillment.cod.view')
                    <flux:sidebar.group :heading="__('Finance')" class="grid">
                        <flux:sidebar.item icon="banknotes" :href="route('admin.cod-reconciliation.index')" :current="request()->routeIs('admin.cod-reconciliation.*')" wire:navigate>
                            {{ __('COD reconciliation') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan
                @canany(['identity.staff.view', 'identity.users.view'])
                    <flux:sidebar.group :heading="__('Identity & Access')" class="grid">
                        @can('identity.users.view')
                            <flux:sidebar.item icon="users" :href="route('identity.users.index')" :current="request()->routeIs('identity.users.*')" wire:navigate>
                                {{ __('Core users') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('identity.staff.view')
                            <flux:sidebar.item icon="users" :href="route('identity.staff.index')" :current="request()->routeIs('identity.staff.*')" wire:navigate>
                                {{ __('Staff') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcan
            </flux:sidebar.nav>

            @if (! auth()->user()->staffProfile()->exists())
                <nav class="customer-collapsed-links" aria-label="{{ __('Collapsed customer navigation') }}">
                    <a href="{{ route('dashboard') }}" aria-label="{{ __('Dashboard') }}" title="{{ __('Dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif wire:navigate>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m3 11 9-7 9 7M5 10v10h14V10M9 20v-6h6v6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </a>
                    <a href="{{ route('home') }}" aria-label="{{ __('Shop') }}" title="{{ __('Shop') }}" wire:navigate>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 5v14M18 5v14M3 9h18M3 15h18M8 9v6M16 9v6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </a>
                    <a href="{{ route('orders.index') }}" aria-label="{{ __('My orders') }}" title="{{ __('My orders') }}" @if (request()->routeIs('orders.*')) aria-current="page" @endif wire:navigate>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3h12v18H6zM9 7h6M9 11h6M9 15h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </a>
                    <a href="{{ route('account.addresses.index') }}" aria-label="{{ __('Saved addresses') }}" title="{{ __('Saved addresses') }}" @if (request()->routeIs('account.addresses.*')) aria-current="page" @endif wire:navigate>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z" stroke="currentColor" stroke-width="1.7" /><circle cx="12" cy="10" r="2.5" stroke="currentColor" stroke-width="1.7" /></svg>
                    </a>
                    <a href="{{ route('profile.edit') }}" aria-label="{{ __('Profile') }}" title="{{ __('Profile') }}" @if (request()->routeIs('profile.edit')) aria-current="page" @endif wire:navigate>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.7" /><path d="M5 20c.7-3.5 3.2-5.2 7-5.2s6.3 1.7 7 5.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
                    </a>
                </nav>
            @endif

            <flux:spacer />

            @if (! auth()->user()->staffProfile()->exists())
                <div class="customer-sidebar-account mx-2 mb-3 rounded-lg border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                    <div class="flex items-center gap-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-sm font-black text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
                            {{ auth()->user()->initials() }}
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-zinc-950 dark:text-white">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-zinc-500">{{ __('Customer account') }}</p>
                        </div>
                    </div>
                </div>

                <div class="customer-sidebar-shop mx-2 mb-3 rounded-lg border border-emerald-200 bg-emerald-50 p-3 dark:border-emerald-900 dark:bg-emerald-950/40">
                    <p class="text-xs font-bold text-emerald-900 dark:text-emerald-200">{{ __('Continue shopping') }}</p>
                    <a href="{{ route('home') }}" wire:navigate class="mt-2 flex h-9 items-center justify-between rounded-md bg-zinc-950 px-3 text-sm font-bold text-white transition hover:bg-emerald-700 dark:bg-white dark:text-zinc-950 dark:hover:bg-emerald-300">
                        {{ __('Browse products') }}
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 18 6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </a>
                </div>
            @endif

            @if (auth()->user()->staffProfile()->exists())
                <flux:sidebar.nav>
                    <flux:sidebar.item icon="folder-git-2" href="https://github.com/laravel/livewire-starter-kit" target="_blank">
                        {{ __('Repository') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="book-open-text" href="https://laravel.com/docs/starter-kits#livewire" target="_blank">
                        {{ __('Documentation') }}
                    </flux:sidebar.item>
                </flux:sidebar.nav>
            @endif

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            @if (! auth()->user()->staffProfile()->exists())
                <details class="mobile-customer-drawer lg:hidden" data-mobile-drawer>
                    <summary class="mobile-drawer-trigger" aria-label="{{ __('Open navigation') }}">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /></svg>
                    </summary>
                    <button type="button" class="mobile-drawer-backdrop" aria-label="{{ __('Close navigation') }}" onclick="this.closest('details').open=false"></button>
                    <aside class="mobile-drawer-panel" aria-label="{{ __('Customer navigation') }}">
                        <div class="mobile-drawer-header">
                            <img src="{{ asset('images/cybertech-01.png') }}" alt="{{ config('app.name', 'Cyber Tech') }}" />
                            <button type="button" class="mobile-drawer-close" aria-label="{{ __('Close navigation') }}" onclick="this.closest('details').open=false">
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /></svg>
                            </button>
                        </div>
                        <nav class="mobile-drawer-nav">
                            <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif wire:navigate>
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m3 11 9-7 9 7M5 10v10h14V10M9 20v-6h6v6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                <span>{{ __('Dashboard') }}</span>
                            </a>
                            <a href="{{ route('home') }}" wire:navigate>
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 5v14M18 5v14M3 9h18M3 15h18M8 9v6M16 9v6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                <span>{{ __('Shop') }}</span>
                            </a>
                            <a href="{{ route('orders.index') }}" @if (request()->routeIs('orders.*')) aria-current="page" @endif wire:navigate>
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3h12v18H6zM9 7h6M9 11h6M9 15h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                <span>{{ __('My orders') }}</span>
                            </a>
                            <a href="{{ route('account.addresses.index') }}" @if (request()->routeIs('account.addresses.*')) aria-current="page" @endif wire:navigate>
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z" stroke="currentColor" stroke-width="1.7" /><circle cx="12" cy="10" r="2.5" stroke="currentColor" stroke-width="1.7" /></svg>
                                <span>{{ __('Saved addresses') }}</span>
                            </a>
                            <a href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.edit')) aria-current="page" @endif wire:navigate>
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.7" /><path d="M5 20c.7-3.5 3.2-5.2 7-5.2s6.3 1.7 7 5.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
                                <span>{{ __('Profile') }}</span>
                            </a>
                        </nav>
                        <div class="mobile-drawer-account">
                            <div class="mobile-drawer-avatar">{{ auth()->user()->initials() }}</div>
                            <div class="min-w-0">
                                <p class="truncate font-bold">{{ auth()->user()->name }}</p>
                                <p class="truncate text-sm text-zinc-500">{{ auth()->user()->email }}</p>
                            </div>
                        </div>
                    </aside>
                </details>
            @endif

            <x-app-logo href="{{ route('dashboard') }}" wire:navigate />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        @if (! auth()->user()->staffProfile()->exists())
                            <flux:menu.item :href="route('home')" icon="shopping-bag" wire:navigate>
                                {{ __('Shop') }}
                            </flux:menu.item>
                            <flux:menu.item :href="route('orders.index')" icon="receipt-percent" wire:navigate>
                                {{ __('My orders') }}
                            </flux:menu.item>
                            <flux:menu.item :href="route('account.addresses.index')" icon="map-pin" wire:navigate>
                                {{ __('Saved addresses') }}
                            </flux:menu.item>
                        @endif
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Profile') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        @if (! auth()->user()->staffProfile()->exists())
            <nav class="customer-mobile-dock lg:hidden" aria-label="{{ __('Customer navigation') }}">
                <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m3 11 9-7 9 7M5 10v10h14V10M9 20v-6h6v6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    <span>{{ __('Home') }}</span>
                </a>
                <a href="{{ route('home') }}" wire:navigate>
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 5v14M18 5v14M3 9h18M3 15h18M8 9v6M16 9v6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    <span>{{ __('Shop') }}</span>
                </a>
                <a href="{{ route('orders.index') }}" @if (request()->routeIs('orders.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3h12v18H6zM9 7h6M9 11h6M9 15h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    <span>{{ __('Orders') }}</span>
                </a>
                <a href="{{ route('account.addresses.index') }}" @if (request()->routeIs('account.addresses.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z" stroke="currentColor" stroke-width="1.7" /><circle cx="12" cy="10" r="2.5" stroke="currentColor" stroke-width="1.7" /></svg>
                    <span>{{ __('Addresses') }}</span>
                </a>
                <a href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.edit')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.7" /><path d="M5 20c.7-3.5 3.2-5.2 7-5.2s6.3 1.7 7 5.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
                    <span>{{ __('Profile') }}</span>
                </a>
            </nav>
        @endif

        <main id="main-content" tabindex="-1">
            {{ $slot }}
        </main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
